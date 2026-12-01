<?php
defined('ABSPATH') || exit;

/**
 * Unified Transactions (Income, Expense, Transfer, Qard Payments & Ledger).
 */
class RPF_Transactions {

    public function __construct() {
        add_action('wp_ajax_rpf_get_transactions', [$this, 'get_transactions_table']);
        add_action('wp_ajax_rpf_save_transaction', [$this, 'save_transaction']);
        add_action('wp_ajax_rpf_delete_transaction', [$this, 'delete_transaction']);
        add_action('wp_ajax_rpf_add_transaction', [$this, 'add_qard_payment']);
        add_action('wp_ajax_rpf_get_ledger', [$this, 'get_ledger']);
    }

    public function get_transactions_table() {
        rpf_verify_ajax_request('manage_qard_transactions');
        global $wpdb;

        $t_table = $wpdb->prefix . 'royalpersonalfinance_transactions';
        $a_table = $wpdb->prefix . 'royalpersonalfinance_accounts';
        $c_table = $wpdb->prefix . 'royalpersonalfinance_contacts';

        $columns = [
            0 => 't.id',
            1 => 't.voucher_no',
            2 => 't.date',
            3 => 't.txn_type',
            4 => 't.category',
            5 => 'a1.account_name',
            6 => 'a2.account_name',
            7 => 't.amount',
        ];
        list($order_by, $order_dir) = rpf_get_order_params($columns, 't.id');
        list($limit, $offset)       = rpf_get_pagination_params();

        $where  = ' WHERE 1=1';
        $params = [];

        $filter_type = isset($_POST['txn_type']) ? sanitize_text_field(wp_unslash($_POST['txn_type'])) : '';
        if ('' !== $filter_type && 'all' !== $filter_type) {
            $where   .= ' AND t.txn_type = %s';
            $params[] = $filter_type;
        }

        $raw_search = isset($_POST['search']['value']) ? sanitize_text_field(wp_unslash($_POST['search']['value'])) : '';
        if ('' !== $raw_search) {
            $like     = '%' . $wpdb->esc_like($raw_search) . '%';
            $where   .= ' AND (t.voucher_no LIKE %s OR t.description LIKE %s OR t.category LIKE %s OR a1.account_name LIKE %s OR a2.account_name LIKE %s OR c.name LIKE %s)';
            $params   = array_merge($params, [$like, $like, $like, $like, $like, $like]);
        }

        $query_from = "
            FROM {$t_table} t
            LEFT JOIN {$a_table} a1 ON t.debit_account_id = a1.id
            LEFT JOIN {$a_table} a2 ON t.credit_account_id = a2.id
            LEFT JOIN {$c_table} c  ON t.contact_id = c.id
        ";

        $total_records = (int) $wpdb->get_var("SELECT COUNT(id) FROM {$t_table}");
        if (!empty($params)) {
            $total_filtered = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(t.id) {$query_from} {$where}", $params));
        } else {
            $total_filtered = $total_records;
        }

        $sql        = "SELECT t.*, a1.account_name AS debit_name, a2.account_name AS credit_name, c.name AS contact_name {$query_from} {$where} ORDER BY {$order_by} {$order_dir} LIMIT %d OFFSET %d";
        $all_params = array_merge($params, [$limit, $offset]);
        $rows       = $wpdb->get_results($wpdb->prepare($sql, $all_params));

        $badge_map = [
            'income'         => 'rpf-badge-green',
            'expense'        => 'rpf-badge-red',
            'transfer'       => 'rpf-badge-blue',
            'qard_given'     => 'rpf-badge-amber',
            'qard_taken'     => 'rpf-badge-purple',
            'qard_return'    => 'rpf-badge-green',
            'qard_repayment' => 'rpf-badge-amber',
            'zakat'          => 'rpf-badge-green',
        ];

        $data = [];
        foreach ($rows as $row) {
            $type_key = $row->txn_type ?: 'expense';
            $badge    = $badge_map[$type_key] ?? 'rpf-badge-slate';
            $actions  = rpf_render_row_actions([
                ['label' => __('Delete & Reverse', 'royal-personal-finance'), 'class' => 'delete-txn', 'data_id' => $row->id],
            ]);

            $data[] = [
                'id'           => (int) $row->id,
                'voucher_no'   => '<code>' . esc_html($row->voucher_no ?: ('TXN-' . $row->id)) . '</code>',
                'date'         => esc_html($row->date),
                'txn_type'     => '<span class="rpf-badge ' . esc_attr($badge) . '">' . esc_html(ucwords(str_replace('_', ' ', $type_key))) . '</span>',
                'category'     => esc_html($row->category ?: ($row->contact_name ?: '-')),
                'debit_name'   => esc_html($row->debit_name ?: '-'),
                'credit_name'  => esc_html($row->credit_name ?: '-'),
                'amount'       => '<strong>' . esc_html(rpf_format_amount($row->amount)) . '</strong>',
                'description'  => esc_html($row->description ?: '-'),
                'actions'      => $actions,
            ];
        }

        wp_send_json([
            'draw'            => isset($_POST['draw']) ? absint($_POST['draw']) : 1,
            'recordsTotal'    => $total_records,
            'recordsFiltered' => $total_filtered,
            'data'            => $data,
        ]);
    }

