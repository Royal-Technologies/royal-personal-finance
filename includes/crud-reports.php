<?php
defined('ABSPATH') || exit;

/**
 * Financial Reports Generator (AJAX HTML + CSV Export + PDF Integration).
 */
class RPF_Reports {

    public function __construct() {
        add_action('wp_ajax_rpf_generate_report', [$this, 'generate_report_ajax']);
        add_action('wp_ajax_rpf_export_csv', [$this, 'export_csv']);
    }

    /**
     * Generate report HTML via AJAX.
     */
    public function generate_report_ajax() {
        rpf_verify_ajax_request('view_qard_reports');

        $report_type = sanitize_text_field(wp_unslash($_POST['report_type'] ?? 'income_vs_expense'));
        $date_range  = sanitize_text_field(wp_unslash($_POST['date_range'] ?? ''));
        $contact_id  = absint($_POST['contact_id'] ?? 0);

        $start_date = '';
        $end_date   = '';
        if ('' !== $date_range && 'All Time' !== $date_range) {
            $parts = explode(' - ', $date_range);
            if (2 === count($parts)) {
                $start_date = trim($parts[0]);
                $end_date   = trim($parts[1]);
            }
        }

        $html = self::build_report_html($report_type, $start_date, $end_date, $contact_id);
        wp_send_json_success([
            'html'       => $html,
            'start_date' => $start_date,
            'end_date'   => $end_date,
        ]);
    }

