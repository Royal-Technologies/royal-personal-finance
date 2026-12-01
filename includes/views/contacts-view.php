<?php
defined('ABSPATH') || exit;
?>
<div class="wrap rpf-wrap">
    <div class="rpf-page-header">
        <div class="rpf-page-header-content">
            <div class="rpf-page-header-left">
                <h1 class="rpf-page-title"><?php esc_html_e('Contacts & Party Ledger', 'royal-personal-finance'); ?></h1>
                <p class="rpf-page-subtitle"><?php esc_html_e('Manage people, companies, borrowers, lenders, and inspect party balances', 'royal-personal-finance'); ?></p>
            </div>
            <div class="rpf-page-header-right">
                <button type="button" class="rpf-btn-add-new" id="rpf-add-contact-btn">
                    <span class="dashicons dashicons-plus-alt2"></span>
                    <?php esc_html_e('Add New Contact', 'royal-personal-finance'); ?>
                </button>
            </div>
        </div>
    </div>

    <div class="rpf-card">
        <div class="rpf-table-responsive">
            <table id="rpf-contacts-table" class="display" style="width:100%">
                <thead>
                    <tr>
                        <th><?php esc_html_e('ID', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Name', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Phone', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Type & Role', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Receivable', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Payable', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Net Balance', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Status', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Actions', 'royal-personal-finance'); ?></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add / Edit Contact Modal -->
<div id="rpf-contact-modal" class="rpf-modal">
    <div class="rpf-modal-content">
        <div class="rpf-modal-header">
            <h2 id="rpf-contact-modal-title"><?php esc_html_e('Add New Contact', 'royal-personal-finance'); ?></h2>
            <button type="button" class="rpf-modal-close-btn rpf-modal-close">&times;</button>
        </div>
        <div class="rpf-modal-body">
            <form id="rpf-contact-form" class="rpf-ajax-form">
                <input type="hidden" name="action" value="rpf_add_contact">
                <input type="hidden" name="id" id="contact-id" value="">

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="contact-name"><?php esc_html_e('Full Name / Company', 'royal-personal-finance'); ?> *</label>
                        <input type="text" id="contact-name" name="name" required>
                    </div>
                    <div class="rpf-form-field">
                        <label for="contact-phone"><?php esc_html_e('Phone', 'royal-personal-finance'); ?></label>
                        <input type="text" id="contact-phone" name="phone">
                    </div>
                </div>

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="contact-email"><?php esc_html_e('Email', 'royal-personal-finance'); ?></label>
                        <input type="email" id="contact-email" name="email">
                    </div>
                    <div class="rpf-form-field">
                        <label for="contact-type"><?php esc_html_e('Type', 'royal-personal-finance'); ?></label>
                        <select id="contact-type" name="type">
                            <option value="person"><?php esc_html_e('Person', 'royal-personal-finance'); ?></option>
                            <option value="company"><?php esc_html_e('Company', 'royal-personal-finance'); ?></option>
                        </select>
                    </div>
                </div>

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="contact-role"><?php esc_html_e('Role', 'royal-personal-finance'); ?></label>
                        <select id="contact-role" name="role">
                            <option value="other"><?php esc_html_e('General / Other', 'royal-personal-finance'); ?></option>
                            <option value="debtor"><?php esc_html_e('Debtor (Borrower)', 'royal-personal-finance'); ?></option>
                            <option value="creditor"><?php esc_html_e('Creditor (Lender)', 'royal-personal-finance'); ?></option>
                            <option value="family"><?php esc_html_e('Family', 'royal-personal-finance'); ?></option>
                            <option value="investor"><?php esc_html_e('Investor / Partner', 'royal-personal-finance'); ?></option>
                            <option value="customer"><?php esc_html_e('Customer', 'royal-personal-finance'); ?></option>
                            <option value="supplier"><?php esc_html_e('Supplier', 'royal-personal-finance'); ?></option>
                            <option value="employee"><?php esc_html_e('Employee', 'royal-personal-finance'); ?></option>
                        </select>
                    </div>
                    <div class="rpf-form-field">
                        <label for="contact-status"><?php esc_html_e('Status', 'royal-personal-finance'); ?></label>
                        <select id="contact-status" name="status">
                            <option value="active"><?php esc_html_e('Active', 'royal-personal-finance'); ?></option>
                            <option value="inactive"><?php esc_html_e('Inactive', 'royal-personal-finance'); ?></option>
                        </select>
                    </div>
                </div>

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="contact-nid"><?php esc_html_e('National ID', 'royal-personal-finance'); ?></label>
                        <input type="text" id="contact-nid" name="national_id">
                    </div>
                    <div class="rpf-form-field">
                        <label for="contact-tin"><?php esc_html_e('TIN / Tax ID', 'royal-personal-finance'); ?></label>
                        <input type="text" id="contact-tin" name="tin">
                    </div>
                </div>

                <div class="rpf-form-field">
                    <label for="contact-address"><?php esc_html_e('Address', 'royal-personal-finance'); ?></label>
                    <textarea id="contact-address" name="address" rows="2"></textarea>
                </div>

                <div class="rpf-form-field">
                    <label for="contact-notes"><?php esc_html_e('Notes', 'royal-personal-finance'); ?></label>
                    <textarea id="contact-notes" name="notes" rows="2"></textarea>
                </div>
            </form>
        </div>
        <div class="rpf-modal-footer">
            <button type="button" class="button rpf-modal-close"><?php esc_html_e('Cancel', 'royal-personal-finance'); ?></button>
            <button type="submit" form="rpf-contact-form" class="button button-primary rpf-btn-primary"><?php esc_html_e('Save Contact', 'royal-personal-finance'); ?></button>
        </div>
    </div>
</div>

<!-- Contact Ledger Drawer -->
<div id="rpf-ledger-modal" class="rpf-modal">
    <div class="rpf-modal-content rpf-modal-lg">
        <div class="rpf-modal-header">
            <h2 id="rpf-ledger-title"><?php esc_html_e('Contact Ledger', 'royal-personal-finance'); ?></h2>
            <button type="button" class="rpf-modal-close-btn rpf-modal-close">&times;</button>
        </div>
        <div class="rpf-modal-body" id="rpf-ledger-body">
            <p><?php esc_html_e('Loading ledger...', 'royal-personal-finance'); ?></p>
        </div>
        <div class="rpf-modal-footer">
            <a href="#" id="rpf-ledger-pdf-link" target="_blank" class="button button-secondary"><?php esc_html_e('Download PDF Statement', 'royal-personal-finance'); ?></a>
            <button type="button" class="button rpf-modal-close"><?php esc_html_e('Close', 'royal-personal-finance'); ?></button>
        </div>
    </div>
</div>