    /**
     * Save Income, Expense, or Transfer entry via Unified Transaction Engine.
     */
    public function save_transaction() {
        rpf_verify_ajax_request('manage_qard_transactions');

        $txn_type   = sanitize_text_field(wp_unslash($_POST['txn_type'] ?? 'expense'));
        $date       = sanitize_text_field(wp_unslash($_POST['trans_date'] ?? current_time('Y-m-d')));
        $amount     = round((float) ($_POST['trans_amount'] ?? 0), 2);
        $debit_acc  = absint($_POST['debit_account_id'] ?? 0);
        $credit_acc = absint($_POST['credit_account_id'] ?? 0);
        $contact_id = absint($_POST['contact_id'] ?? 0);
        $category   = sanitize_text_field(wp_unslash($_POST['category'] ?? ''));
        $desc       = sanitize_textarea_field(wp_unslash($_POST['trans_desc'] ?? ''));

        if ('income' === $txn_type) {
            if ($debit_acc <= 0) {
                wp_send_json_error(__('Please select a receiving account for Income.', 'royal-personal-finance'));
            }
            $credit_acc = 0;
        } elseif ('expense' === $txn_type) {
            if ($credit_acc <= 0) {
                wp_send_json_error(__('Please select a paying account for Expense.', 'royal-personal-finance'));
            }
            $debit_acc = 0;
        } elseif ('transfer' === $txn_type) {
            if ($debit_acc <= 0 || $credit_acc <= 0 || $debit_acc === $credit_acc) {
                wp_send_json_error(__('Please select two distinct accounts for a Transfer.', 'royal-personal-finance'));
            }
        } elseif ($debit_acc <= 0 && $credit_acc <= 0) {
            wp_send_json_error(__('Please select at least one account.', 'royal-personal-finance'));
        }

        $res = rpf_record_transaction([
            'txn_type'          => $txn_type,
            'category'          => $category,
            'date'              => $date,
            'debit_account_id'  => $debit_acc,
            'credit_account_id' => $credit_acc,
            'contact_id'        => $contact_id,
            'amount'            => $amount,
            'description'       => $desc,
            'ref_module'        => 'transactions',
        ]);

        if (is_wp_error($res)) {
            wp_send_json_error($res->get_error_message());
        }

        wp_send_json_success(__('Transaction saved successfully.', 'royal-personal-finance'));
    }

    /**
     * Delete a transaction and atomically reverse account & Qard balance adjustments.
     */
    public function delete_transaction() {
        rpf_verify_ajax_request('manage_qard_transactions');
        global $wpdb;

        $id        = absint($_POST['id'] ?? 0);
        $t_table   = $wpdb->prefix . 'royalpersonalfinance_transactions';
        $a_table   = $wpdb->prefix . 'royalpersonalfinance_accounts';
        $q_table   = $wpdb->prefix . 'royalpersonalfinance_qards';

        $txn = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$t_table} WHERE id = %d", $id));
        if (!$txn) {
            wp_send_json_error(__('Transaction not found.', 'royal-personal-finance'));
        }

        $wpdb->query('START TRANSACTION');

