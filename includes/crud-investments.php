<?php
defined('ABSPATH') || exit;

/**
 * Investments & ROI CRUD handler.
 */
class RPF_Investments {

    public function __construct() {
        add_action('wp_ajax_rpf_get_investments', [$this, 'get_investments_table']);
        add_action('wp_ajax_rpf_get_investment_details', [$this, 'get_investment_details']);
        add_action('wp_ajax_rpf_save_investment', [$this, 'save_investment']);
        add_action('wp_ajax_rpf_delete_investment', [$this, 'delete_investment']);
    }

    public function get_investments_table() {
        rpf_verify_ajax_request('manage_finance_investments');
        global $wpdb;

        $table   = $wpdb->prefix . 'royalpersonalfinance_investments';
        $c_table = $wpdb->prefix . 'royalpersonalfinance_contacts';

        $columns = [
            0 => 'i.id',
            1 => 'i.type',
            2 => 'i.title',
            3 => 'i.capital_invested',
            4 => 'i.current_value',
            5 => 'i.roi',
            6 => 'i.status',
        ];
        list($order_by, $order_dir) = rpf_get_order_params($columns, 'i.id');
        list($limit, $offset)       = rpf_get_pagination_params();

        $search_sql    = '';
        $search_params = [];
        $raw_search    = isset($_POST['search']['value']) ? sanitize_text_field(wp_unslash($_POST['search']['value'])) : '';
        if ('' !== $raw_search) {
            $like          = '%' . $wpdb->esc_like($raw_search) . '%';
            $search_sql    = ' WHERE i.title LIKE %s OR i.type LIKE %s OR c.name LIKE %s';
            $search_params = [$like, $like, $like];
        }

        $total_records = (int) $wpdb->get_var("SELECT COUNT(id) FROM {$table}");
        if (!empty($search_params)) {
            $total_filtered = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(i.id) FROM {$table} i LEFT JOIN {$c_table} c ON i.contact_id = c.id {$search_sql}", $search_params));
        } else {
            $total_filtered = $total_records;
        }

        $sql    = "SELECT i.*, c.name AS partner_name FROM {$table} i LEFT JOIN {$c_table} c ON i.contact_id = c.id {$search_sql} ORDER BY {$order_by} {$order_dir} LIMIT %d OFFSET %d";
        $params = array_merge($search_params, [$limit, $offset]);
        $rows   = $wpdb->get_results($wpdb->prepare($sql, $params));

        $data = [];
        foreach ($rows as $row) {
            $gain     = (float) $row->current_value - (float) $row->capital_invested;
            $roi_val  = (float) $row->roi;
            $roi_cls  = $roi_val >= 0 ? '#16a34a' : '#dc2626';
            $actions  = rpf_render_row_actions([
                ['label' => __('Edit', 'royal-personal-finance'), 'class' => 'edit-investment', 'data_id' => $row->id],
                ['label' => __('Delete', 'royal-personal-finance'), 'class' => 'delete-investment', 'data_id' => $row->id],
            ]);

            $data[] = [
                'id'               => (int) $row->id,
                'type'             => '<span class="rpf-badge rpf-badge-purple">' . esc_html(ucwords(str_replace('_', ' ', $row->type))) . '</span>',
                'title'            => '<strong>' . esc_html($row->title) . '</strong>' . ($row->partner_name ? '<br><small style="color:#64748b;">' . esc_html($row->partner_name) . '</small>' : ''),
                'capital_invested' => esc_html(rpf_format_amount($row->capital_invested)),
                'current_value'    => '<strong>' . esc_html(rpf_format_amount($row->current_value)) . '</strong><br><small style="color:' . esc_attr($roi_cls) . ';">(' . ($gain >= 0 ? '+' : '') . esc_html(rpf_format_amount($gain)) . ')</small>',
                'roi'              => '<strong style="color:' . esc_attr($roi_cls) . ';">' . esc_html(number_format($roi_val, 2)) . '%</strong>',
                'zakat'            => $row->is_zakat_applicable ? '<span class="rpf-badge rpf-badge-green">' . esc_html__('Yes', 'royal-personal-finance') . '</span>' : '<span class="rpf-badge rpf-badge-gray">' . esc_html__('No', 'royal-personal-finance') . '</span>',
                'status'           => '<span class="rpf-badge ' . ('active' === $row->status ? 'rpf-badge-green' : 'rpf-badge-gray') . '">' . esc_html(ucfirst($row->status)) . '</span>',
                'actions'          => $actions,
            ];
        }

        wp_send_json([
            'draw'            => isset($_POST['draw']) ? absint($_POST['draw']) : 1,
            'recordsTotal'    => $total_records,
            'recordsFiltered' => $total_filtered,
            'data'            => $data,
        ]);
    }

    public function get_investment_details() {
        rpf_verify_ajax_request('manage_finance_investments');
        global $wpdb;

        $id     = absint($_POST['id'] ?? 0);
        $record = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}royalpersonalfinance_investments WHERE id = %d", $id));
        if (!$record) {
            wp_send_json_error(__('Investment not found.', 'royal-personal-finance'));
        }

        wp_send_json_success($record);
    }

    public function save_investment() {
        rpf_verify_ajax_request('manage_finance_investments');
        global $wpdb;

        $table   = $wpdb->prefix . 'royalpersonalfinance_investments';
        $id      = absint($_POST['id'] ?? 0);
        $title   = sanitize_text_field(wp_unslash($_POST['title'] ?? ''));
        $capital = round((float) ($_POST['capital_invested'] ?? 0), 2);
        $current = round((float) ($_POST['current_value'] ?? 0), 2);

        if ('' === $title) {
            wp_send_json_error(__('Investment title is required.', 'royal-personal-finance'));
        }

        $roi_input = isset($_POST['roi']) && '' !== $_POST['roi'] ? (float) $_POST['roi'] : null;
        if (null === $roi_input && $capital > 0) {
            $roi = round((($current - $capital) / $capital) * 100, 2);
        } else {
            $roi = round((float) ($roi_input ?? 0), 2);
        }

        $contact_id = absint($_POST['contact_id'] ?? 0);
        $data       = [
            'title'               => $title,
            'type'                => sanitize_text_field(wp_unslash($_POST['type'] ?? 'business')),
            'contact_id'          => $contact_id > 0 ? $contact_id : null,
            'capital_invested'    => $capital,
            'current_value'       => $current,
            'roi'                 => $roi,
            'start_date'          => sanitize_text_field(wp_unslash($_POST['start_date'] ?? current_time('Y-m-d'))),
            'status'              => sanitize_text_field(wp_unslash($_POST['status'] ?? 'active')),
            'is_zakat_applicable' => !empty($_POST['is_zakat_applicable']) ? 1 : 0,
            'notes'               => sanitize_textarea_field(wp_unslash($_POST['notes'] ?? '')),
        ];

        if ($id > 0) {
            $wpdb->update($table, $data, ['id' => $id]);
            wp_send_json_success(__('Investment updated successfully.', 'royal-personal-finance'));
        }

        $wpdb->insert($table, $data);
        wp_send_json_success(__('Investment saved successfully.', 'royal-personal-finance'));
    }

    public function delete_investment() {
        rpf_verify_ajax_request('manage_finance_investments');
        global $wpdb;

        $id = absint($_POST['id'] ?? 0);
        $wpdb->delete($wpdb->prefix . 'royalpersonalfinance_investments', ['id' => $id], ['%d']);
        wp_send_json_success(__('Investment deleted successfully.', 'royal-personal-finance'));
    }
}

new RPF_Investments();
