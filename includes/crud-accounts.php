<?php
defined('ABSPATH') || exit;

/**
 * Accounts CRUD and Account-to-Account Transfer handler.
 */
class RPF_Accounts {

    public function __construct() {
        add_action('wp_ajax_rpf_get_accounts', [$this, 'get_accounts_table']);
        add_action('wp_ajax_rpf_save_account', [$this, 'save_account']);
        add_action('wp_ajax_rpf_get_account_details', [$this, 'get_account_details']);
        add_action('wp_ajax_rpf_delete_account', [$this, 'delete_account']);
        add_action('wp_ajax_rpf_transfer_accounts', [$this, 'transfer_accounts']);
    }

    public function get_accounts_table() {
        rpf_verify_ajax_request('manage_finance_accounts');
        global $wpdb;

        $table   = $wpdb->prefix . 'royalpersonalfinance_accounts';
        $columns = [
            0 => 'id',
            1 => 'account_name',
            2 => 'account_type',
            3 => 'currency',
            4 => 'current_balance',
            5 => 'status',
        ];
        list($order_by, $order_dir) = rpf_get_order_params($columns, 'id');
        list($limit, $offset)       = rpf_get_pagination_params();

        $search_sql    = '';
        $search_params = [];
        $raw_search    = isset($_POST['search']['value']) ? sanitize_text_field(wp_unslash($_POST['search']['value'])) : '';
        if ('' !== $raw_search) {
            $like          = '%' . $wpdb->esc_like($raw_search) . '%';
            $search_sql    = ' WHERE account_name LIKE %s OR account_type LIKE %s OR currency LIKE %s';
            $search_params = [$like, $like, $like];
        }

        $total_records = (int) $wpdb->get_var("SELECT COUNT(id) FROM {$table}");
        if (!empty($search_params)) {
            $total_filtered = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(id) FROM {$table} {$search_sql}", $search_params));
        } else {
            $total_filtered = $total_records;
        }

        $sql    = "SELECT * FROM {$table} {$search_sql} ORDER BY {$order_by} {$order_dir} LIMIT %d OFFSET %d";
        $params = array_merge($search_params, [$limit, $offset]);
        $rows   = $wpdb->get_results($wpdb->prepare($sql, $params));

        $data = [];
        foreach ($rows as $row) {
            $bal_color = ((float) $row->current_balance >= 0) ? '#16a34a' : '#dc2626';
            $actions   = rpf_render_row_actions([
                ['label' => __('Edit', 'royal-personal-finance'), 'class' => 'edit-account', 'data_id' => $row->id],
                ['label' => __('Delete', 'royal-personal-finance'), 'class' => 'delete-account', 'data_id' => $row->id],
            ]);

            $data[] = [
                'id'              => (int) $row->id,
                'account_name'    => '<strong>' . esc_html($row->account_name) . '</strong>',
                'account_type'    => '<span class="rpf-badge rpf-badge-blue">' . esc_html(ucwords(str_replace('_', ' ', $row->account_type))) . '</span>',
                'currency'        => esc_html($row->currency),
                'current_balance' => '<strong style="color:' . esc_attr($bal_color) . ';">' . esc_html(rpf_format_amount($row->current_balance)) . '</strong>',
                'status'          => '<span class="rpf-badge ' . ('active' === $row->status ? 'rpf-badge-green' : 'rpf-badge-gray') . '">' . esc_html(ucfirst($row->status)) . '</span>',
                'actions'         => $actions,
            ];
        }

        wp_send_json([
            'draw'            => isset($_POST['draw']) ? absint($_POST['draw']) : 1,
            'recordsTotal'    => $total_records,
            'recordsFiltered' => $total_filtered,
            'data'            => $data,
        ]);
    }

    public function get_account_details() {
        rpf_verify_ajax_request('manage_finance_accounts');
        global $wpdb;

        $id      = isset($_POST['id']) ? absint($_POST['id']) : 0;
        $account = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}royalpersonalfinance_accounts WHERE id = %d", $id));

        if (!$account) {
            wp_send_json_error(__('Account not found.', 'royal-personal-finance'));
        }

        wp_send_json_success($account);
    }

    public function save_account() {
        rpf_verify_ajax_request('manage_finance_accounts');
        global $wpdb;

        $table = $wpdb->prefix . 'royalpersonalfinance_accounts';
        $id    = isset($_POST['id']) ? absint($_POST['id']) : 0;
        $name  = sanitize_text_field(wp_unslash($_POST['account_name'] ?? ''));

        if ('' === $name) {
            wp_send_json_error(__('Account Name is required.', 'royal-personal-finance'));
        }

        $general  = rpf_get_general_settings();
        $balance  = round((float) ($_POST['current_balance'] ?? 0), 2);
        $currency = sanitize_text_field(wp_unslash($_POST['currency'] ?? ($general['currency_name'] ?? 'BDT')));

        $data = [
            'account_name'    => $name,
            'account_type'    => sanitize_text_field(wp_unslash($_POST['account_type'] ?? 'cash')),
            'currency'        => $currency ?: 'BDT',
            'current_balance' => $balance,
            'status'          => sanitize_text_field(wp_unslash($_POST['status'] ?? 'active')),
            'notes'           => sanitize_textarea_field(wp_unslash($_POST['notes'] ?? '')),
        ];

        if ($id > 0) {
            $wpdb->update($table, $data, ['id' => $id]);
            wp_send_json_success(__('Account updated successfully.', 'royal-personal-finance'));
        }

        $data['opening_balance'] = $balance;
        $wpdb->insert($table, $data);
        wp_send_json_success(__('Account created successfully.', 'royal-personal-finance'));
    }

    public function delete_account() {
        rpf_verify_ajax_request('manage_finance_accounts');
        global $wpdb;

        $id        = isset($_POST['id']) ? absint($_POST['id']) : 0;
        $txn_table = $wpdb->prefix . 'royalpersonalfinance_transactions';
        $used      = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(id) FROM {$txn_table} WHERE debit_account_id = %d OR credit_account_id = %d", $id, $id));

        if ($used > 0) {
            wp_send_json_error(__('Cannot delete an account with recorded transactions. Set it to Inactive instead.', 'royal-personal-finance'));
        }

        $wpdb->delete($wpdb->prefix . 'royalpersonalfinance_accounts', ['id' => $id], ['%d']);
        wp_send_json_success(__('Account deleted successfully.', 'royal-personal-finance'));
    }

    public function transfer_accounts() {
        rpf_verify_ajax_request('manage_finance_accounts');

        $from_id = absint($_POST['from_account_id'] ?? 0);
        $to_id   = absint($_POST['to_account_id'] ?? 0);
        $amount  = round((float) ($_POST['amount'] ?? 0), 2);
        $date    = sanitize_text_field(wp_unslash($_POST['date'] ?? current_time('Y-m-d')));
        $notes   = sanitize_textarea_field(wp_unslash($_POST['description'] ?? ''));

        if (!$from_id || !$to_id || $from_id === $to_id) {
            wp_send_json_error(__('Please choose two distinct accounts for transfer.', 'royal-personal-finance'));
        }

        $result = rpf_record_transaction([
            'txn_type'          => 'transfer',
            'category'          => 'Account Transfer',
            'date'              => $date,
            'debit_account_id'  => $to_id,
            'credit_account_id' => $from_id,
            'amount'            => $amount,
            'description'       => $notes ?: __('Account-to-account transfer', 'royal-personal-finance'),
            'ref_module'        => 'accounts',
        ]);

        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }

        wp_send_json_success(__('Transfer completed successfully.', 'royal-personal-finance'));
    }
}

new RPF_Accounts();
