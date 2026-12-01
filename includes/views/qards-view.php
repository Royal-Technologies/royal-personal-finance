<?php
defined('ABSPATH') || exit;

$type     = $GLOBALS['rpf_qard_type'] ?? 'given';
$labels   = rpf_get_labels_settings();
$general  = rpf_get_general_settings();
$due_days = max(1, absint($general['due_days'] ?? 30));
$def_due  = gmdate('Y-m-d', strtotime("+{$due_days} days"));
$title    = ('given' === $type) ? $labels['qard_given'] : $labels['qard_taken'];
$subtitle = ('given' === $type)
    ? __('Interest-free loans lent to others — track installments, due dates & balances', 'royal-personal-finance')
    : __('Interest-free loans borrowed from others — track repayments & remaining due', 'royal-personal-finance');

$qards    = RPF_Qards::get_qards(['type' => $type]);
$contacts = rpf_get_active_contacts();
$accounts = rpf_get_active_accounts();
$accounts_enabled = rpf_is_module_enabled('accounts');
?>
<div class="wrap rpf-wrap">
    <div class="rpf-page-header">
        <div class="rpf-page-header-content">
            <div class="rpf-page-header-left">
                <h1 class="rpf-page-title"><?php echo esc_html($title); ?></h1>
                <p class="rpf-page-subtitle"><?php echo esc_html($subtitle); ?></p>
            </div>
            <div class="rpf-page-header-right">
                <button type="button" class="rpf-btn-add-new" id="rpf-add-qard-btn">
                    <span class="dashicons dashicons-plus-alt2"></span>
                    <?php esc_html_e('Add New Entry', 'royal-personal-finance'); ?>
                </button>
            </div>
        </div>
    </div>

    <div class="rpf-card">
        <div class="rpf-table-responsive">
            <table id="rpf-qards-table" class="display responsive nowrap" style="width:100%">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Contact', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Purpose', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Amount', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Date', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Due Date', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Remaining', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Status', 'royal-personal-finance'); ?></th>
                        <th style="width: 140px;"><?php esc_html_e('Actions', 'royal-personal-finance'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($qards as $q) :
                        $status_classes = [
                            'active'   => 'rpf-badge-blue',
                            'paid'     => 'rpf-badge-green',
                            'overdue'  => 'rpf-badge-red',
                            'forgiven' => 'rpf-badge-purple',
                        ];
                        $badge_cls = $status_classes[$q->status] ?? 'rpf-badge-gray';

                        $action_items = [];
                        if ((float) $q->remaining_balance > 0 && !in_array($q->status, ['paid', 'forgiven'], true)) {
                            $action_items[] = [
                                'label'   => __('Record Payment', 'royal-personal-finance'),
                                'class'   => 'rpf-pay-qard',
                                'data_id' => $q->id,
                                'attrs'   => ['data-name' => $q->contact_name, 'data-balance' => $q->remaining_balance],
                            ];
                            if ('given' === $type) {
                                $action_items[] = [
                                    'label'   => __('Forgive / Waive', 'royal-personal-finance'),
                                    'class'   => 'rpf-forgive-qard',
                                    'data_id' => $q->id,
                                ];
                            }
                        }
                        $action_items[] = ['label' => __('Payment History', 'royal-personal-finance'), 'class' => 'rpf-qard-history', 'data_id' => $q->id, 'attrs' => ['data-name' => $q->contact_name]];
                        $action_items[] = ['label' => __('PDF Receipt', 'royal-personal-finance'), 'class' => 'rpf-qard-pdf', 'data_id' => $q->id];
                        $action_items[] = ['label' => __('Edit', 'royal-personal-finance'), 'class' => 'rpf-edit-qard', 'data_id' => $q->id];
                        $action_items[] = ['label' => __('Delete', 'royal-personal-finance'), 'class' => 'rpf-delete-qard', 'data_id' => $q->id];
                    ?>
                    <tr>
                        <td><strong><?php echo esc_html($q->contact_name ?: '-'); ?></strong></td>
                        <td><?php echo esc_html($q->purpose ?: ($q->notes ? wp_trim_words($q->notes, 8) : '-')); ?></td>
                        <td><?php echo esc_html(rpf_format_amount($q->amount)); ?></td>
                        <td><?php echo esc_html($q->date); ?></td>
                        <td><?php echo esc_html($q->due_date ?: '-'); ?></td>
                        <td style="font-weight:700;"><?php echo esc_html(rpf_format_amount($q->remaining_balance)); ?></td>
                        <td>
                            <span class="rpf-badge <?php echo esc_attr($badge_cls); ?>">
                                <?php echo esc_html(ucfirst($q->status)); ?>
                            </span>
                        </td>
                        <td><?php echo rpf_render_row_actions($action_items); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add / Edit Qard Modal -->
<div id="rpf-qard-modal" class="rpf-modal">
    <div class="rpf-modal-content">
        <div class="rpf-modal-header">
            <h2 id="rpf-qard-modal-title"><?php echo esc_html(__('Add New', 'royal-personal-finance') . ' ' . $title); ?></h2>
            <button type="button" class="rpf-modal-close-btn rpf-modal-close">&times;</button>
        </div>
        <div class="rpf-modal-body">
            <form id="rpf-qard-form" class="rpf-ajax-form">
                <input type="hidden" name="action" value="rpf_save_qard">
                <input type="hidden" name="id" id="qard-id" value="">
                <input type="hidden" name="type" value="<?php echo esc_attr($type); ?>">

                <div class="rpf-form-field">
                    <label for="qard-contact-id"><?php esc_html_e('Contact', 'royal-personal-finance'); ?> *</label>
                    <select id="qard-contact-id" name="contact_id" required>
                        <option value=""><?php esc_html_e('-- Select Contact --', 'royal-personal-finance'); ?></option>
                        <?php foreach ($contacts as $c) : ?>
                            <option value="<?php echo esc_attr($c->id); ?>"><?php echo esc_html($c->name); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="qard-amount"><?php esc_html_e('Amount', 'royal-personal-finance'); ?> *</label>
                        <input type="number" step="0.01" min="0.01" id="qard-amount" name="amount" required>
                    </div>
                    <?php if ($accounts_enabled) : ?>
                    <div class="rpf-form-field">
                        <label for="qard-account-id"><?php esc_html_e('Account (Optional Auto-Sync)', 'royal-personal-finance'); ?></label>
                        <select id="qard-account-id" name="account_id">
                            <option value="0"><?php esc_html_e('-- Do Not Affect Account --', 'royal-personal-finance'); ?></option>
                            <?php foreach ($accounts as $acc) : ?>
                                <option value="<?php echo esc_attr($acc->id); ?>"><?php echo esc_html($acc->account_name . ' (' . rpf_format_amount($acc->current_balance) . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="qard-date"><?php esc_html_e('Date', 'royal-personal-finance'); ?> *</label>
                        <input type="date" id="qard-date" name="date" value="<?php echo esc_attr(current_time('Y-m-d')); ?>" required>
                    </div>
                    <div class="rpf-form-field">
                        <label for="qard-due-date"><?php esc_html_e('Due Date', 'royal-personal-finance'); ?></label>
                        <input type="date" id="qard-due-date" name="due_date" value="<?php echo esc_attr($def_due); ?>">
                    </div>
                </div>

                <div class="rpf-form-field">
                    <label for="qard-purpose"><?php esc_html_e('Purpose / Title', 'royal-personal-finance'); ?></label>
                    <input type="text" id="qard-purpose" name="purpose" placeholder="<?php esc_attr_e('e.g. Medical support, Emergency loan', 'royal-personal-finance'); ?>">
                </div>

                <div class="rpf-form-field">
                    <label for="qard-notes"><?php esc_html_e('Notes', 'royal-personal-finance'); ?></label>
                    <textarea id="qard-notes" name="notes" rows="3"></textarea>
                </div>
            </form>
        </div>
        <div class="rpf-modal-footer">
            <button type="button" class="button rpf-modal-close"><?php esc_html_e('Cancel', 'royal-personal-finance'); ?></button>
            <button type="submit" form="rpf-qard-form" class="button button-primary rpf-btn-primary"><?php esc_html_e('Save Entry', 'royal-personal-finance'); ?></button>
        </div>
    </div>
</div>

<!-- Record Payment Modal -->
<div id="rpf-payment-modal" class="rpf-modal">
    <div class="rpf-modal-content">
        <div class="rpf-modal-header">
            <h2><?php esc_html_e('Record Payment / Installment', 'royal-personal-finance'); ?></h2>
            <button type="button" class="rpf-modal-close-btn rpf-modal-close">&times;</button>
        </div>
        <div class="rpf-modal-body">
            <p id="payment-info" style="color:#475569; font-weight:600; margin-bottom:16px;"></p>
            <form id="rpf-payment-form" class="rpf-ajax-form">
                <input type="hidden" name="action" value="rpf_add_transaction">
                <input type="hidden" name="qard_id" id="payment-qard-id">

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="payment-amount"><?php esc_html_e('Payment Amount', 'royal-personal-finance'); ?> *</label>
                        <input type="number" step="0.01" min="0.01" id="payment-amount" name="amount" required>
                    </div>
                    <div class="rpf-form-field">
                        <label for="payment-date"><?php esc_html_e('Date', 'royal-personal-finance'); ?> *</label>
                        <input type="date" id="payment-date" name="date" value="<?php echo esc_attr(current_time('Y-m-d')); ?>" required>
                    </div>
                </div>

                <?php if ($accounts_enabled) : ?>
                <div class="rpf-form-field">
                    <label for="payment-account"><?php esc_html_e('Account (Optional Auto-Sync)', 'royal-personal-finance'); ?></label>
                    <select id="payment-account" name="account_id">
                        <option value="0"><?php esc_html_e('-- Do Not Affect Account --', 'royal-personal-finance'); ?></option>
                        <?php foreach ($accounts as $acc) : ?>
                            <option value="<?php echo esc_attr($acc->id); ?>"><?php echo esc_html($acc->account_name . ' (' . rpf_format_amount($acc->current_balance) . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div class="rpf-form-field">
                    <label for="payment-desc"><?php esc_html_e('Description / Note', 'royal-personal-finance'); ?></label>
                    <textarea id="payment-desc" name="description" rows="2" placeholder="<?php esc_attr_e('e.g. Partial installment #1', 'royal-personal-finance'); ?>"></textarea>
                </div>
            </form>
        </div>
        <div class="rpf-modal-footer">
            <button type="button" class="button rpf-modal-close"><?php esc_html_e('Cancel', 'royal-personal-finance'); ?></button>
            <button type="submit" form="rpf-payment-form" class="button button-primary rpf-btn-primary"><?php esc_html_e('Save Payment', 'royal-personal-finance'); ?></button>
        </div>
    </div>
</div>

<!-- Payment History Modal -->
<div id="rpf-qard-history-modal" class="rpf-modal">
    <div class="rpf-modal-content rpf-modal-lg">
        <div class="rpf-modal-header">
            <h2 id="rpf-qard-history-title"><?php esc_html_e('Payment History', 'royal-personal-finance'); ?></h2>
            <button type="button" class="rpf-modal-close-btn rpf-modal-close">&times;</button>
        </div>
        <div class="rpf-modal-body" id="rpf-qard-history-body"></div>
        <div class="rpf-modal-footer">
            <button type="button" class="button rpf-modal-close"><?php esc_html_e('Close', 'royal-personal-finance'); ?></button>
        </div>
    </div>
</div>
