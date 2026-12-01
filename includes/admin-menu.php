<?php
defined('ABSPATH') || exit;

/**
 * Get the configured menu / software name from settings.
 *
 * @return string
 */
function rpf_get_soft_name() {
    $options = rpf_get_general_settings();
    return !empty($options['soft_name']) ? $options['soft_name'] : __('Personal Finance', 'royal-personal-finance');
}

/**
 * Register plugin admin menu and modular submenus.
 *
 * @return void
 */
function rpf_admin_menu() {
    $soft_name = rpf_get_soft_name();
    $mode      = rpf_get_qard_mode();
    $labels    = rpf_get_labels_settings();

    add_menu_page(
        esc_html($soft_name),
        esc_html($soft_name),
        'manage_personal_finance',
        'personal-finance',
        'rpf_dashboard_page',
        'dashicons-chart-pie',
        21
    );

    add_submenu_page(
        'personal-finance',
        __('Dashboard', 'royal-personal-finance'),
        __('Dashboard', 'royal-personal-finance'),
        'view_personal_finance_dashboard',
        'personal-finance',
        'rpf_dashboard_page'
    );

    add_submenu_page(
        'personal-finance',
        __('Contacts', 'royal-personal-finance'),
        __('Contacts', 'royal-personal-finance'),
        'manage_qard_contacts',
        'rpf-contacts',
        'rpf_contacts_page'
    );

    if (rpf_is_module_enabled('accounts')) {
        add_submenu_page(
            'personal-finance',
            __('Accounts', 'royal-personal-finance'),
            __('Accounts', 'royal-personal-finance'),
            'manage_finance_accounts',
            'rpf-accounts',
            'rpf_accounts_page'
        );
    }

    if (rpf_is_module_enabled('transactions')) {
        add_submenu_page(
            'personal-finance',
            __('Transactions', 'royal-personal-finance'),
            __('Transactions', 'royal-personal-finance'),
            'manage_qard_transactions',
            'rpf-transactions',
            'rpf_transactions_page'
        );
    }

    if (rpf_is_module_enabled('qard')) {
        if ('both' === $mode || 'given' === $mode) {
            add_submenu_page(
                'personal-finance',
                esc_html($labels['qard_given']),
                esc_html($labels['qard_given']),
                'manage_qard_entries',
                'rpf-qard-given',
                'rpf_qard_given_page'
            );
        }

        if ('both' === $mode || 'taken' === $mode) {
            add_submenu_page(
                'personal-finance',
                esc_html($labels['qard_taken']),
                esc_html($labels['qard_taken']),
                'manage_qard_entries',
                'rpf-qard-taken',
                'rpf_qard_taken_page'
            );
        }
    }

    if (rpf_is_module_enabled('assets')) {
        add_submenu_page(
            'personal-finance',
            __('Assets', 'royal-personal-finance'),
            __('Assets', 'royal-personal-finance'),
            'manage_finance_assets',
            'rpf-assets',
            'rpf_assets_page'
        );
    }

    if (rpf_is_module_enabled('investments')) {
        add_submenu_page(
            'personal-finance',
            __('Investments', 'royal-personal-finance'),
            __('Investments', 'royal-personal-finance'),
            'manage_finance_investments',
            'rpf-investments',
            'rpf_investments_page'
        );
    }

    if (rpf_is_module_enabled('commitments')) {
        add_submenu_page(
            'personal-finance',
            __('Commitments', 'royal-personal-finance'),
            __('Commitments', 'royal-personal-finance'),
            'manage_finance_commitments',
            'rpf-commitments',
            'rpf_commitments_page'
        );
    }

    if (rpf_is_module_enabled('zakat')) {
        add_submenu_page(
            'personal-finance',
            __('Zakat', 'royal-personal-finance'),
            __('Zakat', 'royal-personal-finance'),
            'manage_finance_zakat',
            'rpf-zakat',
            'rpf_zakat_page'
        );
    }

    add_submenu_page(
        'personal-finance',
        __('Reports', 'royal-personal-finance'),
        __('Reports', 'royal-personal-finance'),
        'view_qard_reports',
        'rpf-reports',
        'rpf_reports_page'
    );

    add_submenu_page(
        'personal-finance',
        __('Settings', 'royal-personal-finance'),
        __('Settings', 'royal-personal-finance'),
        'manage_options',
        'rpf-settings',
        'rpf_settings_page'
    );
}
add_action('admin_menu', 'rpf_admin_menu');

/**
 * Page handler callbacks.
 */
function rpf_dashboard_page() {
    require_once RPF_PLUGIN_PATH . 'includes/views/dashboard-view.php';
}

function rpf_contacts_page() {
    require_once RPF_PLUGIN_PATH . 'includes/views/contacts-view.php';
}

function rpf_accounts_page() {
    require_once RPF_PLUGIN_PATH . 'includes/views/accounts-view.php';
}

function rpf_transactions_page() {
    require_once RPF_PLUGIN_PATH . 'includes/views/transactions-view.php';
}

function rpf_qard_given_page() {
    $GLOBALS['rpf_qard_type'] = 'given';
    require_once RPF_PLUGIN_PATH . 'includes/views/qards-view.php';
}

function rpf_qard_taken_page() {
    $GLOBALS['rpf_qard_type'] = 'taken';
    require_once RPF_PLUGIN_PATH . 'includes/views/qards-view.php';
}

function rpf_assets_page() {
    require_once RPF_PLUGIN_PATH . 'includes/views/assets-view.php';
}

function rpf_investments_page() {
    require_once RPF_PLUGIN_PATH . 'includes/views/investments-view.php';
}

function rpf_commitments_page() {
    require_once RPF_PLUGIN_PATH . 'includes/views/commitments-view.php';
}

function rpf_zakat_page() {
    require_once RPF_PLUGIN_PATH . 'includes/views/zakat-view.php';
}

function rpf_reports_page() {
    require_once RPF_PLUGIN_PATH . 'includes/views/reports-view.php';
}

/**
 * Inject custom menu highlight colors in WP Admin sidebar.
 *
 * @return void
 */
function rpf_admin_menu_styling_css() {
    $colors    = rpf_get_color_settings();
    $menu_bg   = $colors['menu_bg'] ?? '#0f172a';
    $menu_text = $colors['menu_text'] ?? '#ffffff';
    ?>
    <style type="text/css">
        li#toplevel_page_personal-finance > a {
            background-color: <?php echo esc_attr($menu_bg); ?> !important;
            color: <?php echo esc_attr($menu_text); ?> !important;
        }
        li#toplevel_page_personal-finance div.wp-menu-image:before {
            color: <?php echo esc_attr($menu_text); ?> !important;
        }
    </style>
    <?php
}
add_action('admin_head', 'rpf_admin_menu_styling_css');
