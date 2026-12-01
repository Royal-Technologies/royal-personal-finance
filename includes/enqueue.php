<?php
defined('ABSPATH') || exit;

/**
 * Enqueue styles and scripts strictly on Royal Personal Finance admin pages.
 *
 * @param string $hook_suffix Current WordPress admin screen hook suffix.
 * @return void
 */
function rpf_enqueue_admin_assets($hook_suffix) {
    $hook_suffix = (string) $hook_suffix;
    if (false === strpos($hook_suffix, 'personal-finance') && false === strpos($hook_suffix, 'rpf-')) {
        return;
    }

    // Core Vendor CSS
    wp_enqueue_style('rpf-datatables-css', RPF_ASSETS_URL . 'lib/datatables/datatables.css', [], RPF_VERSION);
    wp_enqueue_style('rpf-sweetalert-css', RPF_ASSETS_URL . 'lib/sweetalert2/sweetalert2.min.css', [], RPF_VERSION);
    wp_enqueue_style('rpf-select2-css', RPF_ASSETS_URL . 'lib/select2/select2.min.css', [], RPF_VERSION);
    wp_enqueue_style('rpf-daterangepicker-css', RPF_ASSETS_URL . 'lib/daterangepicker/daterangepicker.css', [], RPF_VERSION);
    wp_enqueue_style('rpf-admin-style', RPF_ASSETS_URL . 'css/admin-style.css', [], RPF_VERSION);

    // Dynamic Theme Colors from Settings
    $colors    = rpf_get_color_settings();
    $primary   = sanitize_hex_color($colors['primary'] ?? '#2563eb') ?: '#2563eb';
    $secondary = sanitize_hex_color($colors['secondary'] ?? '#1e40af') ?: '#1e40af';
    $accent    = sanitize_hex_color($colors['accent'] ?? '#10b981') ?: '#10b981';
    $dt_bg     = sanitize_hex_color($colors['datatable_header_bg'] ?? '#0f172a') ?: '#0f172a';
    $dt_text   = sanitize_hex_color($colors['datatable_header_text'] ?? '#ffffff') ?: '#ffffff';

    $dynamic_css = "
        :root {
            --rpf-primary: {$primary};
            --rpf-secondary: {$secondary};
            --rpf-accent: {$accent};
            --rpf-dt-bg: {$dt_bg};
            --rpf-dt-text: {$dt_text};
        }
        .rpf-page-header {
            background: linear-gradient(135deg, {$primary} 0%, {$secondary} 100%);
        }
        .rpf-btn-add-new,
        .rpf-tab-link.active,
        .rpf-tab-link:hover {
            color: {$primary};
        }
        .rpf-tab-link.active {
            border-bottom-color: {$primary};
        }
        .rpf-btn-primary,
        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: {$primary} !important;
            border-color: {$primary} !important;
        }
        table.dataTable thead th,
        table.dataTable thead td {
            background-color: {$dt_bg} !important;
            color: {$dt_text} !important;
        }
    ";
    wp_add_inline_style('rpf-admin-style', $dynamic_css);

    // Core Vendor JS
    wp_enqueue_script('rpf-datatables-js', RPF_ASSETS_URL . 'lib/datatables/datatables.js', ['jquery'], RPF_VERSION, true);
    wp_enqueue_script('rpf-sweetalert-js', RPF_ASSETS_URL . 'lib/sweetalert2/sweetalert2.all.min.js', [], RPF_VERSION, true);
    wp_enqueue_script('rpf-select2-js', RPF_ASSETS_URL . 'lib/select2/select2.min.js', ['jquery'], RPF_VERSION, true);
    wp_enqueue_script('rpf-moment-js', RPF_ASSETS_URL . 'lib/moment/moment.min.js', [], RPF_VERSION, true);
    wp_enqueue_script('rpf-daterangepicker-js', RPF_ASSETS_URL . 'lib/daterangepicker/daterangepicker.min.js', ['jquery', 'rpf-moment-js'], RPF_VERSION, true);
    wp_enqueue_script('rpf-chart-js', RPF_ASSETS_URL . 'lib/chart/chart.js', [], RPF_VERSION, true);

    // Unified Plugin Scripts
    wp_enqueue_script(
        'rpf-admin-js',
        RPF_ASSETS_URL . 'js/admin-qards.js',
        ['jquery', 'rpf-datatables-js', 'rpf-sweetalert-js', 'rpf-select2-js', 'rpf-daterangepicker-js', 'rpf-chart-js'],
        RPF_VERSION,
        true
    );

    if (false !== strpos($hook_suffix, 'toplevel_page_personal-finance')) {
        wp_enqueue_script(
            'rpf-dashboard-js',
            RPF_ASSETS_URL . 'js/admin-dashboard.js',
            ['jquery', 'rpf-chart-js', 'rpf-daterangepicker-js'],
            RPF_VERSION,
            true
        );
    }

    if (false !== strpos($hook_suffix, 'rpf-settings')) {
        wp_enqueue_script(
            'rpf-settings-js',
            RPF_ASSETS_URL . 'js/admin-settings.js',
            ['jquery', 'rpf-sweetalert-js'],
            RPF_VERSION,
            true
        );
    }

    $general = rpf_get_general_settings();
    $labels  = rpf_get_labels_settings();

    $localized = [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('rpf_nonce'),
        'currency' => $general['currency'] ?? '৳',
        'colors'   => [
            'primary'   => $primary,
            'secondary' => $secondary,
            'accent'    => $accent,
            'danger'    => '#ef4444',
        ],
        'labels'   => $labels,
        'strings'  => [
            'confirm_delete' => __('Are you sure you want to delete this record?', 'royal-personal-finance'),
            'confirm_forgive'=> __('Mark this Qard as forgiven (Sadaqah/waived)?', 'royal-personal-finance'),
            'confirm_import' => __('Import records from Royal My Finance into Royal Personal Finance?', 'royal-personal-finance'),
            'yes_delete'     => __('Yes, delete it', 'royal-personal-finance'),
            'yes_confirm'    => __('Yes, proceed', 'royal-personal-finance'),
            'cancel'         => __('Cancel', 'royal-personal-finance'),
            'success'        => __('Success', 'royal-personal-finance'),
            'error'          => __('Error', 'royal-personal-finance'),
            'processing'     => __('Processing...', 'royal-personal-finance'),
            'saving'         => __('Saving...', 'royal-personal-finance'),
            'loading'        => __('Loading...', 'royal-personal-finance'),
            'no_data'        => __('No records found.', 'royal-personal-finance'),
            'actions'        => __('Actions', 'royal-personal-finance'),
            'edit'           => __('Edit', 'royal-personal-finance'),
            'delete'         => __('Delete', 'royal-personal-finance'),
            'pay'            => __('Record Payment', 'royal-personal-finance'),
            'ledger'         => __('Ledger', 'royal-personal-finance'),
            'forgive'        => __('Forgive', 'royal-personal-finance'),
            'fulfill'        => __('Mark Fulfilled', 'royal-personal-finance'),
            'pdf_receipt'    => __('PDF Receipt', 'royal-personal-finance'),
        ],
    ];

    wp_localize_script('rpf-admin-js', 'RPF_VARS', $localized);
}
add_action('admin_enqueue_scripts', 'rpf_enqueue_admin_assets');
