<?php
defined('ABSPATH') || exit;

$general  = rpf_get_general_settings();
$accounts = rpf_get_active_accounts();
$wealth   = rpf_calculate_live_wealth();
?>
<div class="wrap rpf-wrap">
    <div class="rpf-page-header">
        <div class="rpf-page-header-content">
            <div class="rpf-page-header-left">
                <h1 class="rpf-page-title"><?php esc_html_e('Accounts & Wallets', 'royal-personal-finance'); ?></h1>
                <p class="rpf-page-subtitle"><?php esc_html_e('Manage Cash, Bank, Mobile Banking, Digital Wallets, and account transfers', 'royal-personal-finance'); ?></p>
            </div>
            <div class="rpf-page-header-right" style="display:flex; gap:10px; flex-wrap:wrap;">
                <button type="button" class="rpf-btn-add-new" id="rpf-open-transfer-btn">
                    <span class="dashicons dashicons-randomize"></span>
                    <?php esc_html_e('Transfer Funds', 'royal-personal-finance'); ?>
                </button>
                <button type="button" class="rpf-btn-add-new" id="rpf-add-account-btn">
                    <span class="dashicons dashicons-plus-alt2"></span>
                    <?php esc_html_e('Add Account', 'royal-personal-finance'); ?>
                </button>
            </div>
        </div>
    </div>

    <div class="rpf-stats-grid" style="margin-bottom: 20px;">
        <div class="rpf-stat-card receivable">
            <h3><?php esc_html_e('Total Active Balance', 'royal-personal-finance'); ?></h3>
            <p class="amount"><?php echo esc_html(rpf_format_amount($wealth['liquid_balance'])); ?></p>
        </div>
        <div class="rpf-stat-card given">
            <h3><?php esc_html_e('Active Accounts', 'royal-personal-finance'); ?></h3>
            <p class="amount"><?php echo esc_html(count($accounts)); ?></p>
        </div>
    </div>

    <div class="rpf-card">
        <div class="rpf-table-responsive">
            <table id="rpf-accounts-table" class="display" style="width:100%">
                <thead>
                    <tr>
                        <th><?php esc_html_e('ID', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Account Name', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Type', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Currency', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Current Balance', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Status', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Actions', 'royal-personal-finance'); ?></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add / Edit Account Modal -->
<div id="rpf-account-modal" class="rpf-modal">
    <div class="rpf-modal-content">
        <div class="rpf-modal-header">
            <h2 id="rpf-account-modal-title"><?php esc_html_e('Add New Account', 'royal-personal-finance'); ?></h2>
            <button type="button" class="rpf-modal-close-btn rpf-modal-close">&times;</button>
        </div>
        <div class="rpf-modal-body">
            <form id="rpf-account-form" class="rpf-ajax-form">
                <input type="hidden" name="action" value="rpf_save_account">
                <input type="hidden" name="id" id="account-id" value="">

                <div class="rpf-form-field">
                    <label for="account-name"><?php esc_html_e('Account Name', 'royal-personal-finance'); ?> *</label>
                    <input type="text" id="account-name" name="account_name" required>
                </div>

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="account-type"><?php esc_html_e('Account Type', 'royal-personal-finance'); ?></label>
                        <select id="account-type" name="account_type">
                            <option value="cash"><?php esc_html_e('Cash', 'royal-personal-finance'); ?></option>
                            <option value="bank"><?php esc_html_e('Bank Account', 'royal-personal-finance'); ?></option>
                            <option value="mobile_banking"><?php esc_html_e('Mobile Banking (bKash / Nagad)', 'royal-personal-finance'); ?></option>
                            <option value="wallet"><?php esc_html_e('Digital Wallet', 'royal-personal-finance'); ?></option>
                            <option value="credit_card"><?php esc_html_e('Credit Card', 'royal-personal-finance'); ?></option>
                        </select>
                    </div>
                    <div class="rpf-form-field">
                        <label for="account-currency"><?php esc_html_e('Currency Code', 'royal-personal-finance'); ?></label>
                        <input type="text" id="account-currency" name="currency" value="<?php echo esc_attr($general['currency_name'] ?? 'BDT'); ?>">
                    </div>
                </div>

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="account-balance"><?php esc_html_e('Current Balance', 'royal-personal-finance'); ?> *</label>
                        <input type="number" step="0.01" id="account-balance" name="current_balance" value="0.00" required>
                    </div>
                    <div class="rpf-form-field">
                        <label for="account-status"><?php esc_html_e('Status', 'royal-personal-finance'); ?></label>
                        <select id="account-status" name="status">
                            <option value="active"><?php esc_html_e('Active', 'royal-personal-finance'); ?></option>
                            <option value="inactive"><?php esc_html_e('Inactive', 'royal-personal-finance'); ?></option>
                        </select>
                    </div>
                </div>

                <div class="rpf-form-field">
                    <label for="account-notes"><?php esc_html_e('Notes', 'royal-personal-finance'); ?></label>
                    <textarea id="account-notes" name="notes" rows="2"></textarea>
                </div>
            </form>
        </div>
        <div class="rpf-modal-footer">
            <button type="button" class="button rpf-modal-close"><?php esc_html_e('Cancel', 'royal-personal-finance'); ?></button>
            <button type="submit" form="rpf-account-form" class="button button-primary rpf-btn-primary"><?php esc_html_e('Save Account', 'royal-personal-finance'); ?></button>
        </div>
    </div>
