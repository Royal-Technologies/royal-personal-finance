<?php
defined('ABSPATH') || exit;

$accounts = rpf_get_active_accounts();
$contacts = rpf_get_active_contacts();
?>
<div class="wrap rpf-wrap">
    <div class="rpf-page-header">
        <div class="rpf-page-header-content">
            <div class="rpf-page-header-left">
                <h1 class="rpf-page-title"><?php esc_html_e('Transactions & Cash Flow', 'royal-personal-finance'); ?></h1>
                <p class="rpf-page-subtitle"><?php esc_html_e('Unified ledger for Income, Expenses, Transfers, Qard payments, and Zakat', 'royal-personal-finance'); ?></p>
            </div>
            <div class="rpf-page-header-right">
                <button type="button" class="rpf-btn-add-new" id="rpf-add-txn-btn">
                    <span class="dashicons dashicons-plus-alt2"></span>
                    <?php esc_html_e('Add Transaction', 'royal-personal-finance'); ?>
                </button>
            </div>
        </div>
    </div>

    <div class="rpf-card" style="margin-bottom: 16px; padding: 14px 20px;">
        <div style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
            <label for="rpf-txn-type-filter" style="font-weight:700;"><?php esc_html_e('Filter by Type:', 'royal-personal-finance'); ?></label>
            <select id="rpf-txn-type-filter" style="min-width: 220px;">
                <option value="all"><?php esc_html_e('All Transactions', 'royal-personal-finance'); ?></option>
                <option value="income"><?php esc_html_e('Income', 'royal-personal-finance'); ?></option>
                <option value="expense"><?php esc_html_e('Expense', 'royal-personal-finance'); ?></option>
                <option value="transfer"><?php esc_html_e('Transfer', 'royal-personal-finance'); ?></option>
                <option value="qard_given"><?php esc_html_e('Qard Given', 'royal-personal-finance'); ?></option>
                <option value="qard_taken"><?php esc_html_e('Qard Taken', 'royal-personal-finance'); ?></option>
                <option value="qard_return"><?php esc_html_e('Qard Return', 'royal-personal-finance'); ?></option>
                <option value="qard_repayment"><?php esc_html_e('Qard Repayment', 'royal-personal-finance'); ?></option>
                <option value="zakat"><?php esc_html_e('Zakat', 'royal-personal-finance'); ?></option>
            </select>
        </div>
    </div>

    <div class="rpf-card">
        <div class="rpf-table-responsive">
            <table id="rpf-transactions-table" class="display" style="width:100%">
                <thead>
                    <tr>
                        <th><?php esc_html_e('ID', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Voucher', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Date', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Type', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Category / Party', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Debit (+)', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Credit (-)', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Amount', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Description', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Actions', 'royal-personal-finance'); ?></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Transaction Modal -->
<div id="rpf-txn-modal" class="rpf-modal">
    <div class="rpf-modal-content">
        <div class="rpf-modal-header">
            <h2><?php esc_html_e('Add New Transaction', 'royal-personal-finance'); ?></h2>
            <button type="button" class="rpf-modal-close-btn rpf-modal-close">&times;</button>
        </div>
        <div class="rpf-modal-body">
            <form id="rpf-txn-form" class="rpf-ajax-form">
                <input type="hidden" name="action" value="rpf_save_transaction">

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="txn-type"><?php esc_html_e('Transaction Type', 'royal-personal-finance'); ?> *</label>
                        <select id="txn-type" name="txn_type" required>
                            <option value="expense"><?php esc_html_e('Expense', 'royal-personal-finance'); ?></option>
                            <option value="income"><?php esc_html_e('Income', 'royal-personal-finance'); ?></option>
                            <option value="transfer"><?php esc_html_e('Transfer', 'royal-personal-finance'); ?></option>
                        </select>
                    </div>
                    <div class="rpf-form-field">
                        <label for="txn-category"><?php esc_html_e('Category', 'royal-personal-finance'); ?></label>
                        <input type="text" id="txn-category" name="category" list="rpf-txn-categories" placeholder="<?php esc_attr_e('e.g. Salary, Food, Utility', 'royal-personal-finance'); ?>">
                        <datalist id="rpf-txn-categories">
                            <option value="Salary">
                            <option value="Business Income">
                            <option value="Rent">
                            <option value="Dividend">
                            <option value="Gift">
                            <option value="Food">
                            <option value="Medical">
                            <option value="Education">
                            <option value="Utility">
                            <option value="Travel">
                            <option value="Charity">
                            <option value="Family">
                        </datalist>
                    </div>
                </div>

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="txn-date"><?php esc_html_e('Date', 'royal-personal-finance'); ?> *</label>
                        <input type="date" id="txn-date" name="trans_date" value="<?php echo esc_attr(current_time('Y-m-d')); ?>" required>
                    </div>
                    <div class="rpf-form-field">
                        <label for="txn-amount"><?php esc_html_e('Amount', 'royal-personal-finance'); ?> *</label>
                        <input type="number" step="0.01" min="0.01" id="txn-amount" name="trans_amount" required>
                    </div>
                </div>

                <div class="rpf-form-field" id="rpf-debit-wrap" style="display:none;">
                    <label for="txn-debit-acc"><?php esc_html_e('Receiving Account (Debit +)', 'royal-personal-finance'); ?></label>
                    <select id="txn-debit-acc" name="debit_account_id">
                        <option value="0"><?php esc_html_e('-- Select Account --', 'royal-personal-finance'); ?></option>
                        <?php foreach ($accounts as $acc) : ?>
                            <option value="<?php echo esc_attr($acc->id); ?>"><?php echo esc_html($acc->account_name . ' (' . rpf_format_amount($acc->current_balance) . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="rpf-form-field" id="rpf-credit-wrap">
                    <label for="txn-credit-acc"><?php esc_html_e('Paying Account (Credit -)', 'royal-personal-finance'); ?></label>
                    <select id="txn-credit-acc" name="credit_account_id">
                        <option value="0"><?php esc_html_e('-- Select Account --', 'royal-personal-finance'); ?></option>
                        <?php foreach ($accounts as $acc) : ?>
                            <option value="<?php echo esc_attr($acc->id); ?>"><?php echo esc_html($acc->account_name . ' (' . rpf_format_amount($acc->current_balance) . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="rpf-form-field">
                    <label for="txn-contact"><?php esc_html_e('Related Contact (Optional)', 'royal-personal-finance'); ?></label>
                    <select id="txn-contact" name="contact_id">
                        <option value="0"><?php esc_html_e('-- None --', 'royal-personal-finance'); ?></option>
                        <?php foreach ($contacts as $c) : ?>
                            <option value="<?php echo esc_attr($c->id); ?>"><?php echo esc_html($c->name); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="rpf-form-field">
                    <label for="txn-desc"><?php esc_html_e('Description / Notes', 'royal-personal-finance'); ?></label>
                    <textarea id="txn-desc" name="trans_desc" rows="3"></textarea>
                </div>
            </form>
        </div>
        <div class="rpf-modal-footer">
            <button type="button" class="button rpf-modal-close"><?php esc_html_e('Cancel', 'royal-personal-finance'); ?></button>
            <button type="submit" form="rpf-txn-form" class="button button-primary rpf-btn-primary"><?php esc_html_e('Save Transaction', 'royal-personal-finance'); ?></button>
        </div>
    </div>
</div>
