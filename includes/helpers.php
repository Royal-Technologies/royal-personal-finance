<?php
defined('ABSPATH') || exit;

/**
 * Core helper functions and unified financial engine for Royal Personal Finance.
 */

/**
 * Retrieve general settings merged with defaults.
 *
 * @return array
 */
function rpf_get_general_settings() {
    $defaults = [
        'soft_name'        => 'Personal Finance',
        'mode'             => 'both',
        'currency'         => '৳',
        'currency_name'    => 'BDT',
        'due_days'         => 30,
        'enable_reminders' => '1',
        'modules'          => [
            'accounts'     => '1',
            'transactions' => '1',
            'qard'         => '1',
            'assets'       => '1',
            'investments'  => '1',
            'commitments'  => '1',
            'zakat'        => '1',
        ],
    ];

    $saved = get_option('rpf_general_settings', []);
    if (!is_array($saved)) {
        $saved = [];
    }

    $merged = wp_parse_args($saved, $defaults);
    if (!isset($saved['modules']) || !is_array($saved['modules'])) {
        $merged['modules'] = $defaults['modules'];
    } else {
        $merged['modules'] = wp_parse_args($saved['modules'], $defaults['modules']);
    }

    return $merged;
}

/**
 * Retrieve custom UI color settings merged with defaults.
 *
 * @return array
 */
function rpf_get_color_settings() {
    $defaults = [
        'menu_bg'               => '#0f172a',
        'menu_text'             => '#ffffff',
        'primary'               => '#2563eb',
        'secondary'             => '#1e40af',
        'accent'                => '#10b981',
        'datatable_header_bg'   => '#0f172a',
        'datatable_header_text' => '#ffffff',
    ];

    $saved = get_option('rpf_colors_settings', []);
    return is_array($saved) ? wp_parse_args($saved, $defaults) : $defaults;
}

/**
 * Retrieve custom terminology labels merged with defaults.
 *
 * @return array
 */
function rpf_get_labels_settings() {
    $defaults = [
        'qard_given' => __('Qard Given', 'royal-personal-finance'),
        'qard_taken' => __('Qard Taken', 'royal-personal-finance'),
    ];

    $saved = get_option('rpf_labels_settings', []);
    if (!is_array($saved)) {
        return $defaults;
    }

    return [
        'qard_given' => !empty($saved['qard_given']) ? $saved['qard_given'] : $defaults['qard_given'],
        'qard_taken' => !empty($saved['qard_taken']) ? $saved['qard_taken'] : $defaults['qard_taken'],
    ];
}

/**
 * Check whether an optional finance module is active.
 *
 * @param string $module Module key.
 * @return bool
 */
function rpf_is_module_enabled($module) {
    $settings = rpf_get_general_settings();
    return !empty($settings['modules'][$module]) && '1' === (string) $settings['modules'][$module];
}

/**
 * Get configured Qard operating mode ('both', 'given', or 'taken').
 *
 * @return string
 */
function rpf_get_qard_mode() {
    $settings = rpf_get_general_settings();
    $mode = $settings['mode'] ?? 'both';
    return in_array($mode, ['both', 'given', 'taken'], true) ? $mode : 'both';
}

/**
 * Get active currency symbol.
 *
 * @return string
 */
function rpf_get_currency_symbol() {
    $settings = rpf_get_general_settings();
    return !empty($settings['currency']) ? $settings['currency'] : '৳';
}

/**
 * Format numeric monetary amount with currency symbol.
 *
 * @param float|int|string $amount Amount to format.
 * @return string
 */
function rpf_format_amount($amount) {
    return rpf_get_currency_symbol() . ' ' . number_format((float) $amount, 2);
}

/**
 * Alias for backward/cross-plugin helper naming.
 *
 * @param float|int|string $amount Amount to format.
 * @return string
 */
function rpf_format_currency($amount) {
    return rpf_format_amount($amount);
}

/**
 * Verify AJAX nonce and required WordPress capability.
 *
 * @param string $capability Capability required for this action.
 * @param string $nonce_action Nonce action name.
 * @param string $nonce_field Request parameter carrying the nonce.
 * @return void
 */
function rpf_verify_ajax_request($capability = 'manage_personal_finance', $nonce_action = 'rpf_nonce', $nonce_field = 'nonce') {
    check_ajax_referer($nonce_action, $nonce_field);
    if (!current_user_can($capability)) {
        wp_send_json_error(__('Permission denied.', 'royal-personal-finance'));
    }
}