    /**
     * Render any report module into clean HTML.
     *
     * @param string $report_type Report slug.
     * @param string $start_date  Start date YYYY-MM-DD.
     * @param string $end_date    End date YYYY-MM-DD.
     * @param int    $contact_id  Optional contact ID for party ledger.
     * @return string
     */
    public static function build_report_html($report_type, $start_date = '', $end_date = '', $contact_id = 0) {
        global $wpdb;
        $p = $wpdb->prefix . 'royalpersonalfinance_';
        ob_start();

        switch ($report_type) {
            case 'income_vs_expense':
                $where  = ' WHERE 1=1';
                $params = [];
                if ($start_date && $end_date) {
                    $where   .= ' AND t.date >= %s AND t.date <= %s';
                    $params[] = $start_date;
                    $params[] = $end_date;
                }
                $sql  = "SELECT t.*, a1.account_name AS debit_name, a2.account_name AS credit_name
                         FROM {$p}transactions t
                         LEFT JOIN {$p}accounts a1 ON t.debit_account_id = a1.id
                         LEFT JOIN {$p}accounts a2 ON t.credit_account_id = a2.id
                         {$where}
                         ORDER BY t.date DESC, t.id DESC";
                $rows = !empty($params) ? $wpdb->get_results($wpdb->prepare($sql, $params)) : $wpdb->get_results($sql);

                $income  = 0.0;
                $expense = 0.0;
                foreach ($rows as $r) {
                    if ('income' === $r->txn_type) {
                        $income += (float) $r->amount;
                    } elseif (in_array($r->txn_type, ['expense', 'zakat'], true)) {
                        $expense += (float) $r->amount;
                    }
                }
                echo '<h3>' . esc_html__('Income vs Expense Cash Flow Report', 'royal-personal-finance') . '</h3>';
                echo '<p><strong>' . esc_html__('Period:', 'royal-personal-finance') . '</strong> ' . ($start_date && $end_date ? esc_html($start_date . ' to ' . $end_date) : esc_html__('All Time', 'royal-personal-finance')) . '</p>';
                echo '<p><strong>' . esc_html__('Total Income:', 'royal-personal-finance') . '</strong> ' . esc_html(rpf_format_amount($income))
                    . ' &nbsp;|&nbsp; <strong>' . esc_html__('Total Expense:', 'royal-personal-finance') . '</strong> ' . esc_html(rpf_format_amount($expense))
                    . ' &nbsp;|&nbsp; <strong>' . esc_html__('Net Cash Flow:', 'royal-personal-finance') . '</strong> ' . esc_html(rpf_format_amount($income - $expense)) . '</p>';
                echo '<table class="wp-list-table widefat fixed striped"><thead><tr><th>' . esc_html__('Date', 'royal-personal-finance') . '</th><th>' . esc_html__('Voucher', 'royal-personal-finance') . '</th><th>' . esc_html__('Type', 'royal-personal-finance') . '</th><th>' . esc_html__('Category', 'royal-personal-finance') . '</th><th>' . esc_html__('Accounts', 'royal-personal-finance') . '</th><th class="num">' . esc_html__('Amount', 'royal-personal-finance') . '</th></tr></thead><tbody>';
                if ($rows) {
                    foreach ($rows as $r) {
                        echo '<tr><td>' . esc_html($r->date) . '</td><td>' . esc_html($r->voucher_no ?: ('TXN-' . $r->id)) . '</td><td>' . esc_html(ucwords(str_replace('_', ' ', $r->txn_type))) . '</td><td>' . esc_html($r->category ?: '-') . '</td><td>' . esc_html(trim(($r->debit_name ?: '-') . ' / ' . ($r->credit_name ?: '-'))) . '</td><td class="num">' . esc_html(rpf_format_amount($r->amount)) . '</td></tr>';
                    }
                } else {
                    echo '<tr><td colspan="6">' . esc_html__('No transactions found for this period.', 'royal-personal-finance') . '</td></tr>';
                }
                echo '</tbody></table>';
                break;

            case 'account_balances':
                $accounts = $wpdb->get_results("SELECT * FROM {$p}accounts ORDER BY account_type ASC, account_name ASC");
                $total    = 0.0;
                echo '<h3>' . esc_html__('Account Balances Report', 'royal-personal-finance') . '</h3>';
                echo '<table class="wp-list-table widefat fixed striped"><thead><tr><th>' . esc_html__('Account Name', 'royal-personal-finance') . '</th><th>' . esc_html__('Type', 'royal-personal-finance') . '</th><th>' . esc_html__('Status', 'royal-personal-finance') . '</th><th class="num">' . esc_html__('Opening Balance', 'royal-personal-finance') . '</th><th class="num">' . esc_html__('Current Balance', 'royal-personal-finance') . '</th></tr></thead><tbody>';
                foreach ($accounts as $a) {
                    if ('active' === $a->status) {
                        $total += (float) $a->current_balance;
                    }
                    echo '<tr><td>' . esc_html($a->account_name) . '</td><td>' . esc_html(ucwords(str_replace('_', ' ', $a->account_type))) . '</td><td>' . esc_html(ucfirst($a->status)) . '</td><td class="num">' . esc_html(rpf_format_amount($a->opening_balance)) . '</td><td class="num"><strong>' . esc_html(rpf_format_amount($a->current_balance)) . '</strong></td></tr>';
                }
                echo '</tbody><tfoot><tr><th colspan="4" style="text-align:right;">' . esc_html__('Total Active Liquidity:', 'royal-personal-finance') . '</th><th class="num">' . esc_html(rpf_format_amount($total)) . '</th></tr></tfoot></table>';
                break;

            case 'qard_summary':
                $qards = RPF_Qards::get_qards();
                $tot_given = 0.0;
                $tot_taken = 0.0;
                echo '<h3>' . esc_html__('Qard Hasanah Summary & Aging Report', 'royal-personal-finance') . '</h3>';
                echo '<table class="wp-list-table widefat fixed striped"><thead><tr><th>' . esc_html__('Contact', 'royal-personal-finance') . '</th><th>' . esc_html__('Type', 'royal-personal-finance') . '</th><th>' . esc_html__('Date', 'royal-personal-finance') . '</th><th>' . esc_html__('Due Date', 'royal-personal-finance') . '</th><th class="num">' . esc_html__('Principal', 'royal-personal-finance') . '</th><th class="num">' . esc_html__('Remaining', 'royal-personal-finance') . '</th><th>' . esc_html__('Status', 'royal-personal-finance') . '</th></tr></thead><tbody>';
                if ($qards) {
                    foreach ($qards as $q) {
                        if ('given' === $q->type && in_array($q->status, ['active', 'overdue'], true)) {
                            $tot_given += (float) $q->remaining_balance;
                        }
                        if ('taken' === $q->type && in_array($q->status, ['active', 'overdue'], true)) {
                            $tot_taken += (float) $q->remaining_balance;
                        }
                        echo '<tr><td>' . esc_html($q->contact_name ?: '-') . '</td><td>' . esc_html(ucfirst($q->type)) . '</td><td>' . esc_html($q->date) . '</td><td>' . esc_html($q->due_date ?: '-') . '</td><td class="num">' . esc_html(rpf_format_amount($q->amount)) . '</td><td class="num"><strong>' . esc_html(rpf_format_amount($q->remaining_balance)) . '</strong></td><td>' . esc_html(ucfirst($q->status)) . '</td></tr>';
                    }
                } else {
                    echo '<tr><td colspan="7">' . esc_html__('No Qard records found.', 'royal-personal-finance') . '</td></tr>';
                }
                echo '</tbody></table>';
                echo '<p style="margin-top:12px;"><strong>' . esc_html__('Outstanding Receivable:', 'royal-personal-finance') . '</strong> ' . esc_html(rpf_format_amount($tot_given)) . ' &nbsp;|&nbsp; <strong>' . esc_html__('Outstanding Payable:', 'royal-personal-finance') . '</strong> ' . esc_html(rpf_format_amount($tot_taken)) . '</p>';
                break;

            case 'contact_ledger':
                if ($contact_id <= 0) {
                    echo '<p>' . esc_html__('Please select a contact from the dropdown to view their statement.', 'royal-personal-finance') . '</p>';
                    break;
                }
                $ledger = RPF_Contacts::build_contact_ledger($contact_id);
                if (is_wp_error($ledger)) {
                    echo '<p>' . esc_html($ledger->get_error_message()) . '</p>';
                } else {
                    echo self::render_contact_ledger_html($ledger); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                }
                break;

            case 'asset_valuation':
                $assets = $wpdb->get_results("SELECT * FROM {$p}assets ORDER BY current_value DESC");
                $tot_cost = 0.0;
                $tot_cur  = 0.0;
                echo '<h3>' . esc_html__('Asset Register & Valuation Report', 'royal-personal-finance') . '</h3>';
                echo '<table class="wp-list-table widefat fixed striped"><thead><tr><th>' . esc_html__('Title', 'royal-personal-finance') . '</th><th>' . esc_html__('Category', 'royal-personal-finance') . '</th><th>' . esc_html__('Purchase Date', 'royal-personal-finance') . '</th><th class="num">' . esc_html__('Purchase Value', 'royal-personal-finance') . '</th><th class="num">' . esc_html__('Current Value', 'royal-personal-finance') . '</th><th>' . esc_html__('Zakat?', 'royal-personal-finance') . '</th><th>' . esc_html__('Status', 'royal-personal-finance') . '</th></tr></thead><tbody>';
                foreach ($assets as $as) {
                    if ('active' === $as->status) {
                        $tot_cost += (float) $as->purchase_value;
                        $tot_cur  += (float) $as->current_value;
                    }
                    echo '<tr><td>' . esc_html($as->title) . '</td><td>' . esc_html(ucwords(str_replace('_', ' ', $as->category))) . '</td><td>' . esc_html($as->purchase_date) . '</td><td class="num">' . esc_html(rpf_format_amount($as->purchase_value)) . '</td><td class="num"><strong>' . esc_html(rpf_format_amount($as->current_value)) . '</strong></td><td>' . ($as->is_zakat_applicable ? esc_html__('Yes', 'royal-personal-finance') : esc_html__('No', 'royal-personal-finance')) . '</td><td>' . esc_html(ucfirst($as->status)) . '</td></tr>';
                }
                echo '</tbody><tfoot><tr><th colspan="3" style="text-align:right;">' . esc_html__('Active Totals:', 'royal-personal-finance') . '</th><th class="num">' . esc_html(rpf_format_amount($tot_cost)) . '</th><th class="num">' . esc_html(rpf_format_amount($tot_cur)) . '</th><th colspan="2"></th></tr></tfoot></table>';
                break;

            case 'investment_summary':
                $invs    = $wpdb->get_results("SELECT * FROM {$p}investments ORDER BY id DESC");
                $tot_cap = 0.0;
                $tot_val = 0.0;
                echo '<h3>' . esc_html__('Investment Portfolio & ROI Report', 'royal-personal-finance') . '</h3>';
                echo '<table class="wp-list-table widefat fixed striped"><thead><tr><th>' . esc_html__('Title', 'royal-personal-finance') . '</th><th>' . esc_html__('Type', 'royal-personal-finance') . '</th><th class="num">' . esc_html__('Capital Invested', 'royal-personal-finance') . '</th><th class="num">' . esc_html__('Current Value', 'royal-personal-finance') . '</th><th class="num">' . esc_html__('ROI (%)', 'royal-personal-finance') . '</th><th>' . esc_html__('Status', 'royal-personal-finance') . '</th></tr></thead><tbody>';
                foreach ($invs as $inv) {
                    if ('active' === $inv->status) {
                        $tot_cap += (float) $inv->capital_invested;
                        $tot_val += (float) $inv->current_value;
                    }
                    echo '<tr><td>' . esc_html($inv->title) . '</td><td>' . esc_html(ucwords(str_replace('_', ' ', $inv->type))) . '</td><td class="num">' . esc_html(rpf_format_amount($inv->capital_invested)) . '</td><td class="num"><strong>' . esc_html(rpf_format_amount($inv->current_value)) . '</strong></td><td class="num">' . esc_html(number_format((float) $inv->roi, 2)) . '%</td><td>' . esc_html(ucfirst($inv->status)) . '</td></tr>';
                }
                echo '</tbody><tfoot><tr><th colspan="2" style="text-align:right;">' . esc_html__('Active Portfolio Totals:', 'royal-personal-finance') . '</th><th class="num">' . esc_html(rpf_format_amount($tot_cap)) . '</th><th class="num">' . esc_html(rpf_format_amount($tot_val)) . '</th><th colspan="2"></th></tr></tfoot></table>';
                break;

            case 'zakat_summary':
                $zakats = $wpdb->get_results("SELECT * FROM {$p}zakat ORDER BY id DESC");
                echo '<h3>' . esc_html__('Zakat History & Payment Summary', 'royal-personal-finance') . '</h3>';
                echo '<table class="wp-list-table widefat fixed striped"><thead><tr><th>' . esc_html__('Fiscal Year', 'royal-personal-finance') . '</th><th>' . esc_html__('Date', 'royal-personal-finance') . '</th><th class="num">' . esc_html__('Gross Wealth', 'royal-personal-finance') . '</th><th class="num">' . esc_html__('Liabilities', 'royal-personal-finance') . '</th><th class="num">' . esc_html__('Net Wealth', 'royal-personal-finance') . '</th><th class="num">' . esc_html__('Nisab', 'royal-personal-finance') . '</th><th class="num">' . esc_html__('Zakat Due', 'royal-personal-finance') . '</th><th class="num">' . esc_html__('Paid', 'royal-personal-finance') . '</th><th>' . esc_html__('Status', 'royal-personal-finance') . '</th></tr></thead><tbody>';
                if ($zakats) {
                    foreach ($zakats as $z) {
                        echo '<tr><td>' . esc_html($z->fiscal_year) . '</td><td>' . esc_html($z->calculation_date) . '</td><td class="num">' . esc_html(rpf_format_amount($z->gross_wealth)) . '</td><td class="num">' . esc_html(rpf_format_amount($z->eligible_liabilities)) . '</td><td class="num">' . esc_html(rpf_format_amount($z->net_wealth)) . '</td><td class="num">' . esc_html(rpf_format_amount($z->nisab_value)) . '</td><td class="num"><strong>' . esc_html(rpf_format_amount($z->calculated_zakat)) . '</strong></td><td class="num">' . esc_html(rpf_format_amount($z->paid_amount)) . '</td><td>' . esc_html(ucfirst($z->status)) . '</td></tr>';
                    }
                } else {
                    echo '<tr><td colspan="9">' . esc_html__('No Zakat calculations saved yet.', 'royal-personal-finance') . '</td></tr>';
                }
                echo '</tbody></table>';
                break;

            case 'net_worth':
            default:
                $w = rpf_calculate_live_wealth();
                echo '<h3>' . esc_html__('Personal Net Worth Balance Sheet', 'royal-personal-finance') . '</h3>';
                echo '<table class="wp-list-table widefat fixed striped"><tbody>';
                echo '<tr><th>' . esc_html__('Cash, Bank & Wallet Balances', 'royal-personal-finance') . '</th><td class="num">' . esc_html(rpf_format_amount($w['liquid_balance'])) . '</td></tr>';
                echo '<tr><th>' . esc_html__('Qard Hasanah Receivable (Money Lent Out)', 'royal-personal-finance') . '</th><td class="num">' . esc_html(rpf_format_amount($w['receivable'])) . '</td></tr>';
                echo '<tr><th>' . esc_html__('Active Assets Market Value', 'royal-personal-finance') . '</th><td class="num">' . esc_html(rpf_format_amount($w['total_assets'])) . '</td></tr>';
                echo '<tr><th>' . esc_html__('Active Investments Value', 'royal-personal-finance') . '</th><td class="num">' . esc_html(rpf_format_amount($w['total_investments'])) . '</td></tr>';
                echo '<tr><th>' . esc_html__('Less: Qard Hasanah Payable (Liabilities)', 'royal-personal-finance') . '</th><td class="num" style="color:#dc2626;">-' . esc_html(rpf_format_amount($w['payable'])) . '</td></tr>';
                echo '</tbody><tfoot><tr><th>' . esc_html__('Total Personal Net Worth', 'royal-personal-finance') . '</th><th class="num">' . esc_html(rpf_format_amount($w['net_worth'])) . '</th></tr></tfoot></table>';
                break;
        }

        return ob_get_clean();
    }

