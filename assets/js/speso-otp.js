/* global spesoOTP */
jQuery(function ($) {
    'use strict';

    var phone = '';

    $('#speso_send_otp_btn').on('click', function () {
        phone = $('#speso_otp_phone').val().trim();
        if (!phone) {
            showMsg('error', 'Please enter your mobile number.');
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
                showMsg('error', res.data ? res.data.message : 'Failed to send OTP.');
            }
        }).fail(function () {
            $btn.prop('disabled', false).text(spesoOTP.i18n.sendOtp);
            showMsg('error', 'Network error. Please try again.');
        });
    });

    $('#speso_verify_otp_btn').on('click', function () {
        var otp = $('#speso_otp_code').val().trim();
        if (!otp) {
            showMsg('error', 'Please enter the OTP code.');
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
                showMsg('success', 'Login successful! Redirecting…');
                window.location.href = res.data.redirect;
            } else {
                showMsg('error', res.data ? res.data.message : 'Invalid OTP. Please try again.');
            }
        }).fail(function () {
            $btn.prop('disabled', false).text(spesoOTP.i18n.login);
            showMsg('error', 'Network error. Please try again.');
        });
    });

    function showMsg(type, msg) {
        var cls = type === 'success' ? 'woocommerce-message' : 'woocommerce-error';
        $('#speso-otp-message').html('<div class="' + cls + '">' + msg + '</div>');
    }
    function clearMsg() { $('#speso-otp-message').empty(); }
});
