<?php
defined('ABSPATH') || exit;

/**
 * Zakat Calculator, Live Wealth Auto-Pull & Yearly History handler.
 */
class RPF_Zakat {

    public function __construct() {
        add_action('wp_ajax_rpf_get_zakat', [$this, 'get_zakat_table']);
        add_action('wp_ajax_rpf_get_zakat_details', [$this, 'get_zakat_details']);
        add_action('wp_ajax_rpf_save_zakat', [$this, 'save_zakat']);
        add_action('wp_ajax_rpf_delete_zakat', [$this, 'delete_zakat']);
        add_action('wp_ajax_rpf_get_live_wealth', [$this, 'get_live_wealth']);
        add_action('wp_ajax_rpf_pay_zakat', [$this, 'pay_zakat']);
    }

    public function get_zakat_table() {
        rpf_verify_ajax_request('manage_finance_zakat');
        global $wpdb;

        $table   = $wpdb->prefix . 'royalpersonalfinance_zakat';
        $columns = [
            0 => 'id',
            1 => 'fiscal_year',
            2 => 'calculation_date',
            3 => 'gross_wealth',
            4 => 'eligible_liabilities',
            5 => 'net_wealth',
            6 => 'nisab_value',
            7 => 'calculated_zakat',
            8 => 'status',
        ];
        list($order_by, $order_dir) = rpf_get_order_params($columns, 'id');
        list($limit, $offset)       = rpf_get_pagination_params();

        $search_sql    = '';
        $search_params = [];
        $raw_search    = isset($_POST['search']['value']) ? sanitize_text_field(wp_unslash($_POST['search']['value'])) : '';
        if ('' !== $raw_search) {
            $like          = '%' . $wpdb->esc_like($raw_search) . '%';
            $search_sql    = ' WHERE fiscal_year LIKE %s OR status LIKE %s OR notes LIKE %s';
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
            $due_zakat  = max(0, (float) $row->calculated_zakat - (float) $row->paid_amount);
            $stat_badge = 'paid' === $row->status ? 'rpf-badge-green' : ('final' === $row->status ? 'rpf-badge-blue' : 'rpf-badge-amber');

            $action_items = [];
            if ($due_zakat > 0) {
                $action_items[] = [
                    'label'   => __('Pay Zakat', 'royal-personal-finance'),
                    'class'   => 'pay-zakat-btn',
                    'data_id' => $row->id,
                    'attrs'   => ['data-due' => $due_zakat, 'data-year' => $row->fiscal_year],
                ];
            }
            $action_items[] = ['label' => __('Edit', 'royal-personal-finance'), 'class' => 'edit-zakat', 'data_id' => $row->id];
            $action_items[] = ['label' => __('Delete', 'royal-personal-finance'), 'class' => 'delete-zakat', 'data_id' => $row->id];

            $data[] = [
                'id'                   => (int) $row->id,
                'fiscal_year'          => '<strong>' . esc_html($row->fiscal_year) . '</strong>',
                'calculation_date'     => esc_html($row->calculation_date),
                'gross_wealth'         => esc_html(rpf_format_amount($row->gross_wealth)),
                'eligible_liabilities' => esc_html(rpf_format_amount($row->eligible_liabilities)),
                'net_wealth'           => '<strong>' . esc_html(rpf_format_amount($row->net_wealth)) . '</strong>',
                'nisab_value'          => esc_html(rpf_format_amount($row->nisab_value)),
                'calculated_zakat'     => '<strong style="color:#16a34a;">' . esc_html(rpf_format_amount($row->calculated_zakat)) . '</strong>' . ((float) $row->paid_amount > 0 ? '<br><small style="color:#64748b;">' . esc_html__('Paid:', 'royal-personal-finance') . ' ' . esc_html(rpf_format_amount($row->paid_amount)) . '</small>' : ''),
                'status'               => '<span class="rpf-badge ' . esc_attr($stat_badge) . '">' . esc_html(ucfirst($row->status)) . '</span>',
                'actions'              => rpf_render_row_actions($action_items),
            ];
        }

        wp_send_json([
            'draw'            => isset($_POST['draw']) ? absint($_POST['draw']) : 1,
            'recordsTotal'    => $total_records,
            'recordsFiltered' => $total_filtered,
            'data'            => $data,
        ]);
    }

    public function get_zakat_details() {
        rpf_verify_ajax_request('manage_finance_zakat');
        global $wpdb;

        $id     = absint($_POST['id'] ?? 0);
        $record = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}royalpersonalfinance_zakat WHERE id = %d", $id));
        if (!$record) {
            wp_send_json_error(__('Zakat record not found.', 'royal-personal-finance'));
        }

