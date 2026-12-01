<?php
defined('ABSPATH') || exit;

/**
 * Plugin Settings UI and optional migration tool from Royal My Finance.
 */
function rpf_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    if (isset($_POST['rpf_save_settings'])) {
        check_admin_referer('rpf_settings_nonce');

        $raw_modules = isset($_POST['modules']) && is_array($_POST['modules']) ? wp_unslash($_POST['modules']) : [];
        $module_keys = ['accounts', 'transactions', 'qard', 'assets', 'investments', 'commitments', 'zakat'];
        $modules     = [];
        foreach ($module_keys as $key) {
            $modules[$key] = !empty($raw_modules[$key]) ? '1' : '0';
        }

        $mode = sanitize_text_field(wp_unslash($_POST['mode'] ?? 'both'));
        if (!in_array($mode, ['both', 'given', 'taken'], true)) {
            $mode = 'both';
        }

        $general = [
            'soft_name'        => sanitize_text_field(wp_unslash($_POST['soft_name'] ?? 'Personal Finance')),
            'mode'             => $mode,
            'currency'         => sanitize_text_field(wp_unslash($_POST['currency'] ?? '৳')),
            'currency_name'    => sanitize_text_field(wp_unslash($_POST['currency_name'] ?? 'BDT')),
            'due_days'         => max(1, absint($_POST['due_days'] ?? 30)),
            'enable_reminders' => isset($_POST['enable_reminders']) ? '1' : '0',
            'modules'          => $modules,
        ];
        update_option('rpf_general_settings', $general);

        $colors = [
            'menu_bg'               => sanitize_hex_color(wp_unslash($_POST['menu_bg'] ?? '#0f172a')) ?: '#0f172a',
            'menu_text'             => sanitize_hex_color(wp_unslash($_POST['menu_text'] ?? '#ffffff')) ?: '#ffffff',
            'primary'               => sanitize_hex_color(wp_unslash($_POST['primary_color'] ?? '#2563eb')) ?: '#2563eb',
            'secondary'             => sanitize_hex_color(wp_unslash($_POST['secondary_color'] ?? '#1e40af')) ?: '#1e40af',
            'accent'                => sanitize_hex_color(wp_unslash($_POST['accent_color'] ?? '#10b981')) ?: '#10b981',
            'datatable_header_bg'   => sanitize_hex_color(wp_unslash($_POST['datatable_header_bg'] ?? '#0f172a')) ?: '#0f172a',
            'datatable_header_text' => sanitize_hex_color(wp_unslash($_POST['datatable_header_text'] ?? '#ffffff')) ?: '#ffffff',
        ];
        update_option('rpf_colors_settings', $colors);

        $labels = [
            'qard_given' => sanitize_text_field(wp_unslash($_POST['label_qard_given'] ?? 'Qard Given')),
            'qard_taken' => sanitize_text_field(wp_unslash($_POST['label_qard_taken'] ?? 'Qard Taken')),
        ];
        update_option('rpf_labels_settings', $labels);

        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Settings saved successfully. Refresh the page to reflect menu changes.', 'royal-personal-finance') . '</p></div>';
    }

    $general = rpf_get_general_settings();
    $colors  = rpf_get_color_settings();
    $labels  = rpf_get_labels_settings();
    $modules = $general['modules'];

    global $wpdb;
    $legacy_table = $wpdb->prefix . 'royalmyfinance_contacts';
    $has_legacy   = ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $legacy_table)) === $legacy_table);
    ?>
    <div class="wrap rpf-wrap">
        <div class="rpf-page-header">
            <div class="rpf-page-header-content">
                <div class="rpf-page-header-left">
                    <h1 class="rpf-page-title"><?php esc_html_e('Settings', 'royal-personal-finance'); ?></h1>
                    <p class="rpf-page-subtitle"><?php esc_html_e('Configure modules, terminology, theme colors, and data tools', 'royal-personal-finance'); ?></p>
                </div>
                <div class="rpf-page-header-right">
                    <a href="<?php echo esc_url(RPF_PLUGIN_URL . 'docs/index.html'); ?>" target="_blank" class="rpf-btn-add-new">
                        <span class="dashicons dashicons-book-alt"></span>
                        <?php esc_html_e('Documentation', 'royal-personal-finance'); ?>
                    </a>
                </div>
            </div>
        </div>

        <div class="rpf-settings-tabs">
            <div class="rpf-tab-link active" data-tab="general"><?php esc_html_e('General & Modules', 'royal-personal-finance'); ?></div>
            <div class="rpf-tab-link" data-tab="colors"><?php esc_html_e('Colors & Theme', 'royal-personal-finance'); ?></div>
            <div class="rpf-tab-link" data-tab="labels"><?php esc_html_e('Custom Labels', 'royal-personal-finance'); ?></div>
            <div class="rpf-tab-link" data-tab="tools"><?php esc_html_e('Data & Updates', 'royal-personal-finance'); ?></div>
            <div class="rpf-tab-link" data-tab="about"><?php esc_html_e('About', 'royal-personal-finance'); ?></div>
        </div>

        <form method="post">
            <?php wp_nonce_field('rpf_settings_nonce'); ?>

            <!-- General & Modules Tab -->
            <div id="tab-general" class="rpf-tab-content active">
                <h3><?php esc_html_e('General Configuration', 'royal-personal-finance'); ?></h3>
                <table class="form-table">
                    <tr>
                        <th><label for="rpf-soft-name"><?php esc_html_e('Menu / Software Name', 'royal-personal-finance'); ?></label></th>
                        <td><input type="text" id="rpf-soft-name" name="soft_name" value="<?php echo esc_attr($general['soft_name']); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th><label for="rpf-mode"><?php esc_html_e('Qard Operating Mode', 'royal-personal-finance'); ?></label></th>
                        <td>
                            <select id="rpf-mode" name="mode" class="regular-text">
                                <option value="both" <?php selected($general['mode'], 'both'); ?>><?php esc_html_e('Both (Given & Taken)', 'royal-personal-finance'); ?></option>
                                <option value="given" <?php selected($general['mode'], 'given'); ?>><?php esc_html_e('Only Given (Lending)', 'royal-personal-finance'); ?></option>
                                <option value="taken" <?php selected($general['mode'], 'taken'); ?>><?php esc_html_e('Only Taken (Borrowing)', 'royal-personal-finance'); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="rpf-currency"><?php esc_html_e('Currency Symbol', 'royal-personal-finance'); ?></label></th>
                        <td><input type="text" id="rpf-currency" name="currency" value="<?php echo esc_attr($general['currency']); ?>" class="small-text"></td>
                    </tr>
                    <tr>
                        <th><label for="rpf-currency-name"><?php esc_html_e('Currency Code / Name', 'royal-personal-finance'); ?></label></th>
                        <td><input type="text" id="rpf-currency-name" name="currency_name" value="<?php echo esc_attr($general['currency_name']); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th><label for="rpf-due-days"><?php esc_html_e('Default Due Days', 'royal-personal-finance'); ?></label></th>
                        <td><input type="number" id="rpf-due-days" name="due_days" min="1" value="<?php echo esc_attr($general['due_days']); ?>" class="small-text"></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e('Dashboard Reminders', 'royal-personal-finance'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="enable_reminders" value="1" <?php checked($general['enable_reminders'], '1'); ?>>
                                <?php esc_html_e('Show upcoming Qard and Commitment due alerts on Dashboard', 'royal-personal-finance'); ?>
                            </label>
                        </td>
                    </tr>
                </table>

                <hr style="margin: 25px 0;">
                <h3><?php esc_html_e('Active Modules (Enable / Disable)', 'royal-personal-finance'); ?></h3>
                <p class="description"><?php esc_html_e('Keep all modules enabled for full Personal Finance ERP, or enable only Qard Hasanah for a lightweight loan tracker.', 'royal-personal-finance'); ?></p>
                <table class="form-table">
                    <?php
                    $module_labels = [
                        'accounts'     => __('Accounts (Cash, Bank, Mobile Banking, Transfers)', 'royal-personal-finance'),
                        'transactions' => __('Transactions (Income, Expense & Transfers)', 'royal-personal-finance'),
                        'qard'         => __('Qard Hasanah (Interest-Free Lending & Borrowing)', 'royal-personal-finance'),
                        'assets'       => __('Assets Register (Real Estate, Gold, Vehicle, Valuation)', 'royal-personal-finance'),
                        'investments'  => __('Investments & ROI Tracking (Business, Stocks, Funds)', 'royal-personal-finance'),
                        'commitments'  => __('Financial Commitments & Due Promises', 'royal-personal-finance'),
                        'zakat'        => __('Smart Zakat Calculator & Yearly History', 'royal-personal-finance'),
                    ];
                    foreach ($module_labels as $m_key => $m_label) :
                        $checked = !empty($modules[$m_key]) && '1' === (string) $modules[$m_key];
                    ?>
                        <tr>
                            <th><?php echo esc_html(ucfirst($m_key)); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="modules[<?php echo esc_attr($m_key); ?>]" value="1" <?php checked($checked, true); ?>>
                                    <?php echo esc_html($m_label); ?>
                                </label>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>

            <!-- Colors Tab -->
            <div id="tab-colors" class="rpf-tab-content">
                <h3><?php esc_html_e('Theme & Branding Colors', 'royal-personal-finance'); ?></h3>
                <table class="form-table">
                    <tr>
                        <th><label><?php esc_html_e('Sidebar Menu Background', 'royal-personal-finance'); ?></label></th>
                        <td><input type="color" name="menu_bg" value="<?php echo esc_attr($colors['menu_bg']); ?>"></td>
                    </tr>
                    <tr>
                        <th><label><?php esc_html_e('Sidebar Menu Text Color', 'royal-personal-finance'); ?></label></th>
                        <td><input type="color" name="menu_text" value="<?php echo esc_attr($colors['menu_text']); ?>"></td>
                    </tr>
                    <tr>
                        <th><label><?php esc_html_e('Primary Accent Color', 'royal-personal-finance'); ?></label></th>
                        <td><input type="color" name="primary_color" value="<?php echo esc_attr($colors['primary']); ?>"></td>
                    </tr>
                    <tr>
                        <th><label><?php esc_html_e('Secondary Gradient Color', 'royal-personal-finance'); ?></label></th>
                        <td><input type="color" name="secondary_color" value="<?php echo esc_attr($colors['secondary']); ?>"></td>
                    </tr>
                    <tr>
                        <th><label><?php esc_html_e('Positive / Success Accent', 'royal-personal-finance'); ?></label></th>
                        <td><input type="color" name="accent_color" value="<?php echo esc_attr($colors['accent']); ?>"></td>
                    </tr>
                    <tr>
                        <th><label><?php esc_html_e('Table Header Background', 'royal-personal-finance'); ?></label></th>
                        <td><input type="color" name="datatable_header_bg" value="<?php echo esc_attr($colors['datatable_header_bg']); ?>"></td>
                    </tr>
                    <tr>
                        <th><label><?php esc_html_e('Table Header Text Color', 'royal-personal-finance'); ?></label></th>
                        <td><input type="color" name="datatable_header_text" value="<?php echo esc_attr($colors['datatable_header_text']); ?>"></td>
                    </tr>
                </table>
            </div>

            <!-- Labels Tab -->
            <div id="tab-labels" class="rpf-tab-content">
                <h3><?php esc_html_e('Custom Terminology Labels', 'royal-personal-finance'); ?></h3>
                <table class="form-table">
                    <tr>
                        <th><label for="rpf-label-given"><?php esc_html_e('Qard Given Label', 'royal-personal-finance'); ?></label></th>
                        <td><input type="text" id="rpf-label-given" name="label_qard_given" value="<?php echo esc_attr($labels['qard_given']); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th><label for="rpf-label-taken"><?php esc_html_e('Qard Taken Label', 'royal-personal-finance'); ?></label></th>
                        <td><input type="text" id="rpf-label-taken" name="label_qard_taken" value="<?php echo esc_attr($labels['qard_taken']); ?>" class="regular-text"></td>
                    </tr>
                </table>
            </div>

            <!-- Data & Updates Tab -->
            <div id="tab-tools" class="rpf-tab-content">
                <h3><?php esc_html_e('GitHub Auto-Updates', 'royal-personal-finance'); ?></h3>
                <p><?php esc_html_e('Updates are delivered automatically from the official public GitHub repository:', 'royal-personal-finance'); ?>
                    <a href="https://github.com/Royal-Technologies/royal-personal-finance" target="_blank">github.com/Royal-Technologies/royal-personal-finance</a>
                </p>
                <p>
                    <a href="<?php echo esc_url(admin_url('plugins.php?force-check=1')); ?>" class="button button-secondary">
                        <?php esc_html_e('Check for Plugin Updates Now', 'royal-personal-finance'); ?>
                    </a>
                </p>

                <?php if ($has_legacy) : ?>
                    <hr style="margin: 25px 0;">
                    <h3><?php esc_html_e('Import Data from Royal My Finance', 'royal-personal-finance'); ?></h3>
                    <p class="description"><?php esc_html_e('Existing Royal My Finance database tables were detected on this site. You can copy your Contacts, Accounts, Transactions, Qard Hasanah, Assets, Investments, Commitments, and Zakat records into Royal Personal Finance without altering the old tables.', 'royal-personal-finance'); ?></p>
                    <p>
                        <button type="button" id="rpf-import-rmf-btn" class="button button-secondary">
                            <?php esc_html_e('Import Records from Royal My Finance', 'royal-personal-finance'); ?>
                        </button>
                    </p>
                <?php endif; ?>
            </div>

            <!-- About Tab -->
            <div id="tab-about" class="rpf-tab-content">
                <div class="rpf-about-wrap">
                    <div class="rpf-about-hero">
                        <div class="rpf-about-hero-left">
                            <img src="<?php echo esc_url(RPF_ASSETS_URL . 'images/logo.png'); ?>" alt="Royal Personal Finance" class="rpf-about-logo">
                            <div>
                                <h2><?php echo esc_html($general['soft_name']); ?></h2>
                                <p><?php esc_html_e('Complete Personal & Islamic Finance Manager for WordPress — Qard Hasanah, Accounts, Cash Flow, Party Ledgers, Assets, Investments, Commitments & Smart Zakat.', 'royal-personal-finance'); ?></p>
                                <div class="rpf-about-pills">
                                    <span class="rpf-about-pill ver"><?php echo esc_html('v' . RPF_VERSION); ?></span>
                                    <span class="rpf-about-pill free"><?php esc_html_e('100% Free & GPLv2+', 'royal-personal-finance'); ?></span>
                                    <span class="rpf-about-pill brand">Royal Technologies</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="rpf-about-grid">
                        <div class="rpf-about-panel">
                            <h3><span class="dashicons dashicons-building"></span> <?php esc_html_e('Developer & Contact Information', 'royal-personal-finance'); ?></h3>
                            <div class="rpf-contact-list">
                                <div class="rpf-contact-item">
                                    <div class="rpf-contact-icon"><span class="dashicons dashicons-awards"></span></div>
                                    <div class="rpf-contact-meta">
                                        <small><?php esc_html_e('Company', 'royal-personal-finance'); ?></small>
                                        <strong>Royal Technologies</strong>
                                    </div>
                                </div>
                                <div class="rpf-contact-item">
                                    <div class="rpf-contact-icon"><span class="dashicons dashicons-location"></span></div>
                                    <div class="rpf-contact-meta">
                                        <small><?php esc_html_e('Address', 'royal-personal-finance'); ?></small>
                                        <strong>D - 408, Housing Estate, Kushtia -7000</strong>
                                    </div>
                                </div>
                                <div class="rpf-contact-item">
                                    <div class="rpf-contact-icon"><span class="dashicons dashicons-email-alt"></span></div>
                                    <div class="rpf-contact-meta">
                                        <small><?php esc_html_e('Email', 'royal-personal-finance'); ?></small>
                                        <a href="mailto:info@royaltechbd.com">info@royaltechbd.com</a>
                                    </div>
                                </div>
                                <div class="rpf-contact-item">
                                    <div class="rpf-contact-icon"><span class="dashicons dashicons-admin-site-alt3"></span></div>
                                    <div class="rpf-contact-meta">
                                        <small><?php esc_html_e('Website', 'royal-personal-finance'); ?></small>
                                        <a href="https://www.royaltechbd.com" target="_blank" rel="noopener noreferrer">https://www.royaltechbd.com</a>
                                    </div>
                                </div>
                                <div class="rpf-contact-item">
                                    <div class="rpf-contact-icon"><span class="dashicons dashicons-phone"></span></div>
                                    <div class="rpf-contact-meta">
                                        <small><?php esc_html_e('Phone', 'royal-personal-finance'); ?></small>
                                        <a href="tel:01552333272">01552333272</a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="rpf-about-panel">
                            <h3><span class="dashicons dashicons-star-filled"></span> <?php esc_html_e('Plugin Capabilities', 'royal-personal-finance'); ?></h3>
                            <div class="rpf-about-highlights">
                                <div class="rpf-highlight-box">
                                    <strong><?php esc_html_e('Qard Hasanah & Party Ledgers', 'royal-personal-finance'); ?></strong>
                                    <span><?php esc_html_e('Partial repayments, automatic overdue alerts, Sadaqah forgiveness & PDF statements.', 'royal-personal-finance'); ?></span>
                                </div>
                                <div class="rpf-highlight-box" style="border-left-color:#10b981;">
                                    <strong><?php esc_html_e('Accounts & Cash Flow Engine', 'royal-personal-finance'); ?></strong>
                                    <span><?php esc_html_e('Track Cash, Bank, Mobile Wallets, Income, Expenses & Account-to-Account Transfers.', 'royal-personal-finance'); ?></span>
                                </div>
                                <div class="rpf-highlight-box" style="border-left-color:#f59e0b;">
                                    <strong><?php esc_html_e('Smart 2.5% Zakat & Net Worth', 'royal-personal-finance'); ?></strong>
                                    <span><?php esc_html_e('Pull live balances, zakatable assets & investments with Gold/Silver Nisab helper.', 'royal-personal-finance'); ?></span>
                                </div>
                                <div class="rpf-highlight-box" style="border-left-color:#7c3aed;">
                                    <strong><?php esc_html_e('Reports, PDF, CSV & Auto-Updates', 'royal-personal-finance'); ?></strong>
                                    <span><?php esc_html_e('8 complete reports, Dompdf PDF receipts & native GitHub Releases updates.', 'royal-personal-finance'); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="rpf-about-actions">
                        <a href="https://github.com/Royal-Technologies/royal-personal-finance" target="_blank" rel="noopener noreferrer" class="button button-primary button-large rpf-btn-primary">
                            <span class="dashicons dashicons-external" style="margin-top:4px;"></span> <?php esc_html_e('GitHub Repository', 'royal-personal-finance'); ?>
                        </a>
                        <a href="<?php echo esc_url(RPF_PLUGIN_URL . 'docs/index.html'); ?>" target="_blank" class="button button-large">
                            <span class="dashicons dashicons-book-alt" style="margin-top:4px;"></span> <?php esc_html_e('User Documentation', 'royal-personal-finance'); ?>
                        </a>
                        <a href="https://www.royaltechbd.com" target="_blank" rel="noopener noreferrer" class="button button-large">
                            <span class="dashicons dashicons-admin-home" style="margin-top:4px;"></span> <?php esc_html_e('Visit Website', 'royal-personal-finance'); ?>
                        </a>
                    </div>
                </div>
            </div>

            <p class="submit rpf-settings-submit-bar" style="padding-left: 4px; margin-top: 18px;">
                <input type="submit" name="rpf_save_settings" class="button button-primary button-large rpf-btn-primary" value="<?php esc_attr_e('Save All Settings', 'royal-personal-finance'); ?>">
            </p>
        </form>
    </div>
    <?php
}

