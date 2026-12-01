<?php
defined('ABSPATH') || exit;

$wealth   = rpf_calculate_live_wealth();
$accounts = rpf_get_active_accounts();
?>
<div class="wrap rpf-wrap">
    <div class="rpf-page-header">
        <div class="rpf-page-header-content">
            <div class="rpf-page-header-left">
                <h1 class="rpf-page-title"><?php esc_html_e('Smart Zakat Calculator', 'royal-personal-finance'); ?></h1>
                <p class="rpf-page-subtitle"><?php esc_html_e('Pull live balances, assets, investments, and Qard liabilities to calculate annual 2.5% Zakat', 'royal-personal-finance'); ?></p>
            </div>
            <div class="rpf-page-header-right">
                <button type="button" class="rpf-btn-add-new" id="rpf-add-zakat-btn">
                    <span class="dashicons dashicons-calculator"></span>
                    <?php esc_html_e('New Zakat Calculation', 'royal-personal-finance'); ?>
                </button>
            </div>
        </div>
    </div>

    <!-- Live Wealth Snapshot -->
    <div class="rpf-stats-grid" style="margin-bottom: 20px;">
        <div class="rpf-stat-card receivable">
            <h3><?php esc_html_e('Gross Zakatable Wealth', 'royal-personal-finance'); ?></h3>
            <p class="amount"><?php echo esc_html(rpf_format_amount($wealth['gross_zakatable'])); ?></p>
        </div>
        <div class="rpf-stat-card payable">
            <h3><?php esc_html_e('Deductible Liabilities (Qard Taken)', 'royal-personal-finance'); ?></h3>
            <p class="amount"><?php echo esc_html(rpf_format_amount($wealth['eligible_liabilities'])); ?></p>
        </div>
        <div class="rpf-stat-card given">
            <h3><?php esc_html_e('Net Zakatable Wealth', 'royal-personal-finance'); ?></h3>
            <p class="amount"><?php echo esc_html(rpf_format_amount($wealth['net_zakatable'])); ?></p>
        </div>
        <div class="rpf-stat-card taken">
            <h3><?php esc_html_e('Estimated 2.5% Zakat', 'royal-personal-finance'); ?></h3>
            <p class="amount"><?php echo esc_html(rpf_format_amount($wealth['estimated_zakat'])); ?></p>
        </div>
    </div>

    <div class="rpf-card">
        <div class="rpf-table-responsive">
            <table id="rpf-zakat-table" class="display" style="width:100%">
                <thead>
                    <tr>
                        <th><?php esc_html_e('ID', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Fiscal / Hijri Year', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Date', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Gross Wealth', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Liabilities', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Net Wealth', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Nisab', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Zakat (2.5%)', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Status', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Actions', 'royal-personal-finance'); ?></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Zakat Calculation Modal -->
<div id="rpf-zakat-modal" class="rpf-modal">
    <div class="rpf-modal-content rpf-modal-lg">
        <div class="rpf-modal-header">
            <h2 id="rpf-zakat-modal-title"><?php esc_html_e('Zakat Calculation', 'royal-personal-finance'); ?></h2>
            <button type="button" class="rpf-modal-close-btn rpf-modal-close">&times;</button>
        </div>
        <div class="rpf-modal-body">
            <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:10px; padding:12px 16px; margin-bottom:16px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                <span style="color:#166534; font-weight:600;"><?php esc_html_e('Auto-fill Gross Wealth & Liabilities from live Accounts, Assets, Investments & Qards:', 'royal-personal-finance'); ?></span>
                <button type="button" id="rpf-pull-live-wealth-btn" class="button button-secondary">
                    <span class="dashicons dashicons-update" style="margin-top:3px;"></span>
                    <?php esc_html_e('Pull Live Wealth', 'royal-personal-finance'); ?>
                </button>
            </div>
            <div id="rpf-live-breakdown" style="display:none; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:10px 14px; margin-bottom:14px; font-size:13px; color:#334155;"></div>

            <form id="rpf-zakat-form" class="rpf-ajax-form">
                <input type="hidden" name="action" value="rpf_save_zakat">
                <input type="hidden" name="id" id="zakat-id" value="">

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="zakat-fiscal-year"><?php esc_html_e('Fiscal / Hijri Year', 'royal-personal-finance'); ?> *</label>
                        <input type="text" id="zakat-fiscal-year" name="fiscal_year" placeholder="e.g. 2026-2027 / 1448H" required>
                    </div>
                    <div class="rpf-form-field">
                        <label for="zakat-date"><?php esc_html_e('Calculation Date', 'royal-personal-finance'); ?> *</label>
                        <input type="date" id="zakat-date" name="calculation_date" value="<?php echo esc_attr(current_time('Y-m-d')); ?>" required>
                    </div>
                </div>

                <!-- Nisab Helper -->
                <div style="background:#fffbeb; border:1px solid #fde68a; border-radius:10px; padding:12px 16px; margin-bottom:16px;">
                    <div class="rpf-form-grid">
                        <div class="rpf-form-field">
                            <label for="zakat-nisab-basis"><?php esc_html_e('Nisab Standard', 'royal-personal-finance'); ?></label>
                            <select id="zakat-nisab-basis" name="nisab_basis">
                                <option value="silver"><?php esc_html_e('Silver (612.36 grams)', 'royal-personal-finance'); ?></option>
                                <option value="gold"><?php esc_html_e('Gold (87.48 grams)', 'royal-personal-finance'); ?></option>
                                <option value="custom"><?php esc_html_e('Custom Threshold', 'royal-personal-finance'); ?></option>
                            </select>
                        </div>
                        <div class="rpf-form-field">
                            <label for="zakat-metal-price"><?php esc_html_e('Current Price per Gram (Optional Helper)', 'royal-personal-finance'); ?></label>
                            <input type="number" step="0.01" id="zakat-metal-price" placeholder="<?php esc_attr_e('Enter price/g to compute Nisab', 'royal-personal-finance'); ?>">
                        </div>
                    </div>
                </div>

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="zakat-gross-wealth"><?php esc_html_e('Gross Zakatable Wealth', 'royal-personal-finance'); ?> *</label>
                        <input type="number" step="0.01" id="zakat-gross-wealth" name="gross_wealth" value="0.00" required>
                    </div>
                    <div class="rpf-form-field">
                        <label for="zakat-liabilities"><?php esc_html_e('Eligible Liabilities', 'royal-personal-finance'); ?> *</label>
                        <input type="number" step="0.01" id="zakat-liabilities" name="eligible_liabilities" value="0.00" required>
                    </div>
                </div>

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="zakat-net-wealth"><?php esc_html_e('Net Zakatable Wealth', 'royal-personal-finance'); ?></label>
                        <input type="number" step="0.01" id="zakat-net-wealth" name="net_wealth" value="0.00" readonly style="background:#f1f5f9;">
                    </div>
                    <div class="rpf-form-field">
                        <label for="zakat-nisab"><?php esc_html_e('Nisab Threshold Value', 'royal-personal-finance'); ?> *</label>
                        <input type="number" step="0.01" id="zakat-nisab" name="nisab_value" value="0.00" required>
                    </div>
                </div>

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="zakat-calculated"><?php esc_html_e('Calculated Zakat (2.5%)', 'royal-personal-finance'); ?></label>
                        <input type="number" step="0.01" id="zakat-calculated" name="calculated_zakat" value="0.00" readonly style="background:#f0fdf4; color:#15803d; font-weight:800;">
                    </div>
                    <div class="rpf-form-field">
                        <label for="zakat-status"><?php esc_html_e('Status', 'royal-personal-finance'); ?></label>
                        <select id="zakat-status" name="status">
                            <option value="draft"><?php esc_html_e('Draft', 'royal-personal-finance'); ?></option>
                            <option value="final"><?php esc_html_e('Finalized (Due)', 'royal-personal-finance'); ?></option>
                            <option value="paid"><?php esc_html_e('Paid', 'royal-personal-finance'); ?></option>
                        </select>
                    </div>
                </div>

                <div class="rpf-form-field">
                    <label for="zakat-notes"><?php esc_html_e('Notes', 'royal-personal-finance'); ?></label>
                    <textarea id="zakat-notes" name="notes" rows="2"></textarea>
                </div>
            </form>
        </div>
        <div class="rpf-modal-footer">
            <button type="button" class="button rpf-modal-close"><?php esc_html_e('Cancel', 'royal-personal-finance'); ?></button>
            <button type="submit" form="rpf-zakat-form" class="button button-primary rpf-btn-primary"><?php esc_html_e('Save Zakat Record', 'royal-personal-finance'); ?></button>
        </div>
    </div>
</div>

<!-- Pay Zakat Modal -->
<div id="rpf-pay-zakat-modal" class="rpf-modal">
    <div class="rpf-modal-content">
        <div class="rpf-modal-header">
            <h2><?php esc_html_e('Pay / Disburse Zakat', 'royal-personal-finance'); ?></h2>
            <button type="button" class="rpf-modal-close-btn rpf-modal-close">&times;</button>
        </div>
        <div class="rpf-modal-body">
            <p id="rpf-pay-zakat-info" style="font-weight:600; color:#475569; margin-bottom:14px;"></p>
            <form id="rpf-pay-zakat-form" class="rpf-ajax-form">
                <input type="hidden" name="action" value="rpf_pay_zakat">
                <input type="hidden" name="zakat_id" id="pay-zakat-id">

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="pay-zakat-amount"><?php esc_html_e('Payment Amount', 'royal-personal-finance'); ?> *</label>
                        <input type="number" step="0.01" min="0.01" id="pay-zakat-amount" name="amount" required>
                    </div>
                    <div class="rpf-form-field">
                        <label for="pay-zakat-date"><?php esc_html_e('Date', 'royal-personal-finance'); ?> *</label>
                        <input type="date" id="pay-zakat-date" name="date" value="<?php echo esc_attr(current_time('Y-m-d')); ?>" required>
                    </div>
                </div>

                <?php if (rpf_is_module_enabled('accounts')) : ?>
                <div class="rpf-form-field">
                    <label for="pay-zakat-account"><?php esc_html_e('Deduct From Account (Optional)', 'royal-personal-finance'); ?></label>
                    <select id="pay-zakat-account" name="account_id">
                        <option value="0"><?php esc_html_e('-- Do Not Deduct From Account --', 'royal-personal-finance'); ?></option>
                        <?php foreach ($accounts as $acc) : ?>
                            <option value="<?php echo esc_attr($acc->id); ?>"><?php echo esc_html($acc->account_name . ' (' . rpf_format_amount($acc->current_balance) . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div class="rpf-form-field">
                    <label for="pay-zakat-notes"><?php esc_html_e('Recipient / Notes', 'royal-personal-finance'); ?></label>
                    <textarea id="pay-zakat-notes" name="notes" rows="2"></textarea>
                </div>
            </form>
        </div>
        <div class="rpf-modal-footer">
            <button type="button" class="button rpf-modal-close"><?php esc_html_e('Cancel', 'royal-personal-finance'); ?></button>
            <button type="submit" form="rpf-pay-zakat-form" class="button button-primary rpf-btn-primary"><?php esc_html_e('Record Zakat Payment', 'royal-personal-finance'); ?></button>
        </div>
    </div>
</div>
