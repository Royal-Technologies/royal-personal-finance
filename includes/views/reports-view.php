<?php
defined('ABSPATH') || exit;

$contacts = rpf_get_active_contacts();
$nonce    = wp_create_nonce('rpf_nonce');
?>
<div class="wrap rpf-wrap rpf-reports-page">
    <div class="rpf-page-header">
        <div class="rpf-page-header-content">
            <div class="rpf-page-header-left">
                <h1 class="rpf-page-title"><?php esc_html_e('Financial Reports & Exports', 'royal-personal-finance'); ?></h1>
                <p class="rpf-page-subtitle"><?php esc_html_e('Generate cash flow, balance sheet, Qard aging, party ledger, and Zakat reports', 'royal-personal-finance'); ?></p>
            </div>
        </div>
    </div>

    <div class="rpf-card" style="margin-bottom: 20px;">
        <div style="display:flex; gap:16px; align-items:flex-end; flex-wrap:wrap;">
            <div style="flex:1; min-width:220px;">
                <label for="rpf-report-type" style="display:block; margin-bottom:6px; font-weight:700;"><?php esc_html_e('Report Type', 'royal-personal-finance'); ?></label>
                <select id="rpf-report-type" style="width:100%;">
                    <option value="income_vs_expense"><?php esc_html_e('Income vs Expense Cash Flow', 'royal-personal-finance'); ?></option>
                    <option value="net_worth"><?php esc_html_e('Personal Net Worth Balance Sheet', 'royal-personal-finance'); ?></option>
                    <option value="account_balances"><?php esc_html_e('Account Balances', 'royal-personal-finance'); ?></option>
                    <option value="qard_summary"><?php esc_html_e('Qard Hasanah Summary & Aging', 'royal-personal-finance'); ?></option>
                    <option value="contact_ledger"><?php esc_html_e('Contact / Party Ledger Statement', 'royal-personal-finance'); ?></option>
                    <option value="asset_valuation"><?php esc_html_e('Asset Register & Valuation', 'royal-personal-finance'); ?></option>
                    <option value="investment_summary"><?php esc_html_e('Investment Portfolio & ROI', 'royal-personal-finance'); ?></option>
                    <option value="zakat_summary"><?php esc_html_e('Zakat History & Payment Summary', 'royal-personal-finance'); ?></option>
                </select>
            </div>

            <div style="flex:1; min-width:220px;" id="rpf-report-date-wrap">
                <label for="rpf-report-date-range" style="display:block; margin-bottom:6px; font-weight:700;"><?php esc_html_e('Date Range', 'royal-personal-finance'); ?></label>
                <input type="text" id="rpf-report-date-range" class="regular-text" style="width:100%; text-align:center; cursor:pointer;">
            </div>

            <div style="flex:1; min-width:220px; display:none;" id="rpf-report-contact-wrap">
                <label for="rpf-report-contact" style="display:block; margin-bottom:6px; font-weight:700;"><?php esc_html_e('Select Contact', 'royal-personal-finance'); ?></label>
                <select id="rpf-report-contact" style="width:100%;">
                    <option value="0"><?php esc_html_e('-- Choose Contact --', 'royal-personal-finance'); ?></option>
                    <?php foreach ($contacts as $c) : ?>
                        <option value="<?php echo esc_attr($c->id); ?>"><?php echo esc_html($c->name); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <button type="button" id="rpf-generate-report-btn" class="button button-primary button-large rpf-btn-primary">
                    <span class="dashicons dashicons-chart-pie" style="margin-top:4px;"></span>
                    <?php esc_html_e('Generate Report', 'royal-personal-finance'); ?>
                </button>
            </div>
        </div>
    </div>

    <div id="rpf-report-display-area" class="rpf-card" style="display:none; margin-bottom:20px;">
        <div style="display:flex; justify-content:flex-end; gap:10px; margin-bottom:16px;">
            <a href="#" id="rpf-download-report-pdf" target="_blank" class="button button-secondary">
                <span class="dashicons dashicons-pdf" style="margin-top:4px;"></span>
                <?php esc_html_e('Download PDF', 'royal-personal-finance'); ?>
            </a>
            <button type="button" id="rpf-btn-print-report" class="button button-primary">
                <span class="dashicons dashicons-printer" style="margin-top:4px;"></span>
                <?php esc_html_e('Print Report', 'royal-personal-finance'); ?>
            </button>
        </div>
        <div id="rpf-report-content" class="rpf-table-responsive"></div>
    </div>

    <div class="rpf-card">
        <h3><?php esc_html_e('Quick CSV Exports', 'royal-personal-finance'); ?></h3>
        <p style="color:#64748b;"><?php esc_html_e('Download clean spreadsheet-safe CSV backups of your financial records.', 'royal-personal-finance'); ?></p>
        <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:14px;">
            <a href="<?php echo esc_url(admin_url('admin-ajax.php?action=rpf_export_csv&dataset=qards&type=given&nonce=' . $nonce)); ?>" class="button"><?php esc_html_e('Export Qard Given (CSV)', 'royal-personal-finance'); ?></a>
            <a href="<?php echo esc_url(admin_url('admin-ajax.php?action=rpf_export_csv&dataset=qards&type=taken&nonce=' . $nonce)); ?>" class="button"><?php esc_html_e('Export Qard Taken (CSV)', 'royal-personal-finance'); ?></a>
            <a href="<?php echo esc_url(admin_url('admin-ajax.php?action=rpf_export_csv&dataset=qards&type=all&nonce=' . $nonce)); ?>" class="button"><?php esc_html_e('Export All Qards (CSV)', 'royal-personal-finance'); ?></a>
            <a href="<?php echo esc_url(admin_url('admin-ajax.php?action=rpf_export_csv&dataset=transactions&nonce=' . $nonce)); ?>" class="button button-primary"><?php esc_html_e('Export All Transactions (CSV)', 'royal-personal-finance'); ?></a>
        </div>
    </div>
</div>
