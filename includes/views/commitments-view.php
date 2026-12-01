<?php
defined('ABSPATH') || exit;

$contacts = rpf_get_active_contacts();
$wealth   = rpf_calculate_live_wealth();
?>
<div class="wrap rpf-wrap">
    <div class="rpf-page-header">
        <div class="rpf-page-header-content">
            <div class="rpf-page-header-left">
                <h1 class="rpf-page-title"><?php esc_html_e('Financial Commitments', 'royal-personal-finance'); ?></h1>
                <p class="rpf-page-subtitle"><?php esc_html_e('Track upcoming bills, installments, promises, salary, rent, and donation obligations', 'royal-personal-finance'); ?></p>
            </div>
            <div class="rpf-page-header-right">
                <button type="button" class="rpf-btn-add-new" id="rpf-add-commitment-btn">
                    <span class="dashicons dashicons-plus-alt2"></span>
                    <?php esc_html_e('Add Commitment', 'royal-personal-finance'); ?>
                </button>
            </div>
        </div>
    </div>

    <div class="rpf-stats-grid" style="margin-bottom: 20px;">
        <div class="rpf-stat-card overdue">
            <h3><?php esc_html_e('Pending Commitments Total', 'royal-personal-finance'); ?></h3>
            <p class="amount"><?php echo esc_html(rpf_format_amount($wealth['pending_commitments'])); ?></p>
        </div>
    </div>

    <div class="rpf-card">
        <div class="rpf-table-responsive">
            <table id="rpf-commitments-table" class="display" style="width:100%">
                <thead>
                    <tr>
                        <th><?php esc_html_e('ID', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Title', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Type', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Contact', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Amount', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Due Date', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Priority', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Status', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Actions', 'royal-personal-finance'); ?></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add / Edit Commitment Modal -->
<div id="rpf-commitment-modal" class="rpf-modal">
    <div class="rpf-modal-content">
        <div class="rpf-modal-header">
            <h2 id="rpf-commitment-modal-title"><?php esc_html_e('Add New Commitment', 'royal-personal-finance'); ?></h2>
            <button type="button" class="rpf-modal-close-btn rpf-modal-close">&times;</button>
        </div>
        <div class="rpf-modal-body">
            <form id="rpf-commitment-form" class="rpf-ajax-form">
                <input type="hidden" name="action" value="rpf_save_commitment">
                <input type="hidden" name="id" id="commitment-id" value="">

                <div class="rpf-form-field">
                    <label for="commitment-title"><?php esc_html_e('Title / Promise', 'royal-personal-finance'); ?> *</label>
                    <input type="text" id="commitment-title" name="title" required>
                </div>

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="commitment-type"><?php esc_html_e('Category / Type', 'royal-personal-finance'); ?></label>
                        <select id="commitment-type" name="commitment_type">
                            <option value="payable"><?php esc_html_e('Money to Pay', 'royal-personal-finance'); ?></option>
                            <option value="receivable"><?php esc_html_e('Money to Receive', 'royal-personal-finance'); ?></option>
                            <option value="bill"><?php esc_html_e('Rent / Utility Bill', 'royal-personal-finance'); ?></option>
                            <option value="installment"><?php esc_html_e('Installment', 'royal-personal-finance'); ?></option>
                            <option value="donation"><?php esc_html_e('Charity / Donation', 'royal-personal-finance'); ?></option>
                            <option value="zakat"><?php esc_html_e('Zakat Pledge', 'royal-personal-finance'); ?></option>
                            <option value="other"><?php esc_html_e('Other', 'royal-personal-finance'); ?></option>
                        </select>
                    </div>
                    <div class="rpf-form-field">
                        <label for="commitment-contact"><?php esc_html_e('Contact (Optional)', 'royal-personal-finance'); ?></label>
                        <select id="commitment-contact" name="contact_id">
                            <option value="0"><?php esc_html_e('-- None --', 'royal-personal-finance'); ?></option>
                            <?php foreach ($contacts as $c) : ?>
                                <option value="<?php echo esc_attr($c->id); ?>"><?php echo esc_html($c->name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="commitment-amount"><?php esc_html_e('Amount', 'royal-personal-finance'); ?> *</label>
                        <input type="number" step="0.01" min="0.01" id="commitment-amount" name="amount" required>
                    </div>
                    <div class="rpf-form-field">
                        <label for="commitment-due-date"><?php esc_html_e('Due Date', 'royal-personal-finance'); ?> *</label>
                        <input type="date" id="commitment-due-date" name="due_date" value="<?php echo esc_attr(gmdate('Y-m-d', strtotime('+7 days'))); ?>" required>
                    </div>
                </div>

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="commitment-priority"><?php esc_html_e('Priority', 'royal-personal-finance'); ?></label>
                        <select id="commitment-priority" name="priority">
                            <option value="low"><?php esc_html_e('Low', 'royal-personal-finance'); ?></option>
                            <option value="normal" selected><?php esc_html_e('Normal', 'royal-personal-finance'); ?></option>
                            <option value="high"><?php esc_html_e('High', 'royal-personal-finance'); ?></option>
                        </select>
                    </div>
                    <div class="rpf-form-field">
                        <label for="commitment-status"><?php esc_html_e('Status', 'royal-personal-finance'); ?></label>
                        <select id="commitment-status" name="status">
                            <option value="pending"><?php esc_html_e('Pending', 'royal-personal-finance'); ?></option>
                            <option value="fulfilled"><?php esc_html_e('Fulfilled', 'royal-personal-finance'); ?></option>
                            <option value="cancelled"><?php esc_html_e('Cancelled', 'royal-personal-finance'); ?></option>
                        </select>
                    </div>
                </div>

                <div class="rpf-form-field">
                    <label for="commitment-notes"><?php esc_html_e('Notes', 'royal-personal-finance'); ?></label>
                    <textarea id="commitment-notes" name="notes" rows="2"></textarea>
                </div>
            </form>
        </div>
        <div class="rpf-modal-footer">
            <button type="button" class="button rpf-modal-close"><?php esc_html_e('Cancel', 'royal-personal-finance'); ?></button>
            <button type="submit" form="rpf-commitment-form" class="button button-primary rpf-btn-primary"><?php esc_html_e('Save Commitment', 'royal-personal-finance'); ?></button>
        </div>
    </div>
</div>
