<?php
/*
Plugin Name: Royal Personal Finance
Plugin URI: https://github.com/Royal-Technologies/royal-personal-finance
Description: Free Personal & Islamic Finance Manager for WordPress — Qard Hasanah (interest-free loans), Accounts, Income & Expenses, Party Ledger, Assets, Investments, Commitments, Zakat Calculator, and PDF/CSV Reports.
Version: 26.12.01
Author: Royal Technologies
Author URI: https://www.royaltechbd.com
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Text Domain: royal-personal-finance
Domain Path: /languages
*/

defined('ABSPATH') || exit;

// Define Plugin Version dynamically from header
if (!defined('RPF_VERSION')) {
    if (!function_exists('get_file_data')) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }
    $rpf_plugin_data = get_file_data(__FILE__, ['version' => 'Version']);
    define('RPF_VERSION', !empty($rpf_plugin_data['version']) ? $rpf_plugin_data['version'] : '26.12.01');
}

define('RPF_DB_VERSION', '2.0');
define('RPF_FILE', __FILE__);
define('RPF_SLUG', 'royal-personal-finance');
define('RPF_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('RPF_PLUGIN_URL', plugin_dir_url(__FILE__));
define('RPF_ASSETS_URL', trailingslashit(RPF_PLUGIN_URL . 'assets'));

// 1. Composer Autoloader (Dompdf for PDF generation)
if (file_exists(RPF_PLUGIN_PATH . 'vendor/autoload.php')) {
    require_once RPF_PLUGIN_PATH . 'vendor/autoload.php';
}

// 2. Load Plugin Text Domain
add_action('plugins_loaded', 'rpf_load_text_domain');
function rpf_load_text_domain() {
    load_plugin_textdomain('royal-personal-finance', false, dirname(plugin_basename(__FILE__)) . '/languages/');
}

// 3. Include Core Files
$rpf_includes = [
    'updater.php',
    'helpers.php',
    'capability.php',
    'install.php',
    'admin-menu.php',
    'enqueue.php',
    'settings.php',
    'dashboard.php',
    'pdf.php',
    'crud-dashboard.php',
    'crud-contacts.php',
    'crud-accounts.php',
    'crud-transactions.php',
    'crud-qards.php',
    'crud-assets.php',
    'crud-investments.php',
    'crud-commitments.php',
    'crud-zakat.php',
    'crud-reports.php',
];

foreach ($rpf_includes as $rpf_file) {
    $rpf_path = RPF_PLUGIN_PATH . 'includes/' . $rpf_file;
    if (file_exists($rpf_path)) {
        require_once $rpf_path;
    }
}

// 4. Initialize GitHub Auto-Updater
add_action('init', 'rpf_init_updater');
function rpf_init_updater() {
    if (class_exists('Royal_Personal_Finance_Updater')) {
        $update_url = 'https://raw.githubusercontent.com/Royal-Technologies/royal-personal-finance/main/royal-personal-finance.json';
        new Royal_Personal_Finance_Updater(RPF_FILE, $update_url);
    }
}

// 5. Activation Hook
function rpf_activate_plugin() {
    if (function_exists('rpf_install_tables')) {
        rpf_install_tables();
    }
    if (function_exists('rpf_add_all_caps_to_admin')) {
        rpf_add_all_caps_to_admin();
    }
    if (function_exists('rpf_ensure_default_settings')) {
        rpf_ensure_default_settings();
    }
    update_option('rpf_db_version', RPF_DB_VERSION);
}
register_activation_hook(__FILE__, 'rpf_activate_plugin');

// 6. Auto-migrate DB when version changes
function rpf_check_db_version() {
    if (get_option('rpf_db_version') !== RPF_DB_VERSION) {
        rpf_activate_plugin();
    }
}
add_action('admin_init', 'rpf_check_db_version');

// 7. Deactivation Hook
function rpf_deactivate_plugin() {
    delete_site_transient('royal_personal_finance_update_info_cache');
}
register_deactivation_hook(__FILE__, 'rpf_deactivate_plugin');
