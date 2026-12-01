<?php
defined('ABSPATH') || exit;

/**
 * Dashboard AJAX statistics, charts, and upcoming obligations.
 */
class RPF_Dashboard {

    public function __construct() {
        add_action('wp_ajax_rpf_get_dashboard_data', [$this, 'get_dashboard_data']);
    }

    /**
     * Return full summary KPIs and chart datasets for the selected date range.
     */
    public function get_dashboard_data() {
        rpf_verify_ajax_request('view_personal_finance_dashboard');
        rpf_sync_overdue_qards();

        global $wpdb;
        $q_table = $wpdb->prefix . 'royalpersonalfinance_qards';
        $t_table = $wpdb->prefix . 'royalpersonalfinance_transactions';

        $start_date = sanitize_text_field(wp_unslash($_POST['start_date'] ?? ''));
        $end_date   = sanitize_text_field(wp_unslash($_POST['end_date'] ?? ''));

        $wealth = rpf_calculate_live_wealth();

        // Period Income & Expense from unified transactions
        $date_where  = '';
        $date_params = [];
        if ('' !== $start_date && '' !== $end_date) {
            $date_where  = ' AND date >= %s AND date <= %s';
            $date_params = [$start_date, $end_date];
        }

        $income_sql  = "SELECT COALESCE(SUM(amount), 0) FROM {$t_table} WHERE txn_type = 'income' {$date_where}";
        $expense_sql = "SELECT COALESCE(SUM(amount), 0) FROM {$t_table} WHERE txn_type IN ('expense', 'zakat') {$date_where}";

        $period_income  = !empty($date_params) ? (float) $wpdb->get_var($wpdb->prepare($income_sql, $date_params)) : (float) $wpdb->get_var($income_sql);
        $period_expense = !empty($date_params) ? (float) $wpdb->get_var($wpdb->prepare($expense_sql, $date_params)) : (float) $wpdb->get_var($expense_sql);

        // Monthly Income vs Expense (last 6 months)
        $cashflow_rows = $wpdb->get_results(
            "SELECT DATE_FORMAT(date, '%Y-%m') AS month,
                    SUM(CASE WHEN txn_type = 'income' THEN amount ELSE 0 END) AS income,
                    SUM(CASE WHEN txn_type IN ('expense', 'zakat') THEN amount ELSE 0 END) AS expense
             FROM {$t_table}
             GROUP BY month
             ORDER BY month DESC
             LIMIT 6"
        );

        // Monthly Qard Given vs Taken (last 6 months)
        $qard_trend_rows = $wpdb->get_results(
            "SELECT DATE_FORMAT(date, '%Y-%m') AS month,
                    SUM(CASE WHEN type = 'given' THEN amount ELSE 0 END) AS given,
                    SUM(CASE WHEN type = 'taken' THEN amount ELSE 0 END) AS taken
             FROM {$q_table}
             GROUP BY month
             ORDER BY month DESC
             LIMIT 6"
        );

        wp_send_json_success([
            'summary'        => array_merge($wealth, [
                'period_income'  => round($period_income, 2),
                'period_expense' => round($period_expense, 2),
                'period_net'     => round($period_income - $period_expense, 2),
            ]),
            'formatted'      => [
                'liquid_balance'    => rpf_format_amount($wealth['liquid_balance']),
                'receivable'        => rpf_format_amount($wealth['receivable']),
                'payable'           => rpf_format_amount($wealth['payable']),
                'overdue_amount'    => rpf_format_amount($wealth['overdue_amount']),
                'total_assets'      => rpf_format_amount($wealth['total_assets']),
                'total_investments' => rpf_format_amount($wealth['total_investments']),
                'net_worth'         => rpf_format_amount($wealth['net_worth']),
                'estimated_zakat'   => rpf_format_amount($wealth['estimated_zakat']),
                'period_income'     => rpf_format_amount($period_income),
                'period_expense'    => rpf_format_amount($period_expense),
            ],
            'cashflow_trend' => array_reverse($cashflow_rows ?: []),
            'qard_trend'     => array_reverse($qard_trend_rows ?: []),
        ]);
    }

    /**
     * Get upcoming or overdue Qard entries within 14 days.
     *
     * @return array
     */
    public static function get_upcoming_payments() {
        global $wpdb;
        rpf_sync_overdue_qards();

        $q_table = $wpdb->prefix . 'royalpersonalfinance_qards';
        $c_table = $wpdb->prefix . 'royalpersonalfinance_contacts';

        return $wpdb->get_results(
            "SELECT q.*, c.name AS contact_name
             FROM {$q_table} q
             LEFT JOIN {$c_table} c ON q.contact_id = c.id
             WHERE q.status IN ('active', 'overdue')
               AND q.remaining_balance > 0
               AND q.due_date IS NOT NULL
               AND q.due_date <= DATE_ADD(CURDATE(), INTERVAL 14 DAY)
             ORDER BY q.due_date ASC
             LIMIT 6"
        );
    }

    /**
     * Get upcoming pending financial commitments within 14 days.
     *
     * @return array
     */
    public static function get_upcoming_commitments() {
        global $wpdb;
        $cm_table = $wpdb->prefix . 'royalpersonalfinance_commitments';
        $c_table  = $wpdb->prefix . 'royalpersonalfinance_contacts';

        return $wpdb->get_results(
            "SELECT cm.*, c.name AS contact_name
             FROM {$cm_table} cm
             LEFT JOIN {$c_table} c ON cm.contact_id = c.id
             WHERE cm.status = 'pending'
               AND cm.due_date <= DATE_ADD(CURDATE(), INTERVAL 14 DAY)
             ORDER BY cm.due_date ASC
             LIMIT 6"
        );
    }
}

new RPF_Dashboard();
