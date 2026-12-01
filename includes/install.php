<?php
defined('ABSPATH') || exit;

/**
 * Install and upgrade database tables for Royal Personal Finance.
 */
function rpf_install_tables() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $p = $wpdb->prefix . 'royalpersonalfinance_';

    $sqls = [
        // 1. Contacts
        "CREATE TABLE {$p}contacts (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            type VARCHAR(20) NOT NULL DEFAULT 'person',
            role VARCHAR(50) NOT NULL DEFAULT 'other',
            name VARCHAR(191) NOT NULL,
            phone VARCHAR(30) DEFAULT NULL,
            email VARCHAR(191) DEFAULT NULL,
            address TEXT DEFAULT NULL,
            national_id VARCHAR(60) DEFAULT NULL,
            tin VARCHAR(60) DEFAULT NULL,
            notes TEXT DEFAULT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY status (status),
            KEY role (role)
        ) $charset_collate;",

        // 2. Accounts (Cash, Bank, Mobile Banking, Wallet, Credit Card)
        "CREATE TABLE {$p}accounts (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            account_type VARCHAR(50) NOT NULL DEFAULT 'cash',
            account_name VARCHAR(120) NOT NULL,
            currency VARCHAR(10) NOT NULL DEFAULT 'BDT',
            opening_balance DECIMAL(15,2) NOT NULL DEFAULT '0.00',
            current_balance DECIMAL(15,2) NOT NULL DEFAULT '0.00',
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            notes TEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY account_type (account_type),
            KEY status (status)
        ) $charset_collate;",

        // 3. Unified Transactions & Qard Payments Ledger
        "CREATE TABLE {$p}transactions (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            voucher_no VARCHAR(50) DEFAULT NULL,
            txn_type VARCHAR(30) NOT NULL DEFAULT 'expense',
            category VARCHAR(80) DEFAULT NULL,
            date DATE NOT NULL,
            debit_account_id BIGINT(20) UNSIGNED DEFAULT NULL,
            credit_account_id BIGINT(20) UNSIGNED DEFAULT NULL,
            contact_id BIGINT(20) UNSIGNED DEFAULT NULL,
            qard_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            amount DECIMAL(15,2) NOT NULL DEFAULT '0.00',
            description TEXT DEFAULT NULL,
            ref_module VARCHAR(50) DEFAULT NULL,
            ref_id BIGINT(20) UNSIGNED DEFAULT NULL,
            created_by BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY qard_id (qard_id),
            KEY contact_id (contact_id),
            KEY debit_account_id (debit_account_id),
            KEY credit_account_id (credit_account_id),
            KEY txn_type (txn_type),
            KEY date (date),
            KEY voucher_no (voucher_no)
        ) $charset_collate;",

        // 4. Qard Hasanah Entries (Given / Taken)
        "CREATE TABLE {$p}qards (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            contact_id BIGINT(20) UNSIGNED NOT NULL,
            account_id BIGINT(20) UNSIGNED DEFAULT NULL,
            amount DECIMAL(15,2) NOT NULL DEFAULT '0.00',
            remaining_balance DECIMAL(15,2) NOT NULL DEFAULT '0.00',
            type VARCHAR(20) NOT NULL DEFAULT 'given',
            date DATE NOT NULL,
            due_date DATE DEFAULT NULL,
            purpose VARCHAR(191) DEFAULT NULL,
            notes TEXT DEFAULT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY contact_id (contact_id),
            KEY status (status),
            KEY type (type),
            KEY due_date (due_date)
        ) $charset_collate;",

        // 5. Assets
        "CREATE TABLE {$p}assets (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            category VARCHAR(50) NOT NULL DEFAULT 'other',
            title VARCHAR(191) NOT NULL,
            purchase_date DATE NOT NULL,
            purchase_value DECIMAL(15,2) NOT NULL DEFAULT '0.00',
            current_value DECIMAL(15,2) NOT NULL DEFAULT '0.00',
            depreciation DECIMAL(15,2) NOT NULL DEFAULT '0.00',
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            is_zakat_applicable TINYINT(1) NOT NULL DEFAULT 0,
            notes TEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY category (category),
            KEY status (status)
        ) $charset_collate;",

        // 6. Investments
        "CREATE TABLE {$p}investments (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            type VARCHAR(50) NOT NULL DEFAULT 'business',
            title VARCHAR(191) NOT NULL,
            contact_id BIGINT(20) UNSIGNED DEFAULT NULL,
            capital_invested DECIMAL(15,2) NOT NULL DEFAULT '0.00',
            current_value DECIMAL(15,2) NOT NULL DEFAULT '0.00',
            roi DECIMAL(8,2) NOT NULL DEFAULT '0.00',
            start_date DATE DEFAULT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            is_zakat_applicable TINYINT(1) NOT NULL DEFAULT 1,
            notes TEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY type (type),
            KEY status (status)
        ) $charset_collate;",

        // 7. Commitments
        "CREATE TABLE {$p}commitments (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            title VARCHAR(191) NOT NULL,
            commitment_type VARCHAR(30) NOT NULL DEFAULT 'payable',
            contact_id BIGINT(20) UNSIGNED DEFAULT NULL,
            amount DECIMAL(15,2) NOT NULL DEFAULT '0.00',
            due_date DATE NOT NULL,
            priority VARCHAR(20) NOT NULL DEFAULT 'normal',
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            notes TEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY due_date (due_date),
            KEY status (status)
        ) $charset_collate;",

        // 8. Zakat Calculations & History
        "CREATE TABLE {$p}zakat (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            fiscal_year VARCHAR(20) NOT NULL,
            calculation_date DATE NOT NULL,
            nisab_basis VARCHAR(20) NOT NULL DEFAULT 'silver',
            gross_wealth DECIMAL(15,2) NOT NULL DEFAULT '0.00',
            eligible_liabilities DECIMAL(15,2) NOT NULL DEFAULT '0.00',
            net_wealth DECIMAL(15,2) NOT NULL DEFAULT '0.00',
            nisab_value DECIMAL(15,2) NOT NULL DEFAULT '0.00',
            calculated_zakat DECIMAL(15,2) NOT NULL DEFAULT '0.00',
            paid_amount DECIMAL(15,2) NOT NULL DEFAULT '0.00',
            status VARCHAR(20) NOT NULL DEFAULT 'draft',
            notes TEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY fiscal_year (fiscal_year),
            KEY status (status)
        ) $charset_collate;",
    ];

    foreach ($sqls as $sql) {
        dbDelta($sql);
    }

    // Seed a default Cash account if none exist yet
    $acc_count = (int) $wpdb->get_var("SELECT COUNT(id) FROM {$p}accounts");
    if (0 === $acc_count) {
        $general = function_exists('rpf_get_general_settings') ? rpf_get_general_settings() : [];
        $wpdb->insert(
            "{$p}accounts",
            [
                'account_type'    => 'cash',
                'account_name'    => 'Cash in Hand',
                'currency'        => sanitize_text_field($general['currency_name'] ?? 'BDT'),
                'opening_balance' => 0.00,
                'current_balance' => 0.00,
                'status'          => 'active',
            ],
            ['%s', '%s', '%s', '%f', '%f', '%s']
        );
    }
}

/**
 * Initialize default plugin options on first activation without overwriting existing user preferences.
 *
 * @return void
 */
function rpf_ensure_default_settings() {
    if (false === get_option('rpf_general_settings')) {
        update_option('rpf_general_settings', rpf_get_general_settings());
    }
    if (false === get_option('rpf_colors_settings')) {
        update_option('rpf_colors_settings', rpf_get_color_settings());
    }
    if (false === get_option('rpf_labels_settings')) {
        update_option('rpf_labels_settings', [
            'qard_given' => 'Qard Given',
            'qard_taken' => 'Qard Taken',
        ]);
    }
}