/**
 * Resolve safe DataTables ORDER BY column and direction from a strict whitelist.
 *
 * @param array  $allowed_columns Map of column index => SQL column name.
 * @param string $default_column  Default SQL column name.
 * @return array [column, direction]
 */
function rpf_get_order_params($allowed_columns, $default_column = 'id') {
    $col_index = isset($_POST['order'][0]['column']) ? absint($_POST['order'][0]['column']) : 0;
    $raw_dir   = isset($_POST['order'][0]['dir']) ? strtoupper(sanitize_text_field(wp_unslash($_POST['order'][0]['dir']))) : 'DESC';

    $order_by  = $allowed_columns[$col_index] ?? $default_column;
    $order_dir = in_array($raw_dir, ['ASC', 'DESC'], true) ? $raw_dir : 'DESC';

    return [$order_by, $order_dir];
}

/**
 * Resolve DataTables pagination length and offset safely.
 *
 * @return array [limit, offset]
 */
function rpf_get_pagination_params() {
    $length = isset($_POST['length']) ? intval($_POST['length']) : 25;
    if ($length <= 0 || $length > 500) {
        $length = 25;
    }
    $start = isset($_POST['start']) ? max(0, intval($_POST['start'])) : 0;

    return [$length, $start];
}

/**
 * Build reusable dropdown actions HTML for DataTables rows.
 *
 * @param array $items List of ['label' => string, 'class' => string, 'data_id' => int, 'attrs' => array].
 * @return string
 */
function rpf_render_row_actions($items) {
    $html  = '<div class="rpf-actions-dropdown">';
    $html .= '<button type="button" class="button actions-toggle">' . esc_html__('Actions', 'royal-personal-finance') . ' <span class="dashicons dashicons-arrow-down-alt2"></span></button>';
    $html .= '<div class="rpf-actions-dropdown-content">';

    foreach ($items as $item) {
        $class = esc_attr($item['class'] ?? '');
        $id    = absint($item['data_id'] ?? 0);
        $extra = '';
        if (!empty($item['attrs']) && is_array($item['attrs'])) {
            foreach ($item['attrs'] as $attr_key => $attr_val) {
                $extra .= ' ' . esc_attr($attr_key) . '="' . esc_attr($attr_val) . '"';
            }
        }
        $html .= '<button type="button" class="button ' . $class . '" data-id="' . $id . '"' . $extra . '>' . esc_html($item['label'] ?? '') . '</button>';
    }

    $html .= '</div></div>';
    return $html;
}

/**
 * Generate a readable unique voucher number.
 *
 * @return string
 */
function rpf_generate_voucher_no() {
    return 'VOU-' . gmdate('Ymd') . '-' . strtoupper(wp_generate_password(4, false, false));
}

/**
 * Unified Transaction Engine: record a ledger entry and atomically update account balances.
 *
 * @param array $args Transaction parameters.
 * @return int|WP_Error Inserted transaction ID or error.
 */