</div>

<!-- Transfer Modal -->
<div id="rpf-transfer-modal" class="rpf-modal">
    <div class="rpf-modal-content">
        <div class="rpf-modal-header">
            <h2><?php esc_html_e('Transfer Between Accounts', 'royal-personal-finance'); ?></h2>
            <button type="button" class="rpf-modal-close-btn rpf-modal-close">&times;</button>
        </div>
        <div class="rpf-modal-body">
            <form id="rpf-transfer-form" class="rpf-ajax-form">
                <input type="hidden" name="action" value="rpf_transfer_accounts">

                <div class="rpf-form-field">
                    <label for="transfer-from"><?php esc_html_e('From Account (Source)', 'royal-personal-finance'); ?> *</label>
                    <select id="transfer-from" name="from_account_id" required>
                        <option value=""><?php esc_html_e('-- Select Account --', 'royal-personal-finance'); ?></option>
                        <?php foreach ($accounts as $acc) : ?>
                            <option value="<?php echo esc_attr($acc->id); ?>"><?php echo esc_html($acc->account_name . ' (' . rpf_format_amount($acc->current_balance) . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="rpf-form-field">
                    <label for="transfer-to"><?php esc_html_e('To Account (Destination)', 'royal-personal-finance'); ?> *</label>
                    <select id="transfer-to" name="to_account_id" required>
                        <option value=""><?php esc_html_e('-- Select Account --', 'royal-personal-finance'); ?></option>
                        <?php foreach ($accounts as $acc) : ?>
                            <option value="<?php echo esc_attr($acc->id); ?>"><?php echo esc_html($acc->account_name . ' (' . rpf_format_amount($acc->current_balance) . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="transfer-amount"><?php esc_html_e('Amount', 'royal-personal-finance'); ?> *</label>
                        <input type="number" step="0.01" min="0.01" id="transfer-amount" name="amount" required>
                    </div>
                    <div class="rpf-form-field">
                        <label for="transfer-date"><?php esc_html_e('Date', 'royal-personal-finance'); ?> *</label>
                        <input type="date" id="transfer-date" name="date" value="<?php echo esc_attr(current_time('Y-m-d')); ?>" required>
                    </div>
                </div>

                <div class="rpf-form-field">
                    <label for="transfer-desc"><?php esc_html_e('Description', 'royal-personal-finance'); ?></label>
                    <textarea id="transfer-desc" name="description" rows="2"></textarea>
                </div>
            </form>
        </div>
        <div class="rpf-modal-footer">
            <button type="button" class="button rpf-modal-close"><?php esc_html_e('Cancel', 'royal-personal-finance'); ?></button>
            <button type="submit" form="rpf-transfer-form" class="button button-primary rpf-btn-primary"><?php esc_html_e('Complete Transfer', 'royal-personal-finance'); ?></button>
        </div>
    </div>
</div>
