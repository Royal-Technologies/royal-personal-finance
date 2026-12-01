<?php
defined('ABSPATH') || exit;

/**
 * Contacts CRUD, balance calculations, and party ledger endpoints.
 */
class RPF_Contacts {

    public function __construct() {
        add_action('wp_ajax_rpf_get_contacts_table', [$this, 'get_contacts_table']);
        add_action('wp_ajax_rpf_add_contact', [$this, 'save_contact']);
        add_action('wp_ajax_rpf_get_contact', [$this, 'get_contact']);
        add_action('wp_ajax_rpf_delete_contact', [$this, 'delete_contact']);
        add_action('wp_ajax_rpf_get_contact_ledger', [$this, 'get_contact_ledger']);
    }

    /**
     * Server-side DataTable feed for Contacts.
     */
    public function get_contacts_table() {
        rpf_verify_ajax_request('manage_qard_contacts');
        global $wpdb;

        $c_table = $wpdb->prefix . 'royalpersonalfinance_contacts';
        $q_table = $wpdb->prefix . 'royalpersonalfinance_qards';

        $columns = [
            0 => 'c.id',
            1 => 'c.name',
            2 => 'c.phone',
            3 => 'c.role',
            4 => 'receivable',
            5 => 'payable',
            6 => 'c.status',
        ];
        list($order_by, $order_dir) = rpf_get_order_params($columns, 'c.id');
        list($limit, $offset)       = rpf_get_pagination_params();

        $search_sql    = '';
        $search_params = [];
        $raw_search    = isset($_POST['search']['value']) ? sanitize_text_field(wp_unslash($_POST['search']['value'])) : '';
        if ('' !== $raw_search) {
            $like          = '%' . $wpdb->esc_like($raw_search) . '%';
            $search_sql    = ' WHERE c.name LIKE %s OR c.phone LIKE %s OR c.email LIKE %s OR c.role LIKE %s';
            $search_params = [$like, $like, $like, $like];
        }

        $total_records = (int) $wpdb->get_var("SELECT COUNT(id) FROM {$c_table}");
        if (!empty($search_params)) {
            $total_filtered = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(c.id) FROM {$c_table} c {$search_sql}", $search_params));
        } else {
            $total_filtered = $total_records;
        }

        $base_sql = "
            SELECT c.*,
                COALESCE((SELECT SUM(q1.remaining_balance) FROM {$q_table} q1 WHERE q1.contact_id = c.id AND q1.type = 'given' AND q1.status IN ('active', 'overdue')), 0) AS receivable,
                COALESCE((SELECT SUM(q2.remaining_balance) FROM {$q_table} q2 WHERE q2.contact_id = c.id AND q2.type = 'taken' AND q2.status IN ('active', 'overdue')), 0) AS payable
            FROM {$c_table} c
            {$search_sql}
            ORDER BY {$order_by} {$order_dir}
            LIMIT %d OFFSET %d
        ";

        $params = array_merge($search_params, [$limit, $offset]);
        $rows   = $wpdb->get_results($wpdb->prepare($base_sql, $params));

        $data = [];
        foreach ($rows as $row) {
            $receivable = (float) $row->receivable;
            $payable    = (float) $row->payable;
            $net        = $receivable - $payable;
            $net_color  = $net >= 0 ? '#16a34a' : '#dc2626';

            $actions = rpf_render_row_actions([
                ['label' => __('View Ledger', 'royal-personal-finance'), 'class' => 'view-contact-ledger', 'data_id' => $row->id, 'attrs' => ['data-name' => $row->name]],
                ['label' => __('PDF Statement', 'royal-personal-finance'), 'class' => 'pdf-contact-ledger', 'data_id' => $row->id],
                ['label' => __('Edit', 'royal-personal-finance'), 'class' => 'edit-contact', 'data_id' => $row->id],
                ['label' => __('Delete', 'royal-personal-finance'), 'class' => 'delete-contact', 'data_id' => $row->id],
            ]);

            $data[] = [
                'id'         => (int) $row->id,
                'name'       => '<strong>' . esc_html($row->name) . '</strong>' . ($row->email ? '<br><small style="color:#64748b;">' . esc_html($row->email) . '</small>' : ''),
                'phone'      => esc_html($row->phone ?: '-'),
                'type_role'  => '<span class="rpf-badge rpf-badge-slate">' . esc_html(ucfirst($row->type)) . '</span> <span class="rpf-badge rpf-badge-blue">' . esc_html(ucfirst($row->role)) . '</span>',
                'receivable' => '<span style="color:#16a34a;font-weight:700;">' . esc_html(rpf_format_amount($receivable)) . '</span>',
                'payable'    => '<span style="color:#dc2626;font-weight:700;">' . esc_html(rpf_format_amount($payable)) . '</span>',
                'net'        => '<strong style="color:' . esc_attr($net_color) . ';">' . esc_html(rpf_format_amount($net)) . '</strong>',
                'status'     => '<span class="rpf-badge ' . ('active' === $row->status ? 'rpf-badge-green' : 'rpf-badge-gray') . '">' . esc_html(ucfirst($row->status)) . '</span>',
                'actions'    => $actions,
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
     * Save (create or update) a contact.
     */
    public function save_contact() {
        rpf_verify_ajax_request('manage_qard_contacts');
        global $wpdb;

        $table = $wpdb->prefix . 'royalpersonalfinance_contacts';
        $id    = isset($_POST['id']) ? absint($_POST['id']) : 0;
        $name  = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';

        if ('' === $name) {
            wp_send_json_error(__('Contact name is required.', 'royal-personal-finance'));
        }

        $data = [
            'name'        => $name,
            'phone'       => sanitize_text_field(wp_unslash($_POST['phone'] ?? '')),
            'email'       => sanitize_email(wp_unslash($_POST['email'] ?? '')),
            'type'        => sanitize_text_field(wp_unslash($_POST['type'] ?? 'person')),
            'role'        => sanitize_text_field(wp_unslash($_POST['role'] ?? 'other')),
            'address'     => sanitize_textarea_field(wp_unslash($_POST['address'] ?? '')),
            'national_id' => sanitize_text_field(wp_unslash($_POST['national_id'] ?? '')),
            'tin'         => sanitize_text_field(wp_unslash($_POST['tin'] ?? '')),
            'notes'       => sanitize_textarea_field(wp_unslash($_POST['notes'] ?? '')),
            'status'      => sanitize_text_field(wp_unslash($_POST['status'] ?? 'active')),
        ];

        if ($id > 0) {
            $wpdb->update($table, $data, ['id' => $id]);
            wp_send_json_success(__('Contact updated successfully.', 'royal-personal-finance'));
        }

        $wpdb->insert($table, $data);
        wp_send_json_success(__('Contact added successfully.', 'royal-personal-finance'));
    }

    /**
     * Fetch a single contact record.
     */
    public function get_contact() {
        rpf_verify_ajax_request('manage_qard_contacts');
        global $wpdb;

        $id      = isset($_REQUEST['id']) ? absint($_REQUEST['id']) : 0;
        $contact = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}royalpersonalfinance_contacts WHERE id = %d", $id));

        if (!$contact) {
            wp_send_json_error(__('Contact not found.', 'royal-personal-finance'));
        }

        wp_send_json_success($contact);
    }

    /**
     * Delete contact if no Qard or transaction records depend on it.
     */
    public function delete_contact() {
        rpf_verify_ajax_request('manage_qard_contacts');
        global $wpdb;

        $id         = isset($_POST['id']) ? absint($_POST['id']) : 0;
        $qard_count = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(id) FROM {$wpdb->prefix}royalpersonalfinance_qards WHERE contact_id = %d", $id));
        $txn_count  = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(id) FROM {$wpdb->prefix}royalpersonalfinance_transactions WHERE contact_id = %d", $id));

        if ($qard_count > 0 || $txn_count > 0) {
            wp_send_json_error(__('Cannot delete a contact that has existing Qard or Transaction history.', 'royal-personal-finance'));
        }

        $wpdb->delete($wpdb->prefix . 'royalpersonalfinance_contacts', ['id' => $id], ['%d']);
        wp_send_json_success(__('Contact deleted successfully.', 'royal-personal-finance'));
    }

    /**
     * Build chronological contact ledger with running balance.
     */
    public function get_contact_ledger() {
        rpf_verify_ajax_request('manage_qard_contacts');
        $contact_id = isset($_REQUEST['contact_id']) ? absint($_REQUEST['contact_id']) : 0;
        $ledger     = self::build_contact_ledger($contact_id);

        if (is_wp_error($ledger)) {
            wp_send_json_error($ledger->get_error_message());
        }

        wp_send_json_success($ledger);
    }

    /**
     * Compute full ledger entries and summary for a contact.
     *
     * @param int $contact_id Contact ID.
     * @return array|WP_Error
     */
    public static function build_contact_ledger($contact_id) {
        global $wpdb;

        $contact = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}royalpersonalfinance_contacts WHERE id = %d", $contact_id));
        if (!$contact) {
            return new WP_Error('not_found', __('Contact not found.', 'royal-personal-finance'));
        }

        $q_table = $wpdb->prefix . 'royalpersonalfinance_qards';
        $t_table = $wpdb->prefix . 'royalpersonalfinance_transactions';

        $sql = "
            SELECT 'qard' AS source, q.id AS ref_id, q.date AS entry_date,
                   CONCAT('Qard ', UPPER(q.type)) AS voucher,
                   COALESCE(NULLIF(q.purpose, ''), q.notes, CONCAT('Qard ', q.type)) AS description,
                   q.type AS direction, q.amount, q.created_at
            FROM {$q_table} q
            WHERE q.contact_id = %d
            UNION ALL
            SELECT 'payment' AS source, t.id AS ref_id, t.date AS entry_date,
                   COALESCE(t.voucher_no, CONCAT('PAY-', t.id)) AS voucher,
                   COALESCE(NULLIF(t.description, ''), CONCAT('Payment for Qard #', t.qard_id)) AS description,
                   CASE WHEN q.type = 'given' THEN 'return_given' ELSE 'repay_taken' END AS direction,
                   t.amount, t.created_at
            FROM {$t_table} t
            INNER JOIN {$q_table} q ON t.qard_id = q.id
            WHERE q.contact_id = %d AND t.qard_id > 0
            ORDER BY entry_date ASC, created_at ASC
        ";

        $rows    = $wpdb->get_results($wpdb->prepare($sql, $contact_id, $contact_id));
        $running = 0.0;
        $entries = [];

        foreach ($rows as $r) {
            $amt    = (float) $r->amount;
            $debit  = 0.0; // Increases receivable / reduces payable
            $credit = 0.0; // Increases payable / reduces receivable

            if ('given' === $r->direction || 'repay_taken' === $r->direction) {
                $debit    = $amt;
                $running += $amt;
            } else {
                $credit   = $amt;
                $running -= $amt;
            }

            $entries[] = [
                'date'        => $r->entry_date,
                'voucher'     => $r->voucher,
                'description' => $r->description,
                'debit'       => $debit,
                'credit'      => $credit,
                'balance'     => round($running, 2),
            ];
        }

        $balances = self::get_contact_balance($contact_id);

        return [
            'contact' => $contact,
            'summary' => $balances,
            'entries' => $entries,
        ];
    }

    /**
     * Get all active contacts.
     *
     * @return array
     */
    public static function get_all_contacts() {
        return rpf_get_active_contacts();
    }

    /**
     * Get receivable, payable, and net balance for a contact.
     *
     * @param int $contact_id Contact ID.
     * @return array
     */
    public static function get_contact_balance($contact_id) {
        global $wpdb;
        $q_table = $wpdb->prefix . 'royalpersonalfinance_qards';

        $given = (float) ($wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(remaining_balance), 0) FROM {$q_table} WHERE contact_id = %d AND type = 'given' AND status IN ('active', 'overdue')", $contact_id)) ?: 0);
        $taken = (float) ($wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(remaining_balance), 0) FROM {$q_table} WHERE contact_id = %d AND type = 'taken' AND status IN ('active', 'overdue')", $contact_id)) ?: 0);

        return [
            'receivable' => round($given, 2),
            'payable'    => round($taken, 2),
            'net'        => round($given - $taken, 2),
        ];
    }
}

new RPF_Contacts();
