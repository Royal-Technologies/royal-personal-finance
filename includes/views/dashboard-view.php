<?php
defined('ABSPATH') || exit;

global $wpdb;
rpf_sync_overdue_qards();

$wealth        = rpf_calculate_live_wealth();
$general       = rpf_get_general_settings();
$show_alerts   = !empty($general['enable_reminders']) && '1' === (string) $general['enable_reminders'];
$current_user  = wp_get_current_user();

$acc_table     = $wpdb->prefix . 'royalpersonalfinance_accounts';
$t_table       = $wpdb->prefix . 'royalpersonalfinance_transactions';
$active_accs   = $wpdb->get_results("SELECT account_name, account_type, current_balance FROM {$acc_table} WHERE status = 'active' ORDER BY current_balance DESC LIMIT 6");
$recent_txns   = $wpdb->get_results(
    "SELECT t.*, a1.account_name AS debit_name, a2.account_name AS credit_name
     FROM {$t_table} t
     LEFT JOIN {$acc_table} a1 ON t.debit_account_id = a1.id
     LEFT JOIN {$acc_table} a2 ON t.credit_account_id = a2.id
     ORDER BY t.date DESC, t.id DESC LIMIT 6"
);
$upcoming_qard = RPF_Dashboard::get_upcoming_payments();
$upcoming_comm = RPF_Dashboard::get_upcoming_commitments();
?>
<div class="wrap rpf-wrap rpf-dashboard-wrap">
    <div class="rpf-page-header">
        <div class="rpf-page-header-content">
            <div class="rpf-page-header-left">
                <h1 class="rpf-page-title">
                    <?php echo esc_html(sprintf(__('Assalamu Alaikum, %s', 'royal-personal-finance'), $current_user->display_name)); ?>
                </h1>
                <p class="rpf-page-subtitle"><?php esc_html_e('Live financial snapshot across your accounts, Qard Hasanah, assets, investments & Zakat', 'royal-personal-finance'); ?></p>
            </div>
            <div class="rpf-page-header-right">
                <div id="rpf-dashboard-date-filter" class="rpf-btn-add-new" style="cursor:pointer;">
                    <span class="dashicons dashicons-calendar-alt"></span>
                    <span class="rpf-date-range-text"><?php esc_html_e('This Year', 'royal-personal-finance'); ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Primary Financial KPIs -->
    <div class="rpf-stats-grid">
        <?php if (rpf_is_module_enabled('accounts')) : ?>
        <div class="rpf-stat-card receivable">
            <h3><?php esc_html_e('Liquid Balance', 'royal-personal-finance'); ?></h3>
            <p class="amount" id="stat-liquid-balance"><?php echo esc_html(rpf_format_amount($wealth['liquid_balance'])); ?></p>
        </div>
        <?php endif; ?>

        <?php if (rpf_is_module_enabled('transactions')) : ?>
        <div class="rpf-stat-card given">
            <h3><?php esc_html_e('Period Income', 'royal-personal-finance'); ?></h3>
            <p class="amount" id="stat-period-income"><?php echo esc_html(rpf_format_amount(0)); ?></p>
        </div>
        <div class="rpf-stat-card payable">
            <h3><?php esc_html_e('Period Expense', 'royal-personal-finance'); ?></h3>
            <p class="amount" id="stat-period-expense"><?php echo esc_html(rpf_format_amount(0)); ?></p>
        </div>
        <?php endif; ?>

        <?php if (rpf_is_module_enabled('qard')) : ?>
        <div class="rpf-stat-card receivable">
            <h3><?php esc_html_e('Qard Receivable', 'royal-personal-finance'); ?></h3>
            <p class="amount" id="stat-receivable"><?php echo esc_html(rpf_format_amount($wealth['receivable'])); ?></p>
        </div>
        <div class="rpf-stat-card payable">
            <h3><?php esc_html_e('Qard Payable', 'royal-personal-finance'); ?></h3>
            <p class="amount" id="stat-payable"><?php echo esc_html(rpf_format_amount($wealth['payable'])); ?></p>
        </div>
        <div class="rpf-stat-card overdue">
            <h3><?php esc_html_e('Overdue Qards', 'royal-personal-finance'); ?></h3>
            <p class="amount" id="stat-overdue"><?php echo esc_html(rpf_format_amount($wealth['overdue_amount'])); ?></p>
        </div>
        <?php endif; ?>

        <?php if (rpf_is_module_enabled('assets')) : ?>
        <div class="rpf-stat-card given">
            <h3><?php esc_html_e('Assets Value', 'royal-personal-finance'); ?></h3>
            <p class="amount" id="stat-assets"><?php echo esc_html(rpf_format_amount($wealth['total_assets'])); ?></p>
        </div>
        <?php endif; ?>

        <?php if (rpf_is_module_enabled('investments')) : ?>
        <div class="rpf-stat-card taken">
            <h3><?php esc_html_e('Investments Value', 'royal-personal-finance'); ?></h3>
            <p class="amount" id="stat-investments"><?php echo esc_html(rpf_format_amount($wealth['total_investments'])); ?></p>
        </div>
        <?php endif; ?>

        <div class="rpf-stat-card receivable">
            <h3><?php esc_html_e('Net Worth', 'royal-personal-finance'); ?></h3>
            <p class="amount" id="stat-net-worth"><?php echo esc_html(rpf_format_amount($wealth['net_worth'])); ?></p>
        </div>

        <?php if (rpf_is_module_enabled('zakat')) : ?>
        <div class="rpf-stat-card taken">
            <h3><?php esc_html_e('Estimated Zakat (2.5%)', 'royal-personal-finance'); ?></h3>
            <p class="amount" id="stat-estimated-zakat"><?php echo esc_html(rpf_format_amount($wealth['estimated_zakat'])); ?></p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Charts Grid -->
    <div class="rpf-dashboard-grid-2">
        <?php if (rpf_is_module_enabled('transactions')) : ?>
        <div class="rpf-card">
            <h3><?php esc_html_e('Cash Flow Trend (Income vs Expense)', 'royal-personal-finance'); ?></h3>
            <div style="height:260px;"><canvas id="rpf-cashflow-chart"></canvas></div>
        </div>
        <?php endif; ?>

        <?php if (rpf_is_module_enabled('qard')) : ?>
        <div class="rpf-card">
            <h3><?php esc_html_e('Qard Hasanah Trend (Given vs Taken)', 'royal-personal-finance'); ?></h3>
            <div style="height:260px;"><canvas id="rpf-qard-trend-chart"></canvas></div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Upcoming Reminders & Tables -->
    <div class="rpf-dashboard-grid-2">
        <?php if ($show_alerts && rpf_is_module_enabled('qard')) : ?>
        <div class="rpf-card">
            <h3><?php esc_html_e('Upcoming & Overdue Qards (Next 14 Days)', 'royal-personal-finance'); ?></h3>
            <?php if ($upcoming_qard) : ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Contact', 'royal-personal-finance'); ?></th>
                            <th><?php esc_html_e('Type', 'royal-personal-finance'); ?></th>
                            <th><?php esc_html_e('Due Date', 'royal-personal-finance'); ?></th>
                            <th><?php esc_html_e('Remaining', 'royal-personal-finance'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($upcoming_qard as $uq) : ?>
                            <tr>
                                <td><strong><?php echo esc_html($uq->contact_name ?: '-'); ?></strong></td>
                                <td><span class="rpf-badge <?php echo 'given' === $uq->type ? 'rpf-badge-blue' : 'rpf-badge-purple'; ?>"><?php echo esc_html(ucfirst($uq->type)); ?></span></td>
                                <td><?php echo esc_html($uq->due_date); ?> <?php if ('overdue' === $uq->status) : ?><span class="rpf-badge rpf-badge-red"><?php esc_html_e('Overdue', 'royal-personal-finance'); ?></span><?php endif; ?></td>
                                <td><strong><?php echo esc_html(rpf_format_amount($uq->remaining_balance)); ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else : ?>
                <p style="color:#64748b;"><?php esc_html_e('No Qard payments due in the next 14 days.', 'royal-personal-finance'); ?></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ($show_alerts && rpf_is_module_enabled('commitments')) : ?>
        <div class="rpf-card">
            <h3><?php esc_html_e('Upcoming Commitments (Next 14 Days)', 'royal-personal-finance'); ?></h3>
            <?php if ($upcoming_comm) : ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Title', 'royal-personal-finance'); ?></th>
                            <th><?php esc_html_e('Contact', 'royal-personal-finance'); ?></th>
                            <th><?php esc_html_e('Due Date', 'royal-personal-finance'); ?></th>
                            <th><?php esc_html_e('Amount', 'royal-personal-finance'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($upcoming_comm as $cm) : ?>
                            <tr>
                                <td><strong><?php echo esc_html($cm->title); ?></strong></td>
                                <td><?php echo esc_html($cm->contact_name ?: '-'); ?></td>
                                <td><?php echo esc_html($cm->due_date); ?></td>
                                <td><strong><?php echo esc_html(rpf_format_amount($cm->amount)); ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else : ?>
                <p style="color:#64748b;"><?php esc_html_e('No pending commitments due in the next 14 days.', 'royal-personal-finance'); ?></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if (rpf_is_module_enabled('accounts')) : ?>
        <div class="rpf-card">
            <h3><?php esc_html_e('Active Account Balances', 'royal-personal-finance'); ?></h3>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Account', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Type', 'royal-personal-finance'); ?></th>
                        <th style="text-align:right;"><?php esc_html_e('Balance', 'royal-personal-finance'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($active_accs) : foreach ($active_accs as $acc) : ?>
                        <tr>
                            <td><strong><?php echo esc_html($acc->account_name); ?></strong></td>
                            <td><?php echo esc_html(ucwords(str_replace('_', ' ', $acc->account_type))); ?></td>
                            <td style="text-align:right;"><strong><?php echo esc_html(rpf_format_amount($acc->current_balance)); ?></strong></td>
                        </tr>
                    <?php endforeach; else : ?>
                        <tr><td colspan="3"><?php esc_html_e('No active accounts found.', 'royal-personal-finance'); ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <?php if (rpf_is_module_enabled('transactions')) : ?>
        <div class="rpf-card">
            <h3><?php esc_html_e('Recent Transactions', 'royal-personal-finance'); ?></h3>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Date', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Type', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Accounts', 'royal-personal-finance'); ?></th>
                        <th style="text-align:right;"><?php esc_html_e('Amount', 'royal-personal-finance'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent_txns) : foreach ($recent_txns as $txn) : ?>
                        <tr>
                            <td><?php echo esc_html($txn->date); ?></td>
                            <td><?php echo esc_html(ucwords(str_replace('_', ' ', $txn->txn_type))); ?></td>
                            <td><?php echo esc_html(trim(($txn->debit_name ?: '-') . ' / ' . ($txn->credit_name ?: '-'))); ?></td>
                            <td style="text-align:right;"><strong><?php echo esc_html(rpf_format_amount($txn->amount)); ?></strong></td>
                        </tr>
                    <?php endforeach; else : ?>
                        <tr><td colspan="4"><?php esc_html_e('No transactions recorded yet.', 'royal-personal-finance'); ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>
