/* global spesoAdmin */
jQuery(function ($) {
    'use strict';

    // ── Balance Display ───────────────────────────────────────────
    function loadBalance() {
        $('#speso-balance-value').text('...');
        return $.post(spesoAdmin.ajaxUrl, {
            action: 'speso_get_balance',
            nonce: spesoAdmin.nonce
        }, function (res) {
            if (res.success) {
                $('#speso-balance-value').text('GHS ' + parseFloat(res.data.balance).toFixed(2));
            } else {
                $('#speso-balance-value').text('—');
            }
        });
    }

    loadBalance();
    $('.speso-refresh-balance').on('click', loadBalance);
    $('.speso-refresh-balance-page').on('click', function () {
        $(this).prop('disabled', true);
        loadBalance().always(function () { window.location.reload(); });
    });

    // ── API Test Connection ───────────────────────────────────────
    $('#speso-test-api').on('click', function () {
        var $btn = $(this);
        var $result = $('#speso-test-result');
        $btn.prop('disabled', true).text('Testing…');
        $result.removeClass('success error').text('');

        $.post(spesoAdmin.ajaxUrl, {
            action: 'speso_test_connection',
            nonce: spesoAdmin.nonce
        }, function (res) {
            $btn.prop('disabled', false).text('Test Connection');
            if (res.success) {
                $result.addClass('success').text('✓ ' + res.data.message);
            } else {
                $result.addClass('error').text('✗ ' + (res.data ? res.data.message : 'Connection failed.'));
            }
        }).fail(function () {
            $btn.prop('disabled', false).text('Test Connection');
            $result.addClass('error').text('✗ Request failed. Check your network.');
        });
    });

    // ── Bulk SMS: Character Counter ───────────────────────────────
    var $msgArea = $('#speso_bulk_message');
    if ($msgArea.length) {
        function updateCharCount() {
            var len = $msgArea.val().length;
            var sms = Math.ceil(len / 160) || 1;
            $('#speso-char-count').text(len);
            $('#speso-sms-count').text(sms);
            if (len > 160) {
                $('#speso-char-count').css('color', '#ef4444');
            } else {
                $('#speso-char-count').css('color', '');
            }
        }
        $msgArea.on('input', updateCharCount);
        updateCharCount();
    }

    // ── Bulk SMS: Load Customers ──────────────────────────────────
    var selectedCustomers = {};

    $('#speso-load-customers').on('click', function () {
        var $btn = $(this);
        var search = $('#speso-customer-search').val();
        $btn.prop('disabled', true).text('Loading…');
        var $list = $('#speso-customer-list');
        $list.html('<p style="padding:12px;color:#9ca3af">Loading…</p>');

        $.post(spesoAdmin.ajaxUrl, {
            action: 'speso_get_customers',
            nonce: spesoAdmin.nonce,
            search: search
        }, function (res) {
            $btn.prop('disabled', false).text('Load Customers');
            if (!res.success || !res.data.length) {
                $list.html('<p style="padding:12px;color:#9ca3af">' + spesoAdmin.i18n.noCustomers + '</p>');
                return;
            }
            var html = '';
            res.data.forEach(function (c) {
                var checked = selectedCustomers[c.id] ? 'checked' : '';
                html += '<label class="speso-customer-item">' +
                    '<input type="checkbox" name="speso_recipients[]" value="' + c.id + '" ' + checked + ' data-id="' + c.id + '" /> ' +
                    '<span><strong>' + escHtml(c.name) + '</strong><br>' +
                    '<span class="speso-customer-phone">' + escHtml(c.phone) + ' · ' + escHtml(c.email) + '</span></span>' +
                    '</label>';
            });
            $list.html(html);
            updateSelectedCount();
        });
    });

    $(document).on('change', '.speso-customer-item input[type=checkbox]', function () {
        var id = $(this).data('id');
        if ($(this).is(':checked')) {
            selectedCustomers[id] = true;
        } else {
            delete selectedCustomers[id];
        }
        updateSelectedCount();
    });

    $('#speso-select-all').on('click', function () {
        var $checkboxes = $('.speso-customer-item input[type=checkbox]');
        var anyUnchecked = $checkboxes.filter(':not(:checked)').length > 0;
        $checkboxes.each(function () {
            $(this).prop('checked', anyUnchecked);
            var id = $(this).data('id');
            if (anyUnchecked) {
                selectedCustomers[id] = true;
            } else {
                delete selectedCustomers[id];
            }
        });
        updateSelectedCount();
    });

    function updateSelectedCount() {
        var count = Object.keys(selectedCustomers).length + countCustomPhones();
        if (count > 0) {
            $('#speso-recipient-summary').show();
            $('#speso-selected-count').text(count);
        } else {
            $('#speso-recipient-summary').hide();
        }
    }

    function countCustomPhones() {
        var val = $('#speso_custom_phones').val().trim();
        if (!val) return 0;
        return val.split('\n').filter(function (l) { return l.trim(); }).length;
    }

    $('#speso_custom_phones').on('input', updateSelectedCount);

    // ── Settings: Template char counters ─────────────────────────
    $('.speso-tpl-textarea').each(function () {
        var $ta = $(this);
        var $counter = $ta.next('.speso-tpl-counter').find('.speso-tpl-count');
        function update() { $counter.text($ta.val().length); }
        $ta.on('input', update);
        update();
    });

    // ── Helpers ───────────────────────────────────────────────────
    function escHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // ── Schedule Toggle ───────────────────────────────────────────
    $('#speso-schedule-toggle').on('change', function () {
        var $fields = $('#speso-schedule-fields');
        var $btn    = $('#speso-send-bulk-btn');
        var $label  = $('#speso-btn-label');

        if ( $(this).is(':checked') ) {
            $fields.slideDown(200);
            $btn.addClass('speso-send-btn-scheduled');
            $label.text('Schedule SMS');
            if ( !$('#speso_scheduled_at').val() ) {
                $('#speso_scheduled_at').val( $('#speso_scheduled_at').attr('min') );
            }
        } else {
            $fields.slideUp(200);
            $btn.removeClass('speso-send-btn-scheduled');
            $label.text('Send Now');
            $('#speso_scheduled_at').val('');
        }
    });

    // Customers ticked in an earlier search are no longer in the list, so add them back.
    $('#speso-bulk-form').on('submit', function () {
        var $form = $(this);
        Object.keys(selectedCustomers).forEach(function (id) {
            if (!$form.find('.speso-customer-item input[value="' + id + '"]').length) {
                $('<input type="hidden" name="speso_recipients[]">').val(id).appendTo($form);
            }
        });
        $('#speso-send-bulk-btn').prop('disabled', true);
    });
});
