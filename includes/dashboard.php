<?php
defined('ABSPATH') || exit;

/**
 * WordPress Admin Dashboard Widget for Royal Personal Finance.
 */
add_action('wp_dashboard_setup', 'rpf_register_wp_dashboard_widget');
function rpf_register_wp_dashboard_widget() {
    if (!current_user_can('view_personal_finance_dashboard')) {
        return;
    }

    wp_add_dashboard_widget(
        'rpf_finance_summary_widget',
        esc_html(rpf_get_soft_name() . ' — ' . __('Overview & Upcoming Due', 'royal-personal-finance')),
        'rpf_render_wp_dashboard_widget'
    );
}

/**
 * Render the WP Dashboard summary & due obligations widget.
 *
 * @return void
 */
function rpf_render_wp_dashboard_widget() {
    global $wpdb;
    rpf_sync_overdue_qards();

    $wealth  = rpf_calculate_live_wealth();
    $q_table = $wpdb->prefix . 'royalpersonalfinance_qards';
    $c_table = $wpdb->prefix . 'royalpersonalfinance_contacts';

    $upcoming_qards = $wpdb->get_results(
        "SELECT q.id, q.type, q.due_date, q.remaining_balance, q.status, c.name AS contact_name
         FROM {$q_table} q
         LEFT JOIN {$c_table} c ON q.contact_id = c.id
         WHERE q.status IN ('active', 'overdue')
           AND q.remaining_balance > 0
           AND q.due_date IS NOT NULL
           AND q.due_date <= DATE_ADD(CURDATE(), INTERVAL 14 DAY)
         ORDER BY q.due_date ASC
         LIMIT 5"
    );
    ?>
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:14px;">
        <div style="background:#f0fdf4; border-left:4px solid #10b981; padding:10px; border-radius:6px;">
            <small style="color:#475569; font-weight:600;"><?php esc_html_e('Liquid Balance', 'royal-personal-finance'); ?></small>
            <div style="font-size:16px; font-weight:800; color:#065f46;"><?php echo esc_html(rpf_format_amount($wealth['liquid_balance'])); ?></div>
        </div>
        <div style="background:#eff6ff; border-left:4px solid #2563eb; padding:10px; border-radius:6px;">
            <small style="color:#475569; font-weight:600;"><?php esc_html_e('Net Worth', 'royal-personal-finance'); ?></small>
            <div style="font-size:16px; font-weight:800; color:#1e40af;"><?php echo esc_html(rpf_format_amount($wealth['net_worth'])); ?></div>
        </div>
        <div style="background:#f8fafc; border-left:4px solid #16a34a; padding:10px; border-radius:6px;">
            <small style="color:#475569; font-weight:600;"><?php esc_html_e('Qard Receivable', 'royal-personal-finance'); ?></small>
            <div style="font-size:15px; font-weight:700; color:#15803d;"><?php echo esc_html(rpf_format_amount($wealth['receivable'])); ?></div>
        </div>
        <div style="background:#fef2f2; border-left:4px solid #dc2626; padding:10px; border-radius:6px;">
            <small style="color:#475569; font-weight:600;"><?php esc_html_e('Qard Payable', 'royal-personal-finance'); ?></small>
            <div style="font-size:15px; font-weight:700; color:#b91c1c;"><?php echo esc_html(rpf_format_amount($wealth['payable'])); ?></div>
        </div>
    </div>

    <h4 style="margin:0 0 8px;"><?php esc_html_e('Upcoming & Overdue Qards', 'royal-personal-finance'); ?></h4>
    <?php if ($upcoming_qards) : ?>
        <ul style="margin:0 0 12px; padding:0; list-style:none;">
            <?php foreach ($upcoming_qards as $uq) : ?>
                <li style="display:flex; justify-content:space-between; padding:6px 0; border-bottom:1px solid #f1f5f9;">
                    <span>
                        <strong><?php echo esc_html($uq->contact_name ?: '-'); ?></strong>
                        <small style="color:#64748b;">(<?php echo esc_html(ucfirst($uq->type)); ?> • <?php echo esc_html($uq->due_date); ?>)</small>
                    </span>
                    <strong style="color:<?php echo 'given' === $uq->type ? '#16a34a' : '#dc2626'; ?>;">
                        <?php echo esc_html(rpf_format_amount($uq->remaining_balance)); ?>
                    </strong>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else : ?>
        <p style="color:#64748b; margin-top:4px;"><?php esc_html_e('No upcoming Qard due dates within 14 days.', 'royal-personal-finance'); ?></p>
    <?php endif; ?>

    <p style="margin:8px 0 0; text-align:right;">
        <a href="<?php echo esc_url(admin_url('admin.php?page=personal-finance')); ?>" class="button button-primary button-small">
            <?php esc_html_e('Open Finance Dashboard', 'royal-personal-finance'); ?>
        </a>
    </p>
    <?php
}