        if (!empty($txn->debit_account_id)) {
            $wpdb->query($wpdb->prepare("UPDATE {$a_table} SET current_balance = current_balance - %f WHERE id = %d", $txn->amount, $txn->debit_account_id));
        }
        if (!empty($txn->credit_account_id)) {
            $wpdb->query($wpdb->prepare("UPDATE {$a_table} SET current_balance = current_balance + %f WHERE id = %d", $txn->amount, $txn->credit_account_id));
        }

        // Restore Qard remaining balance if this was a Qard installment payment
        if (!empty($txn->qard_id) && in_array($txn->txn_type, ['qard_return', 'qard_repayment'], true)) {
            $qard = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$q_table} WHERE id = %d", $txn->qard_id));
            if ($qard) {
                $restored = min((float) $qard->amount, (float) $qard->remaining_balance + (float) $txn->amount);
                $status   = $restored > 0 ? 'active' : 'paid';
                $wpdb->update($q_table, ['remaining_balance' => $restored, 'status' => $status], ['id' => $qard->id]);
            }
        }

        $wpdb->delete($t_table, ['id' => $id], ['%d']);
        $wpdb->query('COMMIT');

        wp_send_json_success(__('Transaction deleted and balances reversed.', 'royal-personal-finance'));
    }

    /**
     * Record a partial or full payment against a Qard Hasanah entry.
     */
    public function add_qard_payment() {
        rpf_verify_ajax_request('manage_qard_transactions');
        global $wpdb;

        $q_table     = $wpdb->prefix . 'royalpersonalfinance_qards';
        $qard_id     = absint($_POST['qard_id'] ?? 0);
        $amount      = round((float) ($_POST['amount'] ?? 0), 2);
        $account_id  = absint($_POST['account_id'] ?? 0);
        $date        = sanitize_text_field(wp_unslash($_POST['date'] ?? current_time('Y-m-d')));
        $description = sanitize_textarea_field(wp_unslash($_POST['description'] ?? ''));

        $qard = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$q_table} WHERE id = %d", $qard_id));
        if (!$qard) {
            wp_send_json_error(__('Qard entry not found.', 'royal-personal-finance'));
        }

        if ($amount <= 0) {
            wp_send_json_error(__('Payment amount must be greater than zero.', 'royal-personal-finance'));
        }

        if ($amount > (float) $qard->remaining_balance + 0.001) {
            wp_send_json_error(__('Payment amount exceeds remaining balance.', 'royal-personal-finance'));
        }

        $is_given   = ('given' === $qard->type);
        $debit_acc  = $is_given ? $account_id : 0;   // Money received back when Qard was given
        $credit_acc = $is_given ? 0 : $account_id;   // Money paid out when Qard was taken

        $txn_res = rpf_record_transaction([
            'txn_type'          => $is_given ? 'qard_return' : 'qard_repayment',
            'category'          => $is_given ? 'Qard Return' : 'Qard Repayment',
            'date'              => $date,
            'debit_account_id'  => $debit_acc,
            'credit_account_id' => $credit_acc,
            'contact_id'        => $qard->contact_id,
            'qard_id'           => $qard_id,
            'amount'            => $amount,
            'description'       => $description ?: sprintf(__('Payment for Qard #%d', 'royal-personal-finance'), $qard_id),
            'ref_module'        => 'qards',
            'ref_id'            => $qard_id,
        ]);

        if (is_wp_error($txn_res)) {
            wp_send_json_error($txn_res->get_error_message());
        }

        $new_balance = max(0.0, round((float) $qard->remaining_balance - $amount, 2));
        $status      = ($new_balance <= 0) ? 'paid' : $qard->status;

        $wpdb->update(
            $q_table,
            [
                'remaining_balance' => $new_balance,
                'status'            => $status,
            ],
            ['id' => $qard_id]
        );

        rpf_sync_overdue_qards();
        wp_send_json_success(__('Payment recorded successfully.', 'royal-personal-finance'));
    }

    public function get_ledger() {
        rpf_verify_ajax_request('manage_qard_contacts');
        $contact_id = absint($_GET['contact_id'] ?? 0);
        $ledger     = RPF_Contacts::build_contact_ledger($contact_id);

        if (is_wp_error($ledger)) {
            wp_send_json_error($ledger->get_error_message());
        }

        wp_send_json_success($ledger);
    }
}

new RPF_Transactions();
