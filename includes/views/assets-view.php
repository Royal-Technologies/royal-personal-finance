<?php
defined('ABSPATH') || exit;

$wealth = rpf_calculate_live_wealth();
?>
<div class="wrap rpf-wrap">
    <div class="rpf-page-header">
        <div class="rpf-page-header-content">
            <div class="rpf-page-header-left">
                <h1 class="rpf-page-title"><?php esc_html_e('Assets Register', 'royal-personal-finance'); ?></h1>
                <p class="rpf-page-subtitle"><?php esc_html_e('Track physical and digital assets, current valuations, and Zakat applicability', 'royal-personal-finance'); ?></p>
            </div>
            <div class="rpf-page-header-right">
                <button type="button" class="rpf-btn-add-new" id="rpf-add-asset-btn">
                    <span class="dashicons dashicons-plus-alt2"></span>
                    <?php esc_html_e('Add New Asset', 'royal-personal-finance'); ?>
                </button>
            </div>
        </div>
    </div>

    <div class="rpf-stats-grid" style="margin-bottom: 20px;">
        <div class="rpf-stat-card given">
            <h3><?php esc_html_e('Total Assets Value', 'royal-personal-finance'); ?></h3>
            <p class="amount"><?php echo esc_html(rpf_format_amount($wealth['total_assets'])); ?></p>
        </div>
        <div class="rpf-stat-card receivable">
            <h3><?php esc_html_e('Zakatable Assets', 'royal-personal-finance'); ?></h3>
            <p class="amount"><?php echo esc_html(rpf_format_amount($wealth['zakatable_assets'])); ?></p>
        </div>
    </div>

    <div class="rpf-card">
        <div class="rpf-table-responsive">
            <table id="rpf-assets-table" class="display" style="width:100%">
                <thead>
                    <tr>
                        <th><?php esc_html_e('ID', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Category', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Title', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Purchase Date', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Purchase Value', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Current Value', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Zakat?', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Status', 'royal-personal-finance'); ?></th>
                        <th><?php esc_html_e('Actions', 'royal-personal-finance'); ?></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add / Edit Asset Modal -->
<div id="rpf-asset-modal" class="rpf-modal">
    <div class="rpf-modal-content">
        <div class="rpf-modal-header">
            <h2 id="rpf-asset-modal-title"><?php esc_html_e('Add New Asset', 'royal-personal-finance'); ?></h2>
            <button type="button" class="rpf-modal-close-btn rpf-modal-close">&times;</button>
        </div>
        <div class="rpf-modal-body">
            <form id="rpf-asset-form" class="rpf-ajax-form">
                <input type="hidden" name="action" value="rpf_save_asset">
                <input type="hidden" name="id" id="asset-id" value="">

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="asset-title"><?php esc_html_e('Asset Title', 'royal-personal-finance'); ?> *</label>
                        <input type="text" id="asset-title" name="title" required>
                    </div>
                    <div class="rpf-form-field">
                        <label for="asset-category"><?php esc_html_e('Category', 'royal-personal-finance'); ?></label>
                        <select id="asset-category" name="category">
                            <option value="land"><?php esc_html_e('Land', 'royal-personal-finance'); ?></option>
                            <option value="building"><?php esc_html_e('Building / Real Estate', 'royal-personal-finance'); ?></option>
                            <option value="vehicle"><?php esc_html_e('Vehicle', 'royal-personal-finance'); ?></option>
                            <option value="gold"><?php esc_html_e('Gold', 'royal-personal-finance'); ?></option>
                            <option value="silver"><?php esc_html_e('Silver', 'royal-personal-finance'); ?></option>
                            <option value="electronics"><?php esc_html_e('Electronics', 'royal-personal-finance'); ?></option>
                            <option value="furniture"><?php esc_html_e('Furniture', 'royal-personal-finance'); ?></option>
                            <option value="equipment"><?php esc_html_e('Equipment', 'royal-personal-finance'); ?></option>
                            <option value="business"><?php esc_html_e('Business Inventory / Stock', 'royal-personal-finance'); ?></option>
                            <option value="other"><?php esc_html_e('Other', 'royal-personal-finance'); ?></option>
                        </select>
                    </div>
                </div>

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="asset-purchase-date"><?php esc_html_e('Purchase Date', 'royal-personal-finance'); ?></label>
                        <input type="date" id="asset-purchase-date" name="purchase_date" value="<?php echo esc_attr(current_time('Y-m-d')); ?>">
                    </div>
                    <div class="rpf-form-field">
                        <label for="asset-purchase-value"><?php esc_html_e('Purchase Value', 'royal-personal-finance'); ?> *</label>
                        <input type="number" step="0.01" id="asset-purchase-value" name="purchase_value" value="0.00" required>
                    </div>
                </div>

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="asset-current-value"><?php esc_html_e('Current Market Value', 'royal-personal-finance'); ?> *</label>
                        <input type="number" step="0.01" id="asset-current-value" name="current_value" value="0.00" required>
                    </div>
                    <div class="rpf-form-field">
                        <label for="asset-depreciation"><?php esc_html_e('Depreciation', 'royal-personal-finance'); ?></label>
                        <input type="number" step="0.01" id="asset-depreciation" name="depreciation" value="0.00">
                    </div>
                </div>

                <div class="rpf-form-grid">
                    <div class="rpf-form-field">
                        <label for="asset-status"><?php esc_html_e('Status', 'royal-personal-finance'); ?></label>
                        <select id="asset-status" name="status">
                            <option value="active"><?php esc_html_e('Active (Owned)', 'royal-personal-finance'); ?></option>
                            <option value="sold"><?php esc_html_e('Sold', 'royal-personal-finance'); ?></option>
                            <option value="disposed"><?php esc_html_e('Disposed', 'royal-personal-finance'); ?></option>
                        </select>
                    </div>
                    <div class="rpf-form-field" style="display:flex; align-items:flex-end; padding-bottom: 10px;">
                        <label style="font-weight:700; cursor:pointer;">
                            <input type="checkbox" id="asset-zakat" name="is_zakat_applicable" value="1">
                            <?php esc_html_e('Include in Zakat Calculation', 'royal-personal-finance'); ?>
                        </label>
                    </div>
                </div>

                <div class="rpf-form-field">
                    <label for="asset-notes"><?php esc_html_e('Notes', 'royal-personal-finance'); ?></label>
                    <textarea id="asset-notes" name="notes" rows="2"></textarea>
                </div>
            </form>
        </div>
        <div class="rpf-modal-footer">
            <button type="button" class="button rpf-modal-close"><?php esc_html_e('Cancel', 'royal-personal-finance'); ?></button>
            <button type="submit" form="rpf-asset-form" class="button button-primary rpf-btn-primary"><?php esc_html_e('Save Asset', 'royal-personal-finance'); ?></button>
        </div>
    </div>
</div>
