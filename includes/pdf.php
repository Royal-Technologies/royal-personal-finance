<?php
defined('ABSPATH') || exit;

use Dompdf\Dompdf;

/**
 * PDF statement and Qard receipt generator using Dompdf (with HTML print fallback).
 */
add_action('wp_ajax_rpf_download_pdf', 'rpf_handle_download_pdf');
function rpf_handle_download_pdf() {
    if (!current_user_can('view_qard_reports')) {
        wp_die(esc_html__('Permission denied.', 'royal-personal-finance'));
    }

    check_ajax_referer('rpf_nonce', 'nonce');

    $doc_type   = sanitize_text_field(wp_unslash($_GET['doc_type'] ?? 'report'));
    $id         = absint($_GET['id'] ?? 0);
    $report_key = sanitize_text_field(wp_unslash($_GET['report_type'] ?? 'net_worth'));
    $start_date = sanitize_text_field(wp_unslash($_GET['start_date'] ?? ''));
    $end_date   = sanitize_text_field(wp_unslash($_GET['end_date'] ?? ''));

    $title    = rpf_get_soft_name();
    $filename = 'royal-personal-finance-statement.pdf';
    $body     = '';

    if ('qard' === $doc_type && $id > 0) {
        global $wpdb;
        $qard = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT q.*, c.name AS contact_name, c.phone AS contact_phone, c.address AS contact_address
                 FROM {$wpdb->prefix}royalpersonalfinance_qards q
                 LEFT JOIN {$wpdb->prefix}royalpersonalfinance_contacts c ON q.contact_id = c.id
                 WHERE q.id = %d",
                $id
            )
        );
        if (!$qard) {
            wp_die(esc_html__('Qard record not found.', 'royal-personal-finance'));
        }

        $txns = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}royalpersonalfinance_transactions WHERE qard_id = %d ORDER BY date ASC, id ASC",
                $id
            )
        );

        $filename = 'qard-receipt-' . $id . '.pdf';
        ob_start();
        ?>
        <h2><?php echo esc_html__('Qard Hasanah Statement & Receipt', 'royal-personal-finance') . ' #' . (int) $qard->id; ?></h2>
        <table class="meta-table">
            <tr><td><strong><?php esc_html_e('Contact:', 'royal-personal-finance'); ?></strong></td><td><?php echo esc_html($qard->contact_name ?: '-'); ?></td><td><strong><?php esc_html_e('Type:', 'royal-personal-finance'); ?></strong></td><td><?php echo esc_html(ucfirst($qard->type)); ?></td></tr>
            <tr><td><strong><?php esc_html_e('Phone:', 'royal-personal-finance'); ?></strong></td><td><?php echo esc_html($qard->contact_phone ?: '-'); ?></td><td><strong><?php esc_html_e('Status:', 'royal-personal-finance'); ?></strong></td><td><?php echo esc_html(ucfirst($qard->status)); ?></td></tr>
            <tr><td><strong><?php esc_html_e('Date:', 'royal-personal-finance'); ?></strong></td><td><?php echo esc_html($qard->date); ?></td><td><strong><?php esc_html_e('Due Date:', 'royal-personal-finance'); ?></strong></td><td><?php echo esc_html($qard->due_date ?: '-'); ?></td></tr>
            <tr><td><strong><?php esc_html_e('Principal Amount:', 'royal-personal-finance'); ?></strong></td><td><?php echo esc_html(rpf_format_amount($qard->amount)); ?></td><td><strong><?php esc_html_e('Remaining Balance:', 'royal-personal-finance'); ?></strong></td><td><strong><?php echo esc_html(rpf_format_amount($qard->remaining_balance)); ?></strong></td></tr>
        </table>
        <?php if ($qard->purpose || $qard->notes) : ?>
            <p><strong><?php esc_html_e('Purpose / Notes:', 'royal-personal-finance'); ?></strong> <?php echo esc_html(trim($qard->purpose . ' ' . $qard->notes)); ?></p>
        <?php endif; ?>
        <h3><?php esc_html_e('Payment & Adjustment History', 'royal-personal-finance'); ?></h3>
        <table>
            <thead>
                <tr><th><?php esc_html_e('Date', 'royal-personal-finance'); ?></th><th><?php esc_html_e('Voucher', 'royal-personal-finance'); ?></th><th><?php esc_html_e('Description', 'royal-personal-finance'); ?></th><th class="num"><?php esc_html_e('Amount', 'royal-personal-finance'); ?></th></tr>
            </thead>
            <tbody>
                <?php if ($txns) : foreach ($txns as $t) : ?>
                    <tr>
                        <td><?php echo esc_html($t->date); ?></td>
                        <td><?php echo esc_html($t->voucher_no ?: ('TXN-' . $t->id)); ?></td>
                        <td><?php echo esc_html($t->description ?: '-'); ?></td>
                        <td class="num"><?php echo esc_html(rpf_format_amount($t->amount)); ?></td>
                    </tr>
                <?php endforeach; else : ?>
                    <tr><td colspan="4"><?php esc_html_e('No installment payments recorded yet.', 'royal-personal-finance'); ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        <?php
        $body = ob_get_clean();
    } elseif ('contact_ledger' === $doc_type && $id > 0) {
        $ledger = RPF_Contacts::build_contact_ledger($id);
        if (is_wp_error($ledger)) {
            wp_die(esc_html($ledger->get_error_message()));
        }
        $filename = 'contact-ledger-' . $id . '.pdf';
        $body     = RPF_Reports::render_contact_ledger_html($ledger);
    } else {
        $filename = 'report-' . sanitize_file_name($report_key) . '.pdf';
        $body     = RPF_Reports::build_report_html($report_key, $start_date, $end_date, $id);
    }

    $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #0f172a; margin: 24px; }
        .doc-head { border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 18px; display: flex; justify-content: space-between; }
        h1 { margin: 0; font-size: 18px; color: #0f172a; }
        h2 { margin: 0 0 12px; font-size: 15px; color: #1e3a8a; }
        h3 { margin: 18px 0 8px; font-size: 13px; color: #334155; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 9px; text-align: left; }
        th { background: #f1f5f9; font-weight: 700; }
        td.num, th.num { text-align: right; }
        .meta-table td { border: none; padding: 4px 8px; }
        .doc-foot { margin-top: 24px; font-size: 10px; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 8px; }
    </style></head><body>'
    . '<div class="doc-head"><h1>' . esc_html($title) . '</h1><small>' . esc_html__('Generated:', 'royal-personal-finance') . ' ' . esc_html(current_time('Y-m-d H:i')) . '</small></div>'
    . $body
    . '<div class="doc-foot">' . esc_html(rpf_get_soft_name()) . ' — Royal Personal Finance</div>'
    . '</body></html>';

    if (class_exists('Dompdf\\Dompdf')) {
        $dompdf = new Dompdf(['isRemoteEnabled' => false]);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream($filename, ['Attachment' => true]);
        exit;
    }

    // Graceful print-ready HTML fallback if vendor/dompdf is unavailable
    header('Content-Type: text/html; charset=utf-8');
    echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    echo '<script>window.print();</script>';
    exit;
}