        wp_send_json_success($record);
    }

    public function get_live_wealth() {
        rpf_verify_ajax_request('manage_finance_zakat');
        $wealth = rpf_calculate_live_wealth();
        wp_send_json_success($wealth);
    }

    public function save_zakat() {
        rpf_verify_ajax_request('manage_finance_zakat');
        global $wpdb;

        $table       = $wpdb->prefix . 'royalpersonalfinance_zakat';
        $id          = absint($_POST['id'] ?? 0);
        $fiscal_year = sanitize_text_field(wp_unslash($_POST['fiscal_year'] ?? ''));

        if ('' === $fiscal_year) {
            wp_send_json_error(__('Fiscal Year is required.', 'royal-personal-finance'));
        }

        $gross       = round((float) ($_POST['gross_wealth'] ?? 0), 2);
        $liabilities = round((float) ($_POST['eligible_liabilities'] ?? 0), 2);
        $net         = max(0.0, round($gross - $liabilities, 2));
        $nisab       = round((float) ($_POST['nisab_value'] ?? 0), 2);
        $calculated  = ($net >= $nisab && $nisab > 0) ? round($net * 0.025, 2) : 0.00;

        $data = [
            'fiscal_year'          => $fiscal_year,
            'calculation_date'     => sanitize_text_field(wp_unslash($_POST['calculation_date'] ?? current_time('Y-m-d'))),
            'nisab_basis'          => sanitize_text_field(wp_unslash($_POST['nisab_basis'] ?? 'silver')),
            'gross_wealth'         => $gross,
            'eligible_liabilities' => $liabilities,
            'net_wealth'           => $net,
            'nisab_value'          => $nisab,
            'calculated_zakat'     => $calculated,
            'status'               => sanitize_text_field(wp_unslash($_POST['status'] ?? 'draft')),
            'notes'                => sanitize_textarea_field(wp_unslash($_POST['notes'] ?? '')),
        ];

        if ($id > 0) {
            $wpdb->update($table, $data, ['id' => $id]);
            wp_send_json_success(__('Zakat record updated successfully.', 'royal-personal-finance'));
        }

        $wpdb->insert($table, $data);
        wp_send_json_success(__('Zakat record saved successfully.', 'royal-personal-finance'));
    }

    public function pay_zakat() {
        rpf_verify_ajax_request('manage_finance_zakat');
        global $wpdb;

        $table      = $wpdb->prefix . 'royalpersonalfinance_zakat';
        $zakat_id   = absint($_POST['zakat_id'] ?? 0);
        $account_id = absint($_POST['account_id'] ?? 0);
        $amount     = round((float) ($_POST['amount'] ?? 0), 2);
        $date       = sanitize_text_field(wp_unslash($_POST['date'] ?? current_time('Y-m-d')));
        $notes      = sanitize_textarea_field(wp_unslash($_POST['notes'] ?? ''));

        $zakat = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $zakat_id));
        if (!$zakat) {
            wp_send_json_error(__('Zakat record not found.', 'royal-personal-finance'));
        }
        if ($amount <= 0) {
            wp_send_json_error(__('Payment amount must be greater than zero.', 'royal-personal-finance'));
        }

        if ($account_id > 0) {
            $res = rpf_record_transaction([
                'txn_type'          => 'zakat',
                'category'          => 'Zakat Disbursement',
                'date'              => $date,
                'debit_account_id'  => 0,
                'credit_account_id' => $account_id,
                'amount'            => $amount,
                'description'       => $notes ?: sprintf(__('Zakat payment for %s', 'royal-personal-finance'), $zakat->fiscal_year),
                'ref_module'        => 'zakat',
                'ref_id'            => $zakat_id,
            ]);
            if (is_wp_error($res)) {
                wp_send_json_error($res->get_error_message());
            }
        }

        $new_paid = round((float) $zakat->paid_amount + $amount, 2);
        $status   = ($new_paid >= (float) $zakat->calculated_zakat && (float) $zakat->calculated_zakat > 0) ? 'paid' : 'final';

        $wpdb->update($table, ['paid_amount' => $new_paid, 'status' => $status], ['id' => $zakat_id]);
        wp_send_json_success(__('Zakat payment recorded successfully.', 'royal-personal-finance'));
    }

    public function delete_zakat() {
        rpf_verify_ajax_request('manage_finance_zakat');
        global $wpdb;

        $id = absint($_POST['id'] ?? 0);
        $wpdb->delete($wpdb->prefix . 'royalpersonalfinance_zakat', ['id' => $id], ['%d']);
        wp_send_json_success(__('Zakat record deleted successfully.', 'royal-personal-finance'));
    }
}

new RPF_Zakat();
