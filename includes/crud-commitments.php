<?php
defined('ABSPATH') || exit;

/**
 * Financial Commitments & Due Obligations CRUD handler.
 */
class RPF_Commitments {

    public function __construct() {
        add_action('wp_ajax_rpf_get_commitments', [$this, 'get_commitments_table']);
        add_action('wp_ajax_rpf_get_commitment_details', [$this, 'get_commitment_details']);
        add_action('wp_ajax_rpf_save_commitment', [$this, 'save_commitment']);
        add_action('wp_ajax_rpf_fulfill_commitment', [$this, 'fulfill_commitment']);
        add_action('wp_ajax_rpf_delete_commitment', [$this, 'delete_commitment']);
    }

    public function get_commitments_table() {
        rpf_verify_ajax_request('manage_finance_commitments');
        global $wpdb;

        $table   = $wpdb->prefix . 'royalpersonalfinance_commitments';
        $c_table = $wpdb->prefix . 'royalpersonalfinance_contacts';

        $columns = [
            0 => 'cm.id',
            1 => 'cm.title',
            2 => 'cm.commitment_type',
            3 => 'con.name',
            4 => 'cm.amount',
            5 => 'cm.due_date',
            6 => 'cm.priority',
            7 => 'cm.status',
        ];
        list($order_by, $order_dir) = rpf_get_order_params($columns, 'cm.due_date');
        list($limit, $offset)       = rpf_get_pagination_params();

        $search_sql    = '';
        $search_params = [];
        $raw_search    = isset($_POST['search']['value']) ? sanitize_text_field(wp_unslash($_POST['search']['value'])) : '';
        if ('' !== $raw_search) {
            $like          = '%' . $wpdb->esc_like($raw_search) . '%';
            $search_sql    = ' WHERE cm.title LIKE %s OR con.name LIKE %s OR cm.commitment_type LIKE %s';
            $search_params = [$like, $like, $like];
        }

        $total_records = (int) $wpdb->get_var("SELECT COUNT(id) FROM {$table}");
        if (!empty($search_params)) {
            $total_filtered = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(cm.id) FROM {$table} cm LEFT JOIN {$c_table} con ON cm.contact_id = con.id {$search_sql}", $search_params));
        } else {
            $total_filtered = $total_records;
        }

        $sql    = "SELECT cm.*, con.name AS contact_name FROM {$table} cm LEFT JOIN {$c_table} con ON cm.contact_id = con.id {$search_sql} ORDER BY {$order_by} {$order_dir} LIMIT %d OFFSET %d";
        $params = array_merge($search_params, [$limit, $offset]);
        $rows   = $wpdb->get_results($wpdb->prepare($sql, $params));

        $today = current_time('Y-m-d');
        $data  = [];
        foreach ($rows as $row) {
            $is_overdue = ('pending' === $row->status && !empty($row->due_date) && $row->due_date < $today);
            $prio_badge = 'high' === $row->priority ? 'rpf-badge-red' : ('low' === $row->priority ? 'rpf-badge-gray' : 'rpf-badge-blue');
            $stat_badge = 'fulfilled' === $row->status ? 'rpf-badge-green' : ($is_overdue ? 'rpf-badge-red' : ('cancelled' === $row->status ? 'rpf-badge-gray' : 'rpf-badge-amber'));

            $action_items = [];
            if ('pending' === $row->status) {
                $action_items[] = ['label' => __('Mark Fulfilled', 'royal-personal-finance'), 'class' => 'fulfill-commitment', 'data_id' => $row->id];
            }
            $action_items[] = ['label' => __('Edit', 'royal-personal-finance'), 'class' => 'edit-commitment', 'data_id' => $row->id];
            $action_items[] = ['label' => __('Delete', 'royal-personal-finance'), 'class' => 'delete-commitment', 'data_id' => $row->id];

            $data[] = [
                'id'              => (int) $row->id,
                'title'           => '<strong>' . esc_html($row->title) . '</strong>',
                'commitment_type' => '<span class="rpf-badge rpf-badge-slate">' . esc_html(ucfirst($row->commitment_type)) . '</span>',
                'contact_name'    => esc_html($row->contact_name ?: '-'),
                'amount'          => '<strong>' . esc_html(rpf_format_amount($row->amount)) . '</strong>',
                'due_date'        => esc_html($row->due_date) . ($is_overdue ? ' <span class="rpf-badge rpf-badge-red">' . esc_html__('Overdue', 'royal-personal-finance') . '</span>' : ''),
                'priority'        => '<span class="rpf-badge ' . esc_attr($prio_badge) . '">' . esc_html(ucfirst($row->priority)) . '</span>',
                'status'          => '<span class="rpf-badge ' . esc_attr($stat_badge) . '">' . esc_html(ucfirst($row->status)) . '</span>',
                'actions'         => rpf_render_row_actions($action_items),
            ];
        }

        wp_send_json([
            'draw'            => isset($_POST['draw']) ? absint($_POST['draw']) : 1,
            'recordsTotal'    => $total_records,
            'recordsFiltered' => $total_filtered,
            'data'            => $data,
        ]);
    }

