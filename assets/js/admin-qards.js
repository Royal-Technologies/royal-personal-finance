jQuery(document).ready(function ($) {
    'use strict';

    // Modal Helpers
    function openModal(selector) {
        $(selector).addClass('active').fadeIn(150);
        $('body').css('overflow', 'hidden');
    }

    function closeAllModals() {
        $('.rpf-modal').removeClass('active').fadeOut(150);
        $('body').css('overflow', '');
    }

    $(document).on('click', '.rpf-modal-close', function () {
        closeAllModals();
    });

    $(document).on('click', '.rpf-modal', function (e) {
        if ($(e.target).hasClass('rpf-modal')) {
            closeAllModals();
        }
    });

    // Actions Dropdown Toggle
    $(document).on('click', '.actions-toggle', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const $menu = $(this).next('.rpf-actions-dropdown-content');
        $('.rpf-actions-dropdown-content').not($menu).removeClass('show');
        $menu.toggleClass('show');
    });

    $(document).on('click', function () {
        $('.rpf-actions-dropdown-content').removeClass('show');
    });

    // Global AJAX Form Handler
    const activeDataTables = {};

    $(document).on('submit', '.rpf-ajax-form', function (e) {
        e.preventDefault();
        const $form = $(this);
        const formId = $form.attr('id');
        const $submitBtn = $('button[type="submit"][form="' + formId + '"], #' + formId + ' button[type="submit"]');
        const origText = $submitBtn.text();

        $submitBtn.text(RPF_VARS.strings.saving).prop('disabled', true);

        $.post(RPF_VARS.ajax_url, $form.serialize() + '&nonce=' + encodeURIComponent(RPF_VARS.nonce), function (res) {
            $submitBtn.text(origText).prop('disabled', false);
            if (res.success) {
                closeAllModals();
                Swal.fire({
                    title: RPF_VARS.strings.success,
                    text: res.data,
                    icon: 'success',
                    timer: 1400,
                    showConfirmButton: false
                }).then(function () {
                    const keys = Object.keys(activeDataTables);
                    if (keys.length && !$('#rpf-qards-table').length) {
                        keys.forEach(k => activeDataTables[k].ajax.reload(null, false));
                    } else {
                        location.reload();
                    }
                });
            } else {
                Swal.fire(RPF_VARS.strings.error, res.data || RPF_VARS.strings.error, 'error');
            }
        }).fail(function () {
            $submitBtn.text(origText).prop('disabled', false);
            Swal.fire(RPF_VARS.strings.error, 'Request failed.', 'error');
        });
    });

    function confirmDelete(action, id, tableKey) {
        Swal.fire({
            title: RPF_VARS.strings.confirm_delete,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            confirmButtonText: RPF_VARS.strings.yes_delete,
            cancelButtonText: RPF_VARS.strings.cancel
        }).then(function (result) {
            if (!result.isConfirmed) {
                return;
            }
            $.post(RPF_VARS.ajax_url, {
                action: action,
                id: id,
                nonce: RPF_VARS.nonce
            }, function (res) {
                if (res.success) {
                    Swal.fire({ title: RPF_VARS.strings.success, text: res.data, icon: 'success', timer: 1200, showConfirmButton: false });
                    if (tableKey && activeDataTables[tableKey]) {
                        activeDataTables[tableKey].ajax.reload(null, false);
                    } else {
                        location.reload();
                    }
                } else {
                    Swal.fire(RPF_VARS.strings.error, res.data, 'error');
                }
            });
        });
    }

    function escapeHtml(str) {
        return $('<div>').text(str == null ? '' : String(str)).html();
    }

    // 1. CONTACTS MODULE
    if ($('#rpf-contacts-table').length) {
        activeDataTables.contacts = $('#rpf-contacts-table').DataTable({
            processing: true,
            serverSide: true,
            pageLength: 25,
            order: [[0, 'desc']],
            ajax: {
                url: RPF_VARS.ajax_url,
                type: 'POST',
                data: { action: 'rpf_get_contacts_table', nonce: RPF_VARS.nonce }
            },
            columns: [
                { data: 'id' },
                { data: 'name' },
                { data: 'phone' },
                { data: 'type_role', orderable: false },
                { data: 'receivable' },
                { data: 'payable' },
                { data: 'net', orderable: false },
                { data: 'status' },
                { data: 'actions', orderable: false, searchable: false }
            ]
        });

        $('#rpf-add-contact-btn').on('click', function () {
            $('#rpf-contact-form')[0].reset();
            $('#contact-id').val('');
            $('#rpf-contact-modal-title').text('Add New Contact');
            openModal('#rpf-contact-modal');
        });

        $(document).on('click', '.edit-contact', function () {
            const id = $(this).data('id');
            $.get(RPF_VARS.ajax_url, { action: 'rpf_get_contact', id: id, nonce: RPF_VARS.nonce }, function (res) {
                if (!res.success) return;
                const d = res.data;
                $('#contact-id').val(d.id);
                $('#contact-name').val(d.name);
                $('#contact-phone').val(d.phone);
                $('#contact-email').val(d.email);
                $('#contact-type').val(d.type || 'person');
                $('#contact-role').val(d.role || 'other');
                $('#contact-status').val(d.status || 'active');
                $('#contact-nid').val(d.national_id || '');
                $('#contact-tin').val(d.tin || '');
                $('#contact-address').val(d.address || '');
                $('#contact-notes').val(d.notes || '');
                $('#rpf-contact-modal-title').text('Edit Contact');
                openModal('#rpf-contact-modal');
            });
        });

        $(document).on('click', '.delete-contact', function () {
            confirmDelete('rpf_delete_contact', $(this).data('id'), 'contacts');
        });

        $(document).on('click', '.view-contact-ledger', function () {
            const id = $(this).data('id');
            const name = $(this).data('name') || 'Contact';
            $('#rpf-ledger-title').text('Ledger: ' + name);
            $('#rpf-ledger-body').html('<p>' + escapeHtml(RPF_VARS.strings.loading) + '</p>');
            $('#rpf-ledger-pdf-link').attr('href', RPF_VARS.ajax_url + '?action=rpf_download_pdf&doc_type=contact_ledger&id=' + encodeURIComponent(id) + '&nonce=' + encodeURIComponent(RPF_VARS.nonce));
            openModal('#rpf-ledger-modal');

            $.post(RPF_VARS.ajax_url, { action: 'rpf_get_contact_ledger', contact_id: id, nonce: RPF_VARS.nonce }, function (res) {
                if (!res.success) {
                    $('#rpf-ledger-body').html('<p>' + escapeHtml(res.data) + '</p>');
                    return;
                }
                const entries = res.data.entries || [];
                const s = res.data.summary || {};
                let html = '<div class="rpf-stats-grid" style="margin-bottom:16px;">';
                html += '<div class="rpf-stat-card receivable"><h3>Receivable</h3><p class="amount">' + escapeHtml(RPF_VARS.currency + ' ' + Number(s.receivable || 0).toFixed(2)) + '</p></div>';
                html += '<div class="rpf-stat-card payable"><h3>Payable</h3><p class="amount">' + escapeHtml(RPF_VARS.currency + ' ' + Number(s.payable || 0).toFixed(2)) + '</p></div>';
                html += '<div class="rpf-stat-card given"><h3>Net</h3><p class="amount">' + escapeHtml(RPF_VARS.currency + ' ' + Number(s.net || 0).toFixed(2)) + '</p></div>';
                html += '</div>';
                html += '<table class="wp-list-table widefat fixed striped"><thead><tr><th>Date</th><th>Ref</th><th>Description</th><th>Debit</th><th>Credit</th><th>Balance</th></tr></thead><tbody>';
                if (entries.length) {
                    entries.forEach(e => {
                        html += '<tr><td>' + escapeHtml(e.date) + '</td><td>' + escapeHtml(e.voucher) + '</td><td>' + escapeHtml(e.description) + '</td><td>' + (e.debit > 0 ? Number(e.debit).toFixed(2) : '-') + '</td><td>' + (e.credit > 0 ? Number(e.credit).toFixed(2) : '-') + '</td><td><strong>' + Number(e.balance).toFixed(2) + '</strong></td></tr>';
                    });
                } else {
                    html += '<tr><td colspan="6">' + escapeHtml(RPF_VARS.strings.no_data) + '</td></tr>';
                }
                html += '</tbody></table>';
                $('#rpf-ledger-body').html(html);
            });
        });

        $(document).on('click', '.pdf-contact-ledger', function () {
            const id = $(this).data('id');
            window.open(RPF_VARS.ajax_url + '?action=rpf_download_pdf&doc_type=contact_ledger&id=' + encodeURIComponent(id) + '&nonce=' + encodeURIComponent(RPF_VARS.nonce), '_blank');
        });
    }

    // 2. ACCOUNTS MODULE
    if ($('#rpf-accounts-table').length) {
        activeDataTables.accounts = $('#rpf-accounts-table').DataTable({
            processing: true,
            serverSide: true,
            pageLength: 25,
            order: [[0, 'desc']],
            ajax: {
                url: RPF_VARS.ajax_url,
                type: 'POST',
                data: { action: 'rpf_get_accounts', nonce: RPF_VARS.nonce }
            },
            columns: [
                { data: 'id' },
                { data: 'account_name' },
                { data: 'account_type' },
                { data: 'currency' },
                { data: 'current_balance' },
                { data: 'status' },
                { data: 'actions', orderable: false, searchable: false }
            ]
        });

        $('#rpf-add-account-btn').on('click', function () {
            $('#rpf-account-form')[0].reset();
            $('#account-id').val('');
            $('#rpf-account-modal-title').text('Add New Account');
            openModal('#rpf-account-modal');
        });

        $('#rpf-open-transfer-btn').on('click', function () {
            $('#rpf-transfer-form')[0].reset();
            openModal('#rpf-transfer-modal');
        });

        $(document).on('click', '.edit-account', function () {
            $.post(RPF_VARS.ajax_url, { action: 'rpf_get_account_details', id: $(this).data('id'), nonce: RPF_VARS.nonce }, function (res) {
                if (!res.success) return;
                const d = res.data;
                $('#account-id').val(d.id);
                $('#account-name').val(d.account_name);
                $('#account-type').val(d.account_type);
                $('#account-currency').val(d.currency);
                $('#account-balance').val(d.current_balance);
                $('#account-status').val(d.status);
                $('#account-notes').val(d.notes || '');
                $('#rpf-account-modal-title').text('Edit Account');
                openModal('#rpf-account-modal');
            });
        });

        $(document).on('click', '.delete-account', function () {
            confirmDelete('rpf_delete_account', $(this).data('id'), 'accounts');
        });
    }

    // 3. TRANSACTIONS MODULE
    if ($('#rpf-transactions-table').length) {
        activeDataTables.transactions = $('#rpf-transactions-table').DataTable({
            processing: true,
            serverSide: true,
            pageLength: 25,
            order: [[0, 'desc']],
            ajax: {
                url: RPF_VARS.ajax_url,
                type: 'POST',
                data: function (d) {
                    d.action = 'rpf_get_transactions';
                    d.nonce = RPF_VARS.nonce;
                    d.txn_type = $('#rpf-txn-type-filter').val() || 'all';
                }
            },
            columns: [
                { data: 'id' },
                { data: 'voucher_no' },
                { data: 'date' },
                { data: 'txn_type' },
                { data: 'category', orderable: false },
                { data: 'debit_name' },
                { data: 'credit_name' },
                { data: 'amount' },
                { data: 'description', orderable: false },
                { data: 'actions', orderable: false, searchable: false }
            ]
        });

        $('#rpf-txn-type-filter').on('change', function () {
            activeDataTables.transactions.ajax.reload();
        });

        function toggleTxnAccountFields() {
            const t = $('#txn-type').val();
            if (t === 'income') {
                $('#rpf-debit-wrap').show();
                $('#rpf-credit-wrap').hide();
            } else if (t === 'expense') {
                $('#rpf-debit-wrap').hide();
                $('#rpf-credit-wrap').show();
            } else {
                $('#rpf-debit-wrap').show();
                $('#rpf-credit-wrap').show();
            }
        }

        $('#txn-type').on('change', toggleTxnAccountFields);

        $('#rpf-add-txn-btn').on('click', function () {
            $('#rpf-txn-form')[0].reset();
            toggleTxnAccountFields();
            openModal('#rpf-txn-modal');
        });

        $(document).on('click', '.delete-txn', function () {
            confirmDelete('rpf_delete_transaction', $(this).data('id'), 'transactions');
        });
    }

    // 4. QARD HASANAH MODULE
    if ($('#rpf-qards-table').length) {
        $('#rpf-qards-table').DataTable({
            responsive: true,
            order: [[3, 'desc']],
            pageLength: 25
        });

        $('#rpf-add-qard-btn').on('click', function () {
            $('#rpf-qard-form')[0].reset();
            $('#qard-id').val('');
            $('#rpf-qard-modal-title').text('Add New Qard Entry');
            openModal('#rpf-qard-modal');
        });

        $(document).on('click', '.rpf-edit-qard', function () {
            $.post(RPF_VARS.ajax_url, { action: 'rpf_get_qard', id: $(this).data('id'), nonce: RPF_VARS.nonce }, function (res) {
                if (!res.success) return;
                const d = res.data;
                $('#qard-id').val(d.id);
                $('#qard-contact-id').val(d.contact_id);
                $('#qard-amount').val(d.amount);
                if ($('#qard-account-id').length) {
                    $('#qard-account-id').val(d.account_id || '0');
                }
                $('#qard-date').val(d.date);
                $('#qard-due-date').val(d.due_date || '');
                $('#qard-purpose').val(d.purpose || '');
                $('#qard-notes').val(d.notes || '');
                $('#rpf-qard-modal-title').text('Edit Qard Entry');
                openModal('#rpf-qard-modal');
            });
        });

        $(document).on('click', '.rpf-pay-qard', function () {
            const id = $(this).data('id');
            const name = $(this).data('name') || '';
            const bal = $(this).data('balance') || 0;
            $('#rpf-payment-form')[0].reset();
            $('#payment-qard-id').val(id);
            $('#payment-amount').val(bal).attr('max', bal);
            $('#payment-info').text('Recording payment for: ' + name + ' (Remaining: ' + RPF_VARS.currency + ' ' + Number(bal).toFixed(2) + ')');
            openModal('#rpf-payment-modal');
        });

        $(document).on('click', '.rpf-delete-qard', function () {
            confirmDelete('rpf_delete_qard', $(this).data('id'), null);
        });

        $(document).on('click', '.rpf-forgive-qard', function () {
            const id = $(this).data('id');
            Swal.fire({
                title: RPF_VARS.strings.confirm_forgive,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: RPF_VARS.strings.yes_confirm,
                cancelButtonText: RPF_VARS.strings.cancel
            }).then(function (r) {
                if (!r.isConfirmed) return;
                $.post(RPF_VARS.ajax_url, { action: 'rpf_forgive_qard', id: id, nonce: RPF_VARS.nonce }, function (res) {
                    if (res.success) {
                        location.reload();
                    } else {
                        Swal.fire(RPF_VARS.strings.error, res.data, 'error');
                    }
                });
            });
        });

        $(document).on('click', '.rpf-qard-history', function () {
            const id = $(this).data('id');
            const name = $(this).data('name') || '';
            $('#rpf-qard-history-title').text('Payment History — ' + name);
            $('#rpf-qard-history-body').html('<p>' + escapeHtml(RPF_VARS.strings.loading) + '</p>');
            openModal('#rpf-qard-history-modal');

            $.post(RPF_VARS.ajax_url, { action: 'rpf_get_qard_payments', qard_id: id, nonce: RPF_VARS.nonce }, function (res) {
                if (!res.success) return;
                const rows = res.data || [];
                let html = '<table class="wp-list-table widefat fixed striped"><thead><tr><th>Date</th><th>Voucher</th><th>Account</th><th>Description</th><th>Amount</th></tr></thead><tbody>';
                if (rows.length) {
                    rows.forEach(r => {
                        html += '<tr><td>' + escapeHtml(r.date) + '</td><td>' + escapeHtml(r.voucher_no || ('PAY-' + r.id)) + '</td><td>' + escapeHtml(r.account_name || '-') + '</td><td>' + escapeHtml(r.description || '-') + '</td><td><strong>' + escapeHtml(RPF_VARS.currency + ' ' + Number(r.amount).toFixed(2)) + '</strong></td></tr>';
                    });
                } else {
                    html += '<tr><td colspan="5">' + escapeHtml(RPF_VARS.strings.no_data) + '</td></tr>';
                }
                html += '</tbody></table>';
                $('#rpf-qard-history-body').html(html);
            });
        });

        $(document).on('click', '.rpf-qard-pdf', function () {
            const id = $(this).data('id');
            window.open(RPF_VARS.ajax_url + '?action=rpf_download_pdf&doc_type=qard&id=' + encodeURIComponent(id) + '&nonce=' + encodeURIComponent(RPF_VARS.nonce), '_blank');
        });
    }

    // 5. ASSETS MODULE
    if ($('#rpf-assets-table').length) {
        activeDataTables.assets = $('#rpf-assets-table').DataTable({
            processing: true,
            serverSide: true,
            pageLength: 25,
            order: [[0, 'desc']],
            ajax: {
                url: RPF_VARS.ajax_url,
                type: 'POST',
                data: { action: 'rpf_get_assets', nonce: RPF_VARS.nonce }
            },
            columns: [
                { data: 'id' },
                { data: 'category' },
                { data: 'title' },
                { data: 'purchase_date' },
                { data: 'purchase_value' },
                { data: 'current_value' },
                { data: 'is_zakat_applicable' },
                { data: 'status' },
                { data: 'actions', orderable: false, searchable: false }
            ]
        });

        $('#rpf-add-asset-btn').on('click', function () {
            $('#rpf-asset-form')[0].reset();
            $('#asset-id').val('');
            $('#rpf-asset-modal-title').text('Add New Asset');
            openModal('#rpf-asset-modal');
        });

        $(document).on('click', '.edit-asset', function () {
            $.post(RPF_VARS.ajax_url, { action: 'rpf_get_asset_details', id: $(this).data('id'), nonce: RPF_VARS.nonce }, function (res) {
                if (!res.success) return;
                const d = res.data;
                $('#asset-id').val(d.id);
                $('#asset-title').val(d.title);
                $('#asset-category').val(d.category);
                $('#asset-purchase-date').val(d.purchase_date);
                $('#asset-purchase-value').val(d.purchase_value);
                $('#asset-current-value').val(d.current_value);
                $('#asset-depreciation').val(d.depreciation);
                $('#asset-status').val(d.status);
                $('#asset-zakat').prop('checked', d.is_zakat_applicable == 1);
                $('#asset-notes').val(d.notes || '');
                $('#rpf-asset-modal-title').text('Edit Asset');
                openModal('#rpf-asset-modal');
            });
        });

        $(document).on('click', '.delete-asset', function () {
            confirmDelete('rpf_delete_asset', $(this).data('id'), 'assets');
        });
    }

    // 6. INVESTMENTS MODULE
    if ($('#rpf-investments-table').length) {
        activeDataTables.investments = $('#rpf-investments-table').DataTable({
            processing: true,
            serverSide: true,
            pageLength: 25,
            order: [[0, 'desc']],
            ajax: {
                url: RPF_VARS.ajax_url,
                type: 'POST',
                data: { action: 'rpf_get_investments', nonce: RPF_VARS.nonce }
            },
            columns: [
                { data: 'id' },
                { data: 'type' },
                { data: 'title' },
                { data: 'capital_invested' },
                { data: 'current_value' },
                { data: 'roi' },
                { data: 'zakat', orderable: false },
                { data: 'status' },
                { data: 'actions', orderable: false, searchable: false }
            ]
        });

        $('#investment-capital, #investment-current-value').on('input change', function () {
            const cap = parseFloat($('#investment-capital').val()) || 0;
            const cur = parseFloat($('#investment-current-value').val()) || 0;
            if (cap > 0) {
                $('#investment-roi').val((((cur - cap) / cap) * 100).toFixed(2));
            }
        });

        $('#rpf-add-investment-btn').on('click', function () {
            $('#rpf-investment-form')[0].reset();
            $('#investment-id').val('');
            $('#investment-zakat').prop('checked', true);
            $('#rpf-investment-modal-title').text('Add New Investment');
            openModal('#rpf-investment-modal');
        });

        $(document).on('click', '.edit-investment', function () {
            $.post(RPF_VARS.ajax_url, { action: 'rpf_get_investment_details', id: $(this).data('id'), nonce: RPF_VARS.nonce }, function (res) {
                if (!res.success) return;
                const d = res.data;
                $('#investment-id').val(d.id);
                $('#investment-title').val(d.title);
                $('#investment-type').val(d.type);
                $('#investment-contact').val(d.contact_id || '0');
                $('#investment-start-date').val(d.start_date || '');
                $('#investment-capital').val(d.capital_invested);
                $('#investment-current-value').val(d.current_value);
                $('#investment-roi').val(d.roi);
                $('#investment-status').val(d.status);
                $('#investment-zakat').prop('checked', d.is_zakat_applicable == 1);
                $('#investment-notes').val(d.notes || '');
                $('#rpf-investment-modal-title').text('Edit Investment');
                openModal('#rpf-investment-modal');
            });
        });

        $(document).on('click', '.delete-investment', function () {
            confirmDelete('rpf_delete_investment', $(this).data('id'), 'investments');
        });
    }

    // 7. COMMITMENTS MODULE
    if ($('#rpf-commitments-table').length) {
        activeDataTables.commitments = $('#rpf-commitments-table').DataTable({
            processing: true,
            serverSide: true,
            pageLength: 25,
            order: [[5, 'asc']],
            ajax: {
                url: RPF_VARS.ajax_url,
                type: 'POST',
                data: { action: 'rpf_get_commitments', nonce: RPF_VARS.nonce }
            },
            columns: [
                { data: 'id' },
                { data: 'title' },
                { data: 'commitment_type' },
                { data: 'contact_name' },
                { data: 'amount' },
                { data: 'due_date' },
                { data: 'priority' },
                { data: 'status' },
                { data: 'actions', orderable: false, searchable: false }
            ]
        });

        $('#rpf-add-commitment-btn').on('click', function () {
            $('#rpf-commitment-form')[0].reset();
            $('#commitment-id').val('');
            $('#rpf-commitment-modal-title').text('Add New Commitment');
            openModal('#rpf-commitment-modal');
        });

        $(document).on('click', '.edit-commitment', function () {
            $.post(RPF_VARS.ajax_url, { action: 'rpf_get_commitment_details', id: $(this).data('id'), nonce: RPF_VARS.nonce }, function (res) {
                if (!res.success) return;
                const d = res.data;
                $('#commitment-id').val(d.id);
                $('#commitment-title').val(d.title);
                $('#commitment-type').val(d.commitment_type || 'payable');
                $('#commitment-contact').val(d.contact_id || '0');
                $('#commitment-amount').val(d.amount);
                $('#commitment-due-date').val(d.due_date);
                $('#commitment-priority').val(d.priority);
                $('#commitment-status').val(d.status);
                $('#commitment-notes').val(d.notes || '');
                $('#rpf-commitment-modal-title').text('Edit Commitment');
                openModal('#rpf-commitment-modal');
            });
        });

        $(document).on('click', '.fulfill-commitment', function () {
            $.post(RPF_VARS.ajax_url, { action: 'rpf_fulfill_commitment', id: $(this).data('id'), nonce: RPF_VARS.nonce }, function (res) {
                if (res.success && activeDataTables.commitments) {
                    activeDataTables.commitments.ajax.reload(null, false);
                }
            });
        });

        $(document).on('click', '.delete-commitment', function () {
            confirmDelete('rpf_delete_commitment', $(this).data('id'), 'commitments');
        });
    }

    // 8. ZAKAT MODULE
    if ($('#rpf-zakat-table').length) {
        activeDataTables.zakat = $('#rpf-zakat-table').DataTable({
            processing: true,
            serverSide: true,
            pageLength: 25,
            order: [[0, 'desc']],
            ajax: {
                url: RPF_VARS.ajax_url,
                type: 'POST',
                data: { action: 'rpf_get_zakat', nonce: RPF_VARS.nonce }
            },
            columns: [
                { data: 'id' },
                { data: 'fiscal_year' },
                { data: 'calculation_date' },
                { data: 'gross_wealth' },
                { data: 'eligible_liabilities' },
                { data: 'net_wealth' },
                { data: 'nisab_value' },
                { data: 'calculated_zakat' },
                { data: 'status' },
                { data: 'actions', orderable: false, searchable: false }
            ]
        });

        function recalcZakat() {
            const gross = parseFloat($('#zakat-gross-wealth').val()) || 0;
            const liab = parseFloat($('#zakat-liabilities').val()) || 0;
            const net = Math.max(0, gross - liab);
            const nisab = parseFloat($('#zakat-nisab').val()) || 0;
            $('#zakat-net-wealth').val(net.toFixed(2));
            if (net >= nisab && nisab > 0) {
                $('#zakat-calculated').val((net * 0.025).toFixed(2));
            } else {
                $('#zakat-calculated').val('0.00');
            }
        }

        $('#zakat-gross-wealth, #zakat-liabilities, #zakat-nisab').on('input change', recalcZakat);

        $('#zakat-nisab-basis, #zakat-metal-price').on('input change', function () {
            const price = parseFloat($('#zakat-metal-price').val()) || 0;
            const basis = $('#zakat-nisab-basis').val();
            if (price > 0) {
                const grams = (basis === 'gold') ? 87.48 : (basis === 'silver' ? 612.36 : 0);
                if (grams > 0) {
                    $('#zakat-nisab').val((price * grams).toFixed(2));
                    recalcZakat();
                }
            }
        });

        $('#rpf-pull-live-wealth-btn').on('click', function () {
            $.post(RPF_VARS.ajax_url, { action: 'rpf_get_live_wealth', nonce: RPF_VARS.nonce }, function (res) {
                if (!res.success) return;
                const w = res.data;
                $('#zakat-gross-wealth').val(Number(w.gross_zakatable || 0).toFixed(2));
                $('#zakat-liabilities').val(Number(w.eligible_liabilities || 0).toFixed(2));
                if (w.nisab_value > 0 && (parseFloat($('#zakat-nisab').val()) || 0) <= 0) {
                    $('#zakat-nisab').val(Number(w.nisab_value).toFixed(2));
                }
                const info = 'Liquid: ' + RPF_VARS.currency + ' ' + Number(w.liquid_balance).toFixed(2)
                    + ' | Zakatable Assets: ' + RPF_VARS.currency + ' ' + Number(w.zakatable_assets).toFixed(2)
                    + ' | Zakatable Investments: ' + RPF_VARS.currency + ' ' + Number(w.zakatable_investments).toFixed(2)
                    + ' | Qard Receivable: ' + RPF_VARS.currency + ' ' + Number(w.receivable).toFixed(2)
                    + ' | Qard Payable: ' + RPF_VARS.currency + ' ' + Number(w.payable).toFixed(2);
                $('#rpf-live-breakdown').text(info).show();
                recalcZakat();
            });
        });

        $('#rpf-add-zakat-btn').on('click', function () {
            $('#rpf-zakat-form')[0].reset();
            $('#zakat-id').val('');
            $('#rpf-live-breakdown').hide();
            const yr = new Date().getFullYear();
            $('#zakat-fiscal-year').val(yr + '-' + (yr + 1));
            $('#rpf-zakat-modal-title').text('New Zakat Calculation');
            openModal('#rpf-zakat-modal');
        });

        $(document).on('click', '.edit-zakat', function () {
            $.post(RPF_VARS.ajax_url, { action: 'rpf_get_zakat_details', id: $(this).data('id'), nonce: RPF_VARS.nonce }, function (res) {
                if (!res.success) return;
                const d = res.data;
                $('#zakat-id').val(d.id);
                $('#zakat-fiscal-year').val(d.fiscal_year);
                $('#zakat-date').val(d.calculation_date);
                $('#zakat-nisab-basis').val(d.nisab_basis || 'silver');
                $('#zakat-gross-wealth').val(d.gross_wealth);
                $('#zakat-liabilities').val(d.eligible_liabilities);
                $('#zakat-net-wealth').val(d.net_wealth);
                $('#zakat-nisab').val(d.nisab_value);
                $('#zakat-calculated').val(d.calculated_zakat);
                $('#zakat-status').val(d.status);
                $('#zakat-notes').val(d.notes || '');
                $('#rpf-live-breakdown').hide();
                $('#rpf-zakat-modal-title').text('Edit Zakat Record');
                openModal('#rpf-zakat-modal');
            });
        });

        $(document).on('click', '.pay-zakat-btn', function () {
            const id = $(this).data('id');
            const due = $(this).data('due') || 0;
            const yr = $(this).data('year') || '';
            $('#rpf-pay-zakat-form')[0].reset();
            $('#pay-zakat-id').val(id);
            $('#pay-zakat-amount').val(due);
            $('#rpf-pay-zakat-info').text('Zakat Fiscal Year: ' + yr + ' (Remaining Due: ' + RPF_VARS.currency + ' ' + Number(due).toFixed(2) + ')');
            openModal('#rpf-pay-zakat-modal');
        });

        $(document).on('click', '.delete-zakat', function () {
            confirmDelete('rpf_delete_zakat', $(this).data('id'), 'zakat');
        });
    }

    // 9. REPORTS MODULE
    if ($('.rpf-reports-page').length) {
        if ($('#rpf-report-date-range').length && typeof $.fn.daterangepicker === 'function' && typeof moment !== 'undefined') {
            const start = moment().startOf('year');
            const end = moment();

            function setRangeText(s, e) {
                $('#rpf-report-date-range').val(s.format('YYYY-MM-DD') + ' - ' + e.format('YYYY-MM-DD'));
            }

            $('#rpf-report-date-range').daterangepicker({
                startDate: start,
                endDate: end,
                ranges: {
                    'Today': [moment(), moment()],
                    'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                    'This Month': [moment().startOf('month'), moment().endOf('month')],
                    'This Year': [moment().startOf('year'), moment().endOf('year')],
                    'Last Year': [moment().subtract(1, 'year').startOf('year'), moment().subtract(1, 'year').endOf('year')]
                }
            }, setRangeText);
            setRangeText(start, end);
        }

        $('#rpf-report-type').on('change', function () {
            const val = $(this).val();
            $('#rpf-report-date-wrap').toggle(val === 'income_vs_expense');
            $('#rpf-report-contact-wrap').toggle(val === 'contact_ledger');
        });

        $('#rpf-generate-report-btn').on('click', function () {
            const reportType = $('#rpf-report-type').val();
            const dateRange = $('#rpf-report-date-range').val() || '';
            const contactId = $('#rpf-report-contact').val() || 0;

            Swal.fire({ title: RPF_VARS.strings.loading, didOpen: () => Swal.showLoading(), allowOutsideClick: false });

            $.post(RPF_VARS.ajax_url, {
                action: 'rpf_generate_report',
                nonce: RPF_VARS.nonce,
                report_type: reportType,
                date_range: dateRange,
                contact_id: contactId
            }, function (res) {
                Swal.close();
                if (!res.success) {
                    Swal.fire(RPF_VARS.strings.error, res.data, 'error');
                    return;
                }
                $('#rpf-report-content').html(res.data.html);
                const pdfUrl = RPF_VARS.ajax_url
                    + '?action=rpf_download_pdf&doc_type=report'
                    + '&report_type=' + encodeURIComponent(reportType)
                    + '&start_date=' + encodeURIComponent(res.data.start_date || '')
                    + '&end_date=' + encodeURIComponent(res.data.end_date || '')
                    + '&id=' + encodeURIComponent(contactId)
                    + '&nonce=' + encodeURIComponent(RPF_VARS.nonce);
                $('#rpf-download-report-pdf').attr('href', pdfUrl);
                $('#rpf-report-display-area').show();
            });
        });

        $('#rpf-btn-print-report').on('click', function () {
            const html = $('#rpf-report-content').html();
            if (!html) return;
            const win = window.open('', '_blank');
            win.document.write('<html><head><title>Financial Report</title><style>body{font-family:Arial,sans-serif;margin:20px;}table{width:100%;border-collapse:collapse;}th,td{border:1px solid #cbd5e1;padding:8px;text-align:left;}th{background:#f1f5f9;}.num{text-align:right;}</style></head><body>' + html + '</body></html>');
            win.document.close();
            win.focus();
            setTimeout(() => win.print(), 350);
        });
    }
});