function rpf_record_transaction($args) {
    global $wpdb;

    $txn_table = $wpdb->prefix . 'royalpersonalfinance_transactions';
    $acc_table = $wpdb->prefix . 'royalpersonalfinance_accounts';

    $defaults = [
        'voucher_no'        => rpf_generate_voucher_no(),
        'txn_type'          => 'expense',
        'category'          => '',
        'date'              => current_time('Y-m-d'),
        'debit_account_id'  => 0,
        'credit_account_id' => 0,
        'contact_id'        => 0,
        'qard_id'           => 0,
        'amount'            => 0,
        'description'       => '',
        'ref_module'        => '',
        'ref_id'            => 0,
        'created_by'        => get_current_user_id(),
    ];

    $data = wp_parse_args($args, $defaults);
    $amount = round((float) $data['amount'], 2);

    if ($amount <= 0) {
        return new WP_Error('invalid_amount', __('Amount must be greater than zero.', 'royal-personal-finance'));
    }

    $debit_acc  = absint($data['debit_account_id']);
    $credit_acc = absint($data['credit_account_id']);

    $wpdb->query('START TRANSACTION');

    $inserted = $wpdb->insert(
        $txn_table,
        [
            'voucher_no'        => sanitize_text_field($data['voucher_no']),
            'txn_type'          => sanitize_text_field($data['txn_type']),
            'category'          => sanitize_text_field($data['category']),
            'date'              => sanitize_text_field($data['date']),
            'debit_account_id'  => $debit_acc > 0 ? $debit_acc : null,
            'credit_account_id' => $credit_acc > 0 ? $credit_acc : null,
            'contact_id'        => absint($data['contact_id']) > 0 ? absint($data['contact_id']) : null,
            'qard_id'           => absint($data['qard_id']) > 0 ? absint($data['qard_id']) : 0,
            'amount'            => $amount,
            'description'       => sanitize_textarea_field($data['description']),
            'ref_module'        => sanitize_text_field($data['ref_module']),
            'ref_id'            => absint($data['ref_id']) > 0 ? absint($data['ref_id']) : null,
            'created_by'        => absint($data['created_by']),
        ],
        ['%s', '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%f', '%s', '%s', '%d', '%d']
    );

    if (false === $inserted) {
        $wpdb->query('ROLLBACK');
        return new WP_Error('db_insert_error', __('Could not record transaction.', 'royal-personal-finance'));
    }

    $txn_id = (int) $wpdb->insert_id;

    if ($debit_acc > 0) {
        $updated_debit = $wpdb->query(
            $wpdb->prepare("UPDATE {$acc_table} SET current_balance = current_balance + %f WHERE id = %d", $amount, $debit_acc)
        );
        if (false === $updated_debit) {
            $wpdb->query('ROLLBACK');
            return new WP_Error('db_debit_error', __('Failed updating receiving account balance.', 'royal-personal-finance'));
        }
    }

    if ($credit_acc > 0) {
        $updated_credit = $wpdb->query(
            $wpdb->prepare("UPDATE {$acc_table} SET current_balance = current_balance - %f WHERE id = %d", $amount, $credit_acc)
        );
        if (false === $updated_credit) {
            $wpdb->query('ROLLBACK');
            return new WP_Error('db_credit_error', __('Failed updating source account balance.', 'royal-personal-finance'));
        }
    }

    $wpdb->query('COMMIT');
    return $txn_id;
}

/**
 * Automatically flag active Qards whose due date has passed as overdue.
 *
 * @return void
 */
function rpf_sync_overdue_qards() {
    global $wpdb;
    $q_table = $wpdb->prefix . 'royalpersonalfinance_qards';
    $today   = current_time('Y-m-d');

    $wpdb->query(
        $wpdb->prepare(
            "UPDATE {$q_table} SET status = 'overdue' WHERE status = 'active' AND remaining_balance > 0 AND due_date IS NOT NULL AND due_date != '0000-00-00' AND due_date < %s",
            $today
        )
    );
}

/**
 * Calculate live financial wealth & estimated Zakat snapshot from active database tables.
 * Single source of truth used by both Dashboard and Zakat Calculator.
 *
 * @param float $custom_nisab Optional custom Nisab threshold.
 * @return array
 */
