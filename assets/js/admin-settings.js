jQuery(document).ready(function ($) {
    'use strict';

    // Tab switching
    $('.rpf-tab-link').on('click', function () {
        const tabId = $(this).data('tab');
        $('.rpf-tab-link').removeClass('active');
        $('.rpf-tab-content').removeClass('active');
        $(this).addClass('active');
        $('#tab-' + tabId).addClass('active');
        $('.rpf-settings-submit-bar').toggle(tabId !== 'about');
    });

    // Optional Legacy Royal My Finance Import
    $('#rpf-import-rmf-btn').on('click', function () {
        Swal.fire({
            title: RPF_VARS.strings.confirm_import,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: RPF_VARS.strings.yes_confirm,
            cancelButtonText: RPF_VARS.strings.cancel
        }).then(function (result) {
            if (!result.isConfirmed) return;
            Swal.fire({ title: RPF_VARS.strings.processing, didOpen: () => Swal.showLoading(), allowOutsideClick: false });
            $.post(RPF_VARS.ajax_url, {
                action: 'rpf_import_from_rmf',
                nonce: RPF_VARS.nonce
            }, function (res) {
                if (res.success) {
                    Swal.fire(RPF_VARS.strings.success, res.data, 'success');
                } else {
                    Swal.fire(RPF_VARS.strings.error, res.data || RPF_VARS.strings.error, 'error');
                }
            });
        });
    });
});