    public function get_commitment_details() {
        rpf_verify_ajax_request('manage_finance_commitments');
        global $wpdb;

        $id     = absint($_POST['id'] ?? 0);
        $record = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}royalpersonalfinance_commitments WHERE id = %d", $id));
        if (!$record) {
            wp_send_json_error(__('Commitment not found.', 'royal-personal-finance'));
        }

        wp_send_json_success($record);
    }

    public function save_commitment() {
        rpf_verify_ajax_request('manage_finance_commitments');
        global $wpdb;

        $table  = $wpdb->prefix . 'royalpersonalfinance_commitments';
        $id     = absint($_POST['id'] ?? 0);
        $title  = sanitize_text_field(wp_unslash($_POST['title'] ?? ''));
        $amount = round((float) ($_POST['amount'] ?? 0), 2);

        if ('' === $title) {
            wp_send_json_error(__('Commitment title is required.', 'royal-personal-finance'));
        }
        if ($amount <= 0) {
            wp_send_json_error(__('Amount must be greater than zero.', 'royal-personal-finance'));
        }

        $contact_id = absint($_POST['contact_id'] ?? 0);
        $data       = [
            'title'           => $title,
            'commitment_type' => sanitize_text_field(wp_unslash($_POST['commitment_type'] ?? 'payable')),
            'contact_id'      => $contact_id > 0 ? $contact_id : null,
            'amount'          => $amount,
            'due_date'        => sanitize_text_field(wp_unslash($_POST['due_date'] ?? current_time('Y-m-d'))),
            'priority'        => sanitize_text_field(wp_unslash($_POST['priority'] ?? 'normal')),
            'status'          => sanitize_text_field(wp_unslash($_POST['status'] ?? 'pending')),
            'notes'           => sanitize_textarea_field(wp_unslash($_POST['notes'] ?? '')),
        ];

        if ($id > 0) {
            $wpdb->update($table, $data, ['id' => $id]);
            wp_send_json_success(__('Commitment updated successfully.', 'royal-personal-finance'));
        }

        $wpdb->insert($table, $data);
        wp_send_json_success(__('Commitment saved successfully.', 'royal-personal-finance'));
    }

    public function fulfill_commitment() {
        rpf_verify_ajax_request('manage_finance_commitments');
        global $wpdb;

        $id = absint($_POST['id'] ?? 0);
        $wpdb->update($wpdb->prefix . 'royalpersonalfinance_commitments', ['status' => 'fulfilled'], ['id' => $id]);
        wp_send_json_success(__('Commitment marked as fulfilled.', 'royal-personal-finance'));
    }

    public function delete_commitment() {
        rpf_verify_ajax_request('manage_finance_commitments');
        global $wpdb;

        $id = absint($_POST['id'] ?? 0);
        $wpdb->delete($wpdb->prefix . 'royalpersonalfinance_commitments', ['id' => $id], ['%d']);
        wp_send_json_success(__('Commitment deleted successfully.', 'royal-personal-finance'));
    }
}

new RPF_Commitments();
