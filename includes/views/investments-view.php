<?php
defined('ABSPATH') || exit;

$wealth   = rpf_calculate_live_wealth();
$contacts = rpf_get_active_contacts();
?>
<div class="wrap rpf-wrap">
    <div class="rpf-page-header">
        <div class="rpf-page-header-content">
            <div class="rpf-page-header-left">
                <h1 class="rpf-page-title"><?php esc_html_e('Investments & ROI', 'royal-personal-finance'); ?></h1>
                <p class="rpf-page-subtitle"><?php esc_html_e('Track Mudarabah businesses, stocks, mutual funds, and capital returns', 'royal-personal-finance'); ?></p>
            </div>
            <div class="rpf-page-header-right">
                <button type="button" class="rpf-btn-add-new" id="rpf-add-investment-btn">
                    <span class="dashicons dashicons-plus-alt2"></span>
                    <?php esc_html_e('Add New Investment', 'royal-personal-finance'); ?>
                </button>
            </div>
        </div>
    </div>

    <div class="rpf-stats-grid" style="margin-bottom: 20px;">
        <div class="rpf-stat-card given">
            <h3><?php esc_html_e('Capital Invested', 'royal-personal-finance'); ?></h3>
            <p class="amount"><?php echo esc_html(rpf_format_amount($wealth['invested_capital'])); ?></p>
        </div>
        <div class="rpf-stat-card receivable">
            <h3><?php esc_html_e('Current Portfolio Value', 'royal-personal-finance'); ?></h3>
            <p class="amount"><?php echo esc_html(rpf_format_amount($wealth['total_investments'])); ?></p>
        </div>
        <div class="rpf-stat-card <?php echo $wealth['investment_gain'] >= 0 ? 'receivable' : 'payable'; ?>">
            <h3><?php esc_html_e('Net Gain / Loss', 'royal-personal-finance'); ?></h3>
            <p class="amount"><?php echo esc_html(rpf_format_amount($wealth['investment_gain'])); ?></p>
        </div>
    </div>

    <div class="rpf-card">
        <div class="rpf-table-responsive">
            <table id="rpf-investments-table" class="display" style="width:100%">
                <thead>
                    <tr>
                        <th><?php esc_html_e('ID', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Type', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Title / Partner', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Capital Invested', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Current Value', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('ROI (%)', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Zakat?', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Status', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Actions', 'royal-personal-finance'); ?></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add / Edit Investment Modal -->
<div id="rpf-investment-modal" class="rpf-modal">
    <div class="rpf-modal-content">
        <div class="rpf-modal-header">
            <h2 id="rpf-investment-modal-title"><?php esc_html_e('Add New Investment', 'royal-personal-finance'); ?></h2>
            <button type="button" class="rpf-modal-close-btn rpf-modal-close">&times;</button>
        </div>
        <div class="rpf-modal-body">
            <form id="rpf-investment-form" class="rpf-ajax-form">
                <input type="hidden" name="action" value="rpf_save_investment">
                <input type="hidden" name="id" id="investment-id" value="">

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="investment-title"><?php esc_html_e('Investment Title', 'royal-personal-finance'); ?> *</label>
                        <input type="text" id="investment-title" name="title" required>
                    </div>
                    <div class="rpf-form-field">
                        <label for="investment-type"><?php esc_html_e('Type', 'royal-personal-finance'); ?></label>
                        <select id="investment-type" name="type">
                            <option value="business"><?php esc_html_e('Business (Mudarabah / Musharakah)', 'royal-personal-finance'); ?></option>
                            <option value="stocks"><?php esc_html_e('Stocks / Shares', 'royal-personal-finance'); ?></option>
                            <option value="mutual_funds"><?php esc_html_e('Mutual Funds', 'royal-personal-finance'); ?></option>
                            <option value="savings_certificate"><?php esc_html_e('Islamic Bond / Sukuk', 'royal-personal-finance'); ?></option>
                            <option value="gold"><?php esc_html_e('Gold Investment', 'royal-personal-finance'); ?></option>
                            <option value="foreign_currency"><?php esc_html_e('Foreign Currency', 'royal-personal-finance'); ?></option>
                            <option value="private"><?php esc_html_e('Private Investment', 'royal-personal-finance'); ?></option>
                            <option value="other"><?php esc_html_e('Other', 'royal-personal-finance'); ?></option>
                        </select>
                    </div>
                </div>

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="investment-contact"><?php esc_html_e('Partner / Institution (Optional)', 'royal-personal-finance'); ?></label>
                        <select id="investment-contact" name="contact_id">
                            <option value="0"><?php esc_html_e('-- None --', 'royal-personal-finance'); ?></option>
                            <?php foreach ($contacts as $c) : ?>
                                <option value="<?php echo esc_attr($c->id); ?>"><?php echo esc_html($c->name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="rpf-form-field">
                        <label for="investment-start-date"><?php esc_html_e('Start Date', 'royal-personal-finance'); ?></label>
                        <input type="date" id="investment-start-date" name="start_date" value="<?php echo esc_attr(current_time('Y-m-d')); ?>">
                    </div>
                </div>

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="investment-capital"><?php esc_html_e('Capital Invested', 'royal-personal-finance'); ?> *</label>
                        <input type="number" step="0.01" id="investment-capital" name="capital_invested" value="0.00" required>
                    </div>
                    <div class="rpf-form-field">
                        <label for="investment-current-value"><?php esc_html_e('Current Value', 'royal-personal-finance'); ?> *</label>
                        <input type="number" step="0.01" id="investment-current-value" name="current_value" value="0.00" required>
                    </div>
                </div>

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="investment-roi"><?php esc_html_e('ROI (%) — Auto if empty', 'royal-personal-finance'); ?></label>
                        <input type="number" step="0.01" id="investment-roi" name="roi" placeholder="<?php esc_attr_e('Auto-calculated', 'royal-personal-finance'); ?>">
                    </div>
                    <div class="rpf-form-field">
                        <label for="investment-status"><?php esc_html_e('Status', 'royal-personal-finance'); ?></label>
                        <select id="investment-status" name="status">
                            <option value="active"><?php esc_html_e('Active', 'royal-personal-finance'); ?></option>
                            <option value="closed"><?php esc_html_e('Closed / Withdrawn', 'royal-personal-finance'); ?></option>
                        </select>
                    </div>
                </div>

                <div class="rpf-form-field" style="margin: 8px 0 14px;">
                    <label style="font-weight:700; cursor:pointer;">
                        <input type="checkbox" id="investment-zakat" name="is_zakat_applicable" value="1" checked>
                        <?php esc_html_e('Include in Zakat Calculation', 'royal-personal-finance'); ?>
                    </label>
                </div>

                <div class="rpf-form-field">
                    <label for="investment-notes"><?php esc_html_e('Notes', 'royal-personal-finance'); ?></label>
                    <textarea id="investment-notes" name="notes" rows="2"></textarea>
                </div>
            </form>
        </div>
        <div class="rpf-modal-footer">
            <button type="button" class="button rpf-modal-close"><?php esc_html_e('Cancel', 'royal-personal-finance'); ?></button>
            <button type="submit" form="rpf-investment-form" class="button button-primary rpf-btn-primary"><?php esc_html_e('Save Investment', 'royal-personal-finance'); ?></button>
        </div>
    </div>
</div>
