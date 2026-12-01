<?php
defined('ABSPATH') || exit;

/**
 * Qard Hasanah (Interest-Free Loan) CRUD & Repayment History.
 */
class RPF_Qards {

    public function __construct() {
        add_action('wp_ajax_rpf_save_qard', [$this, 'save_qard']);
        add_action('wp_ajax_rpf_get_qard', [$this, 'get_qard']);
        add_action('wp_ajax_rpf_delete_qard', [$this, 'delete_qard']);
        add_action('wp_ajax_rpf_update_qard_status', [$this, 'update_qard_status']);
        add_action('wp_ajax_rpf_forgive_qard', [$this, 'forgive_qard']);
        add_action('wp_ajax_rpf_get_qard_payments', [$this, 'get_qard_payments']);
    }

    public function save_qard() {
        rpf_verify_ajax_request('manage_qard_entries');
        global $wpdb;

        $table      = $wpdb->prefix . 'royalpersonalfinance_qards';
        $id         = absint($_POST['id'] ?? 0);
        $contact_id = absint($_POST['contact_id'] ?? 0);
        $account_id = absint($_POST['account_id'] ?? 0);
        $amount     = round((float) ($_POST['amount'] ?? 0), 2);
        $type       = sanitize_text_field(wp_unslash($_POST['type'] ?? 'given'));
        $date       = sanitize_text_field(wp_unslash($_POST['date'] ?? current_time('Y-m-d')));
        $due_date   = !empty($_POST['due_date']) ? sanitize_text_field(wp_unslash($_POST['due_date'])) : null;
        $purpose    = sanitize_text_field(wp_unslash($_POST['purpose'] ?? ''));
        $notes      = sanitize_textarea_field(wp_unslash($_POST['notes'] ?? ''));

        if ($contact_id <= 0) {
            wp_send_json_error(__('Please select a contact.', 'royal-personal-finance'));
        }
        if ($amount <= 0) {
            wp_send_json_error(__('Amount must be greater than zero.', 'royal-personal-finance'));
        }
        if (!in_array($type, ['given', 'taken'], true)) {
            $type = 'given';
        }

        $data = [
            'contact_id' => $contact_id,
            'account_id' => $account_id > 0 ? $account_id : null,
            'amount'     => $amount,
            'type'       => $type,
            'date'       => $date,
            'due_date'   => $due_date,
            'purpose'    => $purpose,
            'notes'      => $notes,
        ];

        if ($id > 0) {
            $existing = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id));
            if (!$existing) {
                wp_send_json_error(__('Qard entry not found.', 'royal-personal-finance'));
            }
            $paid_so_far               = max(0.0, (float) $existing->amount - (float) $existing->remaining_balance);
            $data['remaining_balance'] = max(0.0, round($amount - $paid_so_far, 2));
            if ($data['remaining_balance'] <= 0 && 'forgiven' !== $existing->status) {
                $data['status'] = 'paid';
            } elseif ('paid' === $existing->status && $data['remaining_balance'] > 0) {
                $data['status'] = 'active';
            }