/**
 * AJAX: Import records from legacy royalmyfinance_* tables if present.
 */
function rpf_import_from_royal_my_finance_ajax() {
    rpf_verify_ajax_request('manage_options');

    global $wpdb;
    $src_prefix = $wpdb->prefix . 'royalmyfinance_';
    $dst_prefix = $wpdb->prefix . 'royalpersonalfinance_';

    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $src_prefix . 'contacts')) !== $src_prefix . 'contacts') {
        wp_send_json_error(__('Royal My Finance tables were not found.', 'royal-personal-finance'));
    }

    $imported = 0;
    $contact_map = [];
    $account_map = [];

    // 1. Contacts
    $contacts = $wpdb->get_results("SELECT * FROM {$src_prefix}contacts");
    foreach ($contacts as $c) {
        $existing_id = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$dst_prefix}contacts WHERE name = %s AND IFNULL(phone,'') = %s LIMIT 1", $c->name, (string) $c->phone));
        if ($existing_id) {
            $contact_map[$c->id] = (int) $existing_id;
            continue;
        }
        $wpdb->insert("{$dst_prefix}contacts", [
            'type'        => $c->type ?: 'person',
            'role'        => $c->role ?: 'other',
            'name'        => $c->name,
            'phone'       => $c->phone,
            'email'       => $c->email,
            'address'     => $c->address,
            'national_id' => $c->national_id,
            'tin'         => $c->tin,
            'notes'       => $c->notes,
            'status'      => $c->status ?: 'active',
        ]);
        $contact_map[$c->id] = (int) $wpdb->insert_id;
        $imported++;
    }

    // 2. Accounts
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $src_prefix . 'accounts')) === $src_prefix . 'accounts') {
        $accounts = $wpdb->get_results("SELECT * FROM {$src_prefix}accounts");
        foreach ($accounts as $a) {
            $existing_id = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$dst_prefix}accounts WHERE account_name = %s LIMIT 1", $a->account_name));
            if ($existing_id) {
                $account_map[$a->id] = (int) $existing_id;
                continue;
            }
            $wpdb->insert("{$dst_prefix}accounts", [
                'account_type'    => $a->account_type ?: 'cash',
                'account_name'    => $a->account_name,
                'currency'        => $a->currency ?: 'BDT',
                'opening_balance' => (float) $a->current_balance,
                'current_balance' => (float) $a->current_balance,
                'status'          => $a->status ?: 'active',
            ]);
            $account_map[$a->id] = (int) $wpdb->insert_id;
            $imported++;
        }
    }

    // 3. Qard Hasanah
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $src_prefix . 'qard_hasanah')) === $src_prefix . 'qard_hasanah') {
        $qards = $wpdb->get_results("SELECT * FROM {$src_prefix}qard_hasanah");
        foreach ($qards as $q) {
            $cid = $contact_map[$q->contact_id] ?? 0;
            if (!$cid) {
                continue;
            }
            $status = in_array($q->status, ['active', 'paid', 'overdue', 'forgiven'], true) ? $q->status : 'active';
            $rem    = ('paid' === $status) ? 0.00 : (float) $q->amount;
            $wpdb->insert("{$dst_prefix}qards", [
                'contact_id'        => $cid,
                'amount'            => (float) $q->amount,
                'remaining_balance' => $rem,
                'type'              => $q->type ?: 'given',
                'date'              => $q->date,
                'due_date'          => !empty($q->due_date) ? $q->due_date : null,
                'purpose'           => $q->purpose,
                'status'            => $status,
            ]);
            $imported++;
        }
    }

    // 4. Assets
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $src_prefix . 'assets')) === $src_prefix . 'assets') {
        $assets = $wpdb->get_results("SELECT * FROM {$src_prefix}assets");
        foreach ($assets as $as) {
            $wpdb->insert("{$dst_prefix}assets", [
                'category'            => $as->category,
                'title'               => $as->title,
                'purchase_date'       => $as->purchase_date,
                'purchase_value'      => (float) $as->purchase_value,
                'current_value'       => (float) $as->current_value,
                'depreciation'        => (float) $as->depreciation,
                'status'              => $as->status ?: 'active',
                'is_zakat_applicable' => (int) $as->is_zakat_applicable,
            ]);
            $imported++;
        }
    }

    // 5. Investments
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $src_prefix . 'investments')) === $src_prefix . 'investments') {
        $invs = $wpdb->get_results("SELECT * FROM {$src_prefix}investments");
        foreach ($invs as $inv) {
            $wpdb->insert("{$dst_prefix}investments", [
                'type'                => $inv->type,
                'title'               => $inv->title,
                'capital_invested'    => (float) $inv->capital_invested,
                'current_value'       => (float) $inv->current_value,
                'roi'                 => (float) $inv->roi,
                'status'              => $inv->status ?: 'active',
                'is_zakat_applicable' => (int) $inv->is_zakat_applicable,
            ]);
            $imported++;
        }
    }

    // 6. Commitments
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $src_prefix . 'commitments')) === $src_prefix . 'commitments') {
        $comms = $wpdb->get_results("SELECT * FROM {$src_prefix}commitments");
        foreach ($comms as $cm) {
            $wpdb->insert("{$dst_prefix}commitments", [
                'title'      => $cm->title,
                'contact_id' => !empty($cm->contact_id) ? ($contact_map[$cm->contact_id] ?? null) : null,
                'amount'     => (float) $cm->amount,
                'due_date'   => $cm->due_date,
                'priority'   => $cm->priority ?: 'normal',
                'status'     => $cm->status ?: 'pending',
            ]);
            $imported++;
        }
    }

    // 7. Zakat
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $src_prefix . 'zakat')) === $src_prefix . 'zakat') {
        $zakats = $wpdb->get_results("SELECT * FROM {$src_prefix}zakat");
        foreach ($zakats as $z) {
            $wpdb->insert("{$dst_prefix}zakat", [
                'fiscal_year'          => $z->fiscal_year,
                'calculation_date'     => $z->calculation_date,
                'gross_wealth'         => (float) $z->gross_wealth,
                'eligible_liabilities' => (float) $z->eligible_liabilities,
                'net_wealth'           => (float) $z->net_wealth,
                'nisab_value'          => (float) $z->nisab_value,
                'calculated_zakat'     => (float) $z->calculated_zakat,
                'status'               => $z->status ?: 'draft',
            ]);
            $imported++;
        }
    }

    // 8. Transactions
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $src_prefix . 'transactions')) === $src_prefix . 'transactions') {
        $txns = $wpdb->get_results("SELECT * FROM {$src_prefix}transactions");
        foreach ($txns as $t) {
            $d_id = !empty($t->debit_account_id) ? ($account_map[$t->debit_account_id] ?? null) : null;
            $c_id = !empty($t->credit_account_id) ? ($account_map[$t->credit_account_id] ?? null) : null;
            $type = ($d_id && $c_id) ? 'transfer' : ($d_id ? 'income' : 'expense');
            $wpdb->insert("{$dst_prefix}transactions", [
                'voucher_no'        => $t->voucher_no ?: rpf_generate_voucher_no(),
                'txn_type'          => $type,
                'date'              => $t->date,
                'debit_account_id'  => $d_id,
                'credit_account_id' => $c_id,
                'amount'            => (float) $t->amount,
                'description'       => $t->description,
                'ref_module'        => $t->ref_module ?: 'rmf_import',
                'ref_id'            => $t->ref_id,
                'created_by'        => (int) $t->created_by,
            ]);
            $imported++;
        }
    }

    wp_send_json_success(sprintf(__('Successfully imported %d records from Royal My Finance.', 'royal-personal-finance'), $imported));
}
add_action('wp_ajax_rpf_import_from_rmf', 'rpf_import_from_royal_my_finance_ajax');