    /**
     * Render formatted HTML for a single Contact Ledger.
     *
     * @param array $ledger Result from RPF_Contacts::build_contact_ledger().
     * @return string
     */
    public static function render_contact_ledger_html($ledger) {
        $c = $ledger['contact'];
        $s = $ledger['summary'];
        ob_start();
        ?>
        <h3><?php echo esc_html__('Party Statement:', 'royal-personal-finance') . ' ' . esc_html($c->name); ?></h3>
        <p>
            <strong><?php esc_html_e('Phone:', 'royal-personal-finance'); ?></strong> <?php echo esc_html($c->phone ?: '-'); ?> &nbsp;|&nbsp;
            <strong><?php esc_html_e('Receivable:', 'royal-personal-finance'); ?></strong> <?php echo esc_html(rpf_format_amount($s['receivable'])); ?> &nbsp;|&nbsp;
            <strong><?php esc_html_e('Payable:', 'royal-personal-finance'); ?></strong> <?php echo esc_html(rpf_format_amount($s['payable'])); ?> &nbsp;|&nbsp;
            <strong><?php esc_html_e('Net Balance:', 'royal-personal-finance'); ?></strong> <?php echo esc_html(rpf_format_amount($s['net'])); ?>
        </p>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th><?php esc_html_e('Date', 'royal-personal-finance'); ?></th>
                    <th><?php esc_html_e('Reference', 'royal-personal-finance'); ?></th>
                    <th><?php esc_html_e('Description', 'royal-personal-finance'); ?></th>
                    <th class="num"><?php esc_html_e('Debit (Given / Repaid)', 'royal-personal-finance'); ?></th>
                    <th class="num"><?php esc_html_e('Credit (Taken / Returned)', 'royal-personal-finance'); ?></th>
                    <th class="num"><?php esc_html_e('Running Net', 'royal-personal-finance'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($ledger['entries'])) : foreach ($ledger['entries'] as $e) : ?>
                    <tr>
                        <td><?php echo esc_html($e['date']); ?></td>
                        <td><?php echo esc_html($e['voucher']); ?></td>
                        <td><?php echo esc_html($e['description']); ?></td>
                        <td class="num"><?php echo $e['debit'] > 0 ? esc_html(rpf_format_amount($e['debit'])) : '-'; ?></td>
                        <td class="num"><?php echo $e['credit'] > 0 ? esc_html(rpf_format_amount($e['credit'])) : '-'; ?></td>
                        <td class="num"><strong><?php echo esc_html(rpf_format_amount($e['balance'])); ?></strong></td>
                    </tr>
                <?php endforeach; else : ?>
                    <tr><td colspan="6"><?php esc_html_e('No ledger entries found for this contact.', 'royal-personal-finance'); ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        <?php
        return ob_get_clean();
    }

