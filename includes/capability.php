<?php
defined('ABSPATH') || exit;

/**
 * Capability management for Royal Personal Finance.
 */

/**
 * Return all capabilities registered by the plugin.
 *
 * @return array
 */
function rpf_get_all_capabilities() {
    return [
        'manage_personal_finance',
        'view_personal_finance_dashboard',
        'manage_qard_contacts',
        'manage_finance_accounts',
        'manage_qard_entries',
        'manage_qard_transactions',
        'manage_finance_assets',
        'manage_finance_investments',
        'manage_finance_commitments',
        'manage_finance_zakat',
        'view_qard_reports',
        'manage_qard_settings',
    ];
}

/**
 * Grant all plugin capabilities to the Administrator role.
 *
 * @return void
 */
function rpf_add_all_caps_to_admin() {
    $admin = get_role('administrator');
    if (!$admin) {
        return;
    }

    foreach (rpf_get_all_capabilities() as $cap) {
        $admin->add_cap($cap);
    }
}
