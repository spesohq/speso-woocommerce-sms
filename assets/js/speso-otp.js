/* global spesoOTP */
jQuery(function ($) {
    'use strict';

    var phone = '';

    $('#speso_send_otp_btn').on('click', function () {
        phone = $('#speso_otp_phone').val().trim();
        if (!phone) {
            showMsg('error', spesoOTP.i18n.needPhone);
            return;
        }

        var $btn = $(this);
        $btn.prop('disabled', true).text(spesoOTP.i18n.sending);
        clearMsg();

        $.post(spesoOTP.ajaxUrl, {
            action: 'speso_send_otp',
            nonce: spesoOTP.nonce,
            phone: phone
        }, function (res) {
            $btn.prop('disabled', false).text(spesoOTP.i18n.sendOtp);
            if (res.success) {
                showMsg('success', res.data.message);
                $('#speso-otp-code-row').slideDown();
            } else {
                showMsg('error', res.data ? res.data.message : spesoOTP.i18n.failed);
            }
        }).fail(function () {
            $btn.prop('disabled', false).text(spesoOTP.i18n.sendOtp);
            showMsg('error', spesoOTP.i18n.failed);
        });
    });

    $('#speso_verify_otp_btn').on('click', function () {
        var otp = $('#speso_otp_code').val().trim();
        if (!otp) {
            showMsg('error', spesoOTP.i18n.needCode);
            return;
        }

        var $btn = $(this);
        $btn.prop('disabled', true).text(spesoOTP.i18n.verifying);

        $.post(spesoOTP.ajaxUrl, {
            action: 'speso_verify_otp',
            nonce: spesoOTP.nonce,
            phone: phone,
            otp: otp
        }, function (res) {
            $btn.prop('disabled', false).text(spesoOTP.i18n.login);
            if (res.success) {
                showMsg('success', spesoOTP.i18n.success);
                window.location.href = res.data.redirect;
            } else {
                showMsg('error', res.data ? res.data.message : spesoOTP.i18n.failed);
            }
        }).fail(function () {
            $btn.prop('disabled', false).text(spesoOTP.i18n.login);
            showMsg('error', spesoOTP.i18n.failed);
        });
    });

    function showMsg(type, msg) {
        var cls = type === 'success' ? 'woocommerce-message' : 'woocommerce-error';
        $('#speso-otp-message').empty().append($('<div>').addClass(cls).text(msg));
    }
    function clearMsg() { $('#speso-otp-message').empty(); }
});