            $wpdb->update($table, $data, ['id' => $id]);
            rpf_sync_overdue_qards();
            wp_send_json_success(__('Qard entry updated successfully.', 'royal-personal-finance'));
        }

        $data['remaining_balance'] = $amount;
        $data['status']            = 'active';
        $wpdb->insert($table, $data);
        $qard_id = (int) $wpdb->insert_id;

        // Sync initial account movement if an account was chosen
        if ($account_id > 0 && $qard_id > 0) {
            $is_given = ('given' === $type);
            rpf_record_transaction([
                'txn_type'          => $is_given ? 'qard_given' : 'qard_taken',
                'category'          => $is_given ? 'Qard Given' : 'Qard Taken',
                'date'              => $date,
                'debit_account_id'  => $is_given ? 0 : $account_id,
                'credit_account_id' => $is_given ? $account_id : 0,
                'contact_id'        => $contact_id,
                'qard_id'           => $qard_id,
                'amount'            => $amount,
                'description'       => $purpose ?: sprintf(__('Initial Qard #%d', 'royal-personal-finance'), $qard_id),
                'ref_module'        => 'qards',
                'ref_id'            => $qard_id,
            ]);
        }

        rpf_sync_overdue_qards();
        wp_send_json_success(__('Qard entry added successfully.', 'royal-personal-finance'));
    }

    public function get_qard() {
        rpf_verify_ajax_request('manage_qard_entries');
        global $wpdb;

        $id   = absint($_REQUEST['id'] ?? 0);
        $qard = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}royalpersonalfinance_qards WHERE id = %d", $id));
        if (!$qard) {
            wp_send_json_error(__('Qard entry not found.', 'royal-personal-finance'));
        }

        wp_send_json_success($qard);
    }

    public function delete_qard() {
        rpf_verify_ajax_request('manage_qard_entries');
        global $wpdb;

        $id      = absint($_POST['id'] ?? 0);
        $q_table = $wpdb->prefix . 'royalpersonalfinance_qards';
        $t_table = $wpdb->prefix . 'royalpersonalfinance_transactions';
        $a_table = $wpdb->prefix . 'royalpersonalfinance_accounts';

        // Reverse account effects from associated transactions before removing
        $txns = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$t_table} WHERE qard_id = %d", $id));
        foreach ($txns as $txn) {
            if (!empty($txn->debit_account_id)) {
                $wpdb->query($wpdb->prepare("UPDATE {$a_table} SET current_balance = current_balance - %f WHERE id = %d", $txn->amount, $txn->debit_account_id));
            }
            if (!empty($txn->credit_account_id)) {
                $wpdb->query($wpdb->prepare("UPDATE {$a_table} SET current_balance = current_balance + %f WHERE id = %d", $txn->amount, $txn->credit_account_id));
            }
        }

        $wpdb->delete($t_table, ['qard_id' => $id], ['%d']);
        $wpdb->delete($q_table, ['id' => $id], ['%d']);

        wp_send_json_success(__('Qard entry deleted successfully.', 'royal-personal-finance'));
    }

    public function update_qard_status() {
        rpf_verify_ajax_request('manage_qard_entries');
        global $wpdb;

        $id     = absint($_POST['id'] ?? 0);
        $status = sanitize_text_field(wp_unslash($_POST['status'] ?? 'active'));
        if (!in_array($status, ['active', 'paid', 'overdue', 'forgiven'], true)) {
            wp_send_json_error(__('Invalid status.', 'royal-personal-finance'));
        }

        $wpdb->update($wpdb->prefix . 'royalpersonalfinance_qards', ['status' => $status], ['id' => $id]);
        wp_send_json_success(__('Status updated.', 'royal-personal-finance'));
    }

    public function forgive_qard() {
        rpf_verify_ajax_request('manage_qard_entries');
        global $wpdb;

        $id = absint($_POST['id'] ?? 0);
        $wpdb->update(
            $wpdb->prefix . 'royalpersonalfinance_qards',
            ['remaining_balance' => 0.00, 'status' => 'forgiven'],
            ['id' => $id]
        );
        wp_send_json_success(__('Qard entry marked as forgiven.', 'royal-personal-finance'));
    }

    public function get_qard_payments() {
        rpf_verify_ajax_request('manage_qard_entries');
        global $wpdb;

        $qard_id = absint($_REQUEST['qard_id'] ?? 0);
        $t_table = $wpdb->prefix . 'royalpersonalfinance_transactions';
        $a_table = $wpdb->prefix . 'royalpersonalfinance_accounts';

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT t.*, COALESCE(a1.account_name, a2.account_name, '-') AS account_name
                 FROM {$t_table} t
                 LEFT JOIN {$a_table} a1 ON t.debit_account_id = a1.id
                 LEFT JOIN {$a_table} a2 ON t.credit_account_id = a2.id
                 WHERE t.qard_id = %d
                 ORDER BY t.date DESC, t.id DESC",
                $qard_id
            )
        );

        wp_send_json_success($rows);
    }

    /**
     * Query Qard entries with optional filters.
     *
     * @param array $args Filter arguments.
     * @return array
     */
    public static function get_qards($args = []) {
        global $wpdb;
        rpf_sync_overdue_qards();

        $where  = 'WHERE 1=1';
        $params = [];

        if (!empty($args['type'])) {
            $where   .= ' AND q.type = %s';
            $params[] = $args['type'];
        }
        if (!empty($args['contact_id'])) {
            $where   .= ' AND q.contact_id = %d';
            $params[] = absint($args['contact_id']);
        }
        if (!empty($args['status'])) {
            $where   .= ' AND q.status = %s';
            $params[] = $args['status'];
        }

        $sql = "SELECT q.*, c.name AS contact_name, c.phone AS contact_phone
                FROM {$wpdb->prefix}royalpersonalfinance_qards q
                LEFT JOIN {$wpdb->prefix}royalpersonalfinance_contacts c ON q.contact_id = c.id
                {$where}
                ORDER BY q.date DESC, q.id DESC";

        if (!empty($params)) {
            $sql = $wpdb->prepare($sql, $params);
        }

        return $wpdb->get_results($sql);
    }
}

new RPF_Qards();