    /**
     * Export CSV for Qard entries or Transactions.
     */
    public function export_csv() {
        if (!current_user_can('view_qard_reports')) {
            wp_die(esc_html__('Access denied.', 'royal-personal-finance'));
        }

        check_ajax_referer('rpf_nonce', 'nonce');

        $dataset = sanitize_text_field(wp_unslash($_GET['dataset'] ?? 'qards'));
        $type    = sanitize_text_field(wp_unslash($_GET['type'] ?? 'all'));

        header('Content-Type: text/csv; charset=utf-8');
        $output = fopen('php://output', 'w');

        if ('transactions' === $dataset) {
            global $wpdb;
            $p = $wpdb->prefix . 'royalpersonalfinance_';
            header('Content-Disposition: attachment; filename=transactions-report.csv');
            fputcsv($output, ['Voucher', 'Date', 'Type', 'Category', 'Debit Account', 'Credit Account', 'Amount', 'Description']);
            $rows = $wpdb->get_results(
                "SELECT t.*, a1.account_name AS debit_name, a2.account_name AS credit_name
                 FROM {$p}transactions t
                 LEFT JOIN {$p}accounts a1 ON t.debit_account_id = a1.id
                 LEFT JOIN {$p}accounts a2 ON t.credit_account_id = a2.id
                 ORDER BY t.date DESC, t.id DESC"
            );
            foreach ($rows as $r) {
                fputcsv($output, [
                    rpf_escape_csv_cell($r->voucher_no ?: ('TXN-' . $r->id)),
                    rpf_escape_csv_cell($r->date),
                    rpf_escape_csv_cell($r->txn_type),
                    rpf_escape_csv_cell($r->category),
                    rpf_escape_csv_cell($r->debit_name),
                    rpf_escape_csv_cell($r->credit_name),
                    $r->amount,
                    rpf_escape_csv_cell($r->description),
                ]);
            }
        } else {
            header('Content-Disposition: attachment; filename=qard-report-' . sanitize_file_name($type) . '.csv');
            fputcsv($output, ['Contact', 'Amount', 'Type', 'Date', 'Due Date', 'Remaining', 'Status', 'Purpose']);
            $qards = RPF_Qards::get_qards(['type' => ('all' === $type ? '' : $type)]);
            foreach ($qards as $q) {
                fputcsv($output, [
                    rpf_escape_csv_cell($q->contact_name),
                    $q->amount,
                    ucfirst($q->type),
                    rpf_escape_csv_cell($q->date),
                    rpf_escape_csv_cell($q->due_date),
                    $q->remaining_balance,
                    ucfirst($q->status),
                    rpf_escape_csv_cell($q->purpose),
                ]);
            }
        }

        fclose($output);
        exit;
    }
}

new RPF_Reports();
