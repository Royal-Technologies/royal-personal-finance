<?php
defined('ABSPATH') || exit;

/**
 * Physical & Digital Assets CRUD handler.
 */
class RPF_Assets {

    public function __construct() {
        add_action('wp_ajax_rpf_get_assets', [$this, 'get_assets_table']);
        add_action('wp_ajax_rpf_get_asset_details', [$this, 'get_asset_details']);
        add_action('wp_ajax_rpf_save_asset', [$this, 'save_asset']);
        add_action('wp_ajax_rpf_delete_asset', [$this, 'delete_asset']);
    }

    public function get_assets_table() {
        rpf_verify_ajax_request('manage_finance_assets');
        global $wpdb;

        $table   = $wpdb->prefix . 'royalpersonalfinance_assets';
        $columns = [
            0 => 'id',
            1 => 'category',
            2 => 'title',
            3 => 'purchase_date',
            4 => 'purchase_value',
            5 => 'current_value',
            6 => 'is_zakat_applicable',
            7 => 'status',
        ];
        list($order_by, $order_dir) = rpf_get_order_params($columns, 'id');
        list($limit, $offset)       = rpf_get_pagination_params();

        $search_sql    = '';
        $search_params = [];
        $raw_search    = isset($_POST['search']['value']) ? sanitize_text_field(wp_unslash($_POST['search']['value'])) : '';
        if ('' !== $raw_search) {
            $like          = '%' . $wpdb->esc_like($raw_search) . '%';
            $search_sql    = ' WHERE title LIKE %s OR category LIKE %s OR notes LIKE %s';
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
            $gain      = (float) $row->current_value - (float) $row->purchase_value;
            $gain_html = '<small style="color:' . ($gain >= 0 ? '#16a34a' : '#dc2626') . ';">(' . ($gain >= 0 ? '+' : '') . esc_html(rpf_format_amount($gain)) . ')</small>';

            $actions = rpf_render_row_actions([
                ['label' => __('Edit', 'royal-personal-finance'), 'class' => 'edit-asset', 'data_id' => $row->id],
                ['label' => __('Delete', 'royal-personal-finance'), 'class' => 'delete-asset', 'data_id' => $row->id],
            ]);

            $data[] = [
                'id'                  => (int) $row->id,
                'category'            => '<span class="rpf-badge rpf-badge-blue">' . esc_html(ucwords(str_replace('_', ' ', $row->category))) . '</span>',
                'title'               => '<strong>' . esc_html($row->title) . '</strong>',
                'purchase_date'       => esc_html($row->purchase_date),
                'purchase_value'      => esc_html(rpf_format_amount($row->purchase_value)),
                'current_value'       => '<strong>' . esc_html(rpf_format_amount($row->current_value)) . '</strong><br>' . $gain_html,
                'is_zakat_applicable' => $row->is_zakat_applicable ? '<span class="rpf-badge rpf-badge-green">' . esc_html__('Yes', 'royal-personal-finance') . '</span>' : '<span class="rpf-badge rpf-badge-gray">' . esc_html__('No', 'royal-personal-finance') . '</span>',
                'status'              => '<span class="rpf-badge ' . ('active' === $row->status ? 'rpf-badge-green' : 'rpf-badge-amber') . '">' . esc_html(ucfirst($row->status)) . '</span>',
                'actions'             => $actions,
            ];
        }

        wp_send_json([
            'draw'            => isset($_POST['draw']) ? absint($_POST['draw']) : 1,
            'recordsTotal'    => $total_records,
            'recordsFiltered' => $total_filtered,
            'data'            => $data,
        ]);
    }

    public function get_asset_details() {
        rpf_verify_ajax_request('manage_finance_assets');
        global $wpdb;

        $id     = absint($_POST['id'] ?? 0);
        $record = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}royalpersonalfinance_assets WHERE id = %d", $id));
        if (!$record) {
            wp_send_json_error(__('Asset not found.', 'royal-personal-finance'));
        }

        wp_send_json_success($record);
    }

    public function save_asset() {
        rpf_verify_ajax_request('manage_finance_assets');
        global $wpdb;

        $table = $wpdb->prefix . 'royalpersonalfinance_assets';
        $id    = absint($_POST['id'] ?? 0);
        $title = sanitize_text_field(wp_unslash($_POST['title'] ?? ''));

        if ('' === $title) {
            wp_send_json_error(__('Asset title is required.', 'royal-personal-finance'));
        }

        $data = [
            'title'               => $title,
            'category'            => sanitize_text_field(wp_unslash($_POST['category'] ?? 'other')),
            'purchase_date'       => sanitize_text_field(wp_unslash($_POST['purchase_date'] ?? current_time('Y-m-d'))),
            'purchase_value'      => round((float) ($_POST['purchase_value'] ?? 0), 2),
            'current_value'       => round((float) ($_POST['current_value'] ?? 0), 2),
            'depreciation'        => round((float) ($_POST['depreciation'] ?? 0), 2),
            'status'              => sanitize_text_field(wp_unslash($_POST['status'] ?? 'active')),
            'is_zakat_applicable' => !empty($_POST['is_zakat_applicable']) ? 1 : 0,
            'notes'               => sanitize_textarea_field(wp_unslash($_POST['notes'] ?? '')),
        ];

        if ($id > 0) {
            $wpdb->update($table, $data, ['id' => $id]);
            wp_send_json_success(__('Asset updated successfully.', 'royal-personal-finance'));
        }

        $wpdb->insert($table, $data);
        wp_send_json_success(__('Asset saved successfully.', 'royal-personal-finance'));
    }

    public function delete_asset() {
        rpf_verify_ajax_request('manage_finance_assets');
        global $wpdb;

        $id = absint($_POST['id'] ?? 0);
        $wpdb->delete($wpdb->prefix . 'royalpersonalfinance_assets', ['id' => $id], ['%d']);
        wp_send_json_success(__('Asset deleted successfully.', 'royal-personal-finance'));
    }
}

new RPF_Assets();