function rpf_calculate_live_wealth($custom_nisab = 0) {
    global $wpdb;

    $acc_table   = $wpdb->prefix . 'royalpersonalfinance_accounts';
    $qard_table  = $wpdb->prefix . 'royalpersonalfinance_qards';
    $asset_table = $wpdb->prefix . 'royalpersonalfinance_assets';
    $inv_table   = $wpdb->prefix . 'royalpersonalfinance_investments';
    $comm_table  = $wpdb->prefix . 'royalpersonalfinance_commitments';
    $zakat_table = $wpdb->prefix . 'royalpersonalfinance_zakat';

    $liquid_balance = (float) ($wpdb->get_var("SELECT COALESCE(SUM(current_balance), 0) FROM {$acc_table} WHERE status = 'active'") ?: 0);

    $qard_given_total = (float) ($wpdb->get_var("SELECT COALESCE(SUM(amount), 0) FROM {$qard_table} WHERE type = 'given'") ?: 0);
    $qard_taken_total = (float) ($wpdb->get_var("SELECT COALESCE(SUM(amount), 0) FROM {$qard_table} WHERE type = 'taken'") ?: 0);
    $receivable       = (float) ($wpdb->get_var("SELECT COALESCE(SUM(remaining_balance), 0) FROM {$qard_table} WHERE type = 'given' AND status IN ('active', 'overdue')") ?: 0);
    $payable          = (float) ($wpdb->get_var("SELECT COALESCE(SUM(remaining_balance), 0) FROM {$qard_table} WHERE type = 'taken' AND status IN ('active', 'overdue')") ?: 0);
    $overdue_amount   = (float) ($wpdb->get_var("SELECT COALESCE(SUM(remaining_balance), 0) FROM {$qard_table} WHERE status = 'overdue'") ?: 0);

    $total_assets     = (float) ($wpdb->get_var("SELECT COALESCE(SUM(current_value), 0) FROM {$asset_table} WHERE status = 'active'") ?: 0);
    $zakatable_assets = (float) ($wpdb->get_var("SELECT COALESCE(SUM(current_value), 0) FROM {$asset_table} WHERE status = 'active' AND is_zakat_applicable = 1") ?: 0);

    $total_investments     = (float) ($wpdb->get_var("SELECT COALESCE(SUM(current_value), 0) FROM {$inv_table} WHERE status = 'active'") ?: 0);
    $zakatable_investments = (float) ($wpdb->get_var("SELECT COALESCE(SUM(current_value), 0) FROM {$inv_table} WHERE status = 'active' AND is_zakat_applicable = 1") ?: 0);
    $invested_capital      = (float) ($wpdb->get_var("SELECT COALESCE(SUM(capital_invested), 0) FROM {$inv_table} WHERE status = 'active'") ?: 0);

    $pending_commitments = (float) ($wpdb->get_var("SELECT COALESCE(SUM(amount), 0) FROM {$comm_table} WHERE status = 'pending'") ?: 0);

    // Gross Zakatable Wealth = Positive liquid funds + zakatable assets + zakatable investments + recoverable Qard receivable
    $zakatable_liquid    = max(0, $liquid_balance);
    $gross_zakatable     = $zakatable_liquid + $zakatable_assets + $zakatable_investments + $receivable;
    $eligible_liabilities = $payable;
    $net_zakatable       = max(0, $gross_zakatable - $eligible_liabilities);

    if ($custom_nisab <= 0) {
        $latest_nisab = $wpdb->get_var("SELECT nisab_value FROM {$zakat_table} WHERE nisab_value > 0 ORDER BY id DESC LIMIT 1");
        $nisab        = $latest_nisab ? (float) $latest_nisab : 0.0;
    } else {
        $nisab = (float) $custom_nisab;
    }

    // If no Nisab has been saved yet, show indicative 2.5% when net zakatable > 0, or compare against Nisab when defined
    $estimated_zakat = ($nisab > 0)
        ? ($net_zakatable >= $nisab ? round($net_zakatable * 0.025, 2) : 0.0)
        : round($net_zakatable * 0.025, 2);

    $net_worth = ($liquid_balance + $total_assets + $total_investments + $receivable) - $payable;

    return [
        'liquid_balance'        => round($liquid_balance, 2),
        'qard_given_total'      => round($qard_given_total, 2),
        'qard_taken_total'      => round($qard_taken_total, 2),
        'receivable'            => round($receivable, 2),
        'payable'               => round($payable, 2),
        'overdue_amount'        => round($overdue_amount, 2),
        'total_assets'          => round($total_assets, 2),
        'zakatable_assets'      => round($zakatable_assets, 2),
        'total_investments'     => round($total_investments, 2),
        'zakatable_investments' => round($zakatable_investments, 2),
        'invested_capital'      => round($invested_capital, 2),
        'investment_gain'       => round($total_investments - $invested_capital, 2),
        'pending_commitments'   => round($pending_commitments, 2),
        'gross_zakatable'       => round($gross_zakatable, 2),
        'eligible_liabilities'  => round($eligible_liabilities, 2),
        'net_zakatable'         => round($net_zakatable, 2),
        'nisab_value'           => round($nisab, 2),
        'estimated_zakat'       => round($estimated_zakat, 2),
        'net_worth'             => round($net_worth, 2),
    ];
}

/**
 * Retrieve all active accounts for select dropdowns.
 *
 * @return array
 */
function rpf_get_active_accounts() {
    global $wpdb;
    $acc_table = $wpdb->prefix . 'royalpersonalfinance_accounts';
    return $wpdb->get_results("SELECT id, account_name, account_type, current_balance FROM {$acc_table} WHERE status = 'active' ORDER BY account_name ASC");
}

/**
 * Retrieve all active contacts for select dropdowns.
 *
 * @return array
 */
function rpf_get_active_contacts() {
    global $wpdb;
    $c_table = $wpdb->prefix . 'royalpersonalfinance_contacts';
    return $wpdb->get_results("SELECT id, name, phone, role FROM {$c_table} WHERE status = 'active' ORDER BY name ASC");
}

/**
 * Escape CSV cell value against spreadsheet formula injection.
 *
 * @param mixed $value Cell value.
 * @return string
 */
function rpf_escape_csv_cell($value) {
    $str = (string) $value;
    if ('' !== $str && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $str;
    }
    return $str;
}
