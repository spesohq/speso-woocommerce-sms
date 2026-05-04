/* global spesoAdmin, Chart, jQuery */
(function ($) {
    'use strict';

    // ── Chart.js dashboard chart ───────────────────────────────────────
    window.spesoInitChart = function (labels, data) {
        var canvas = document.getElementById('speso-activity-chart');
        if (!canvas) return;

        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'SMS Sent',
                    data: data,
                    backgroundColor: 'rgba(0, 115, 170, 0.7)',
                    borderColor: '#0073aa',
                    borderWidth: 1,
                    borderRadius: 4,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1 },
                        grid: { color: '#f0f0f0' }
                    },
                    x: { grid: { display: false } }
                }
            }
        });
    };

    // ── Type distribution donut ────────────────────────────────────────
    window.spesoInitDonut = function (labels, data) {
        var canvas = document.getElementById('speso-type-chart');
        if (!canvas) return;

        new Chart(canvas, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: data,
                    backgroundColor: [
                        '#0073aa', '#28a745', '#ffc107', '#dc3545', '#6c757d', '#17a2b8'
                    ],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { font: { size: 11 } } }
                }
            }
        });
    };

    // ── Character counter ──────────────────────────────────────────────
    function updateCharCounter($textarea) {
        var count   = $textarea.val().length;
        var sms     = Math.ceil(count / 160) || 1;
        var $counter = $textarea.closest('.speso-form-row').find('.speso-char-counter');

        $counter.text(count + ' chars / ' + sms + ' SMS');
        $counter.removeClass('warning danger');
        if (count > 320) $counter.addClass('danger');
        else if (count > 160) $counter.addClass('warning');
    }

    $(document).on('input', '#speso-bulk-message', function () {
        updateCharCounter($(this));
    });

    // ── Placeholder chips ──────────────────────────────────────────────
    $(document).on('click', '.speso-placeholder-chip', function () {
        var placeholder = $(this).data('placeholder');
        var $target     = $(this).closest('.speso-form-row').find('textarea');
        if (!$target.length) return;

        var pos = $target[0].selectionStart;
        var val = $target.val();
        $target.val(val.substring(0, pos) + placeholder + val.substring(pos));
        $target[0].selectionStart = $target[0].selectionEnd = pos + placeholder.length;
        $target.trigger('input').focus();
    });

    // ── Refresh balance ────────────────────────────────────────────────
    $(document).on('click', '#speso-refresh-balance', function () {
        var $btn = $(this);
        $btn.prop('disabled', true).text('Refreshing...');

        $.post(spesoAdmin.ajaxUrl, {
            action: 'speso_refresh_balance',
            nonce:  spesoAdmin.nonce
        }, function (res) {
            $btn.prop('disabled', false).text('↻ Refresh');
            if (res.success && res.data && res.data.data) {
                var bal = res.data.data.balance;
                if (bal !== undefined) {
                    $('#speso-balance-value').text(parseFloat(bal).toFixed(4));
                }
            } else {
                alert('Could not fetch balance. Check your API key.');
            }
        });
    });

    // ── Select all customers ───────────────────────────────────────────
    $(document).on('click', '#speso-select-all', function () {
        var $items = $('.speso-recipient-item input[type="checkbox"]');
        var checked = $(this).prop('checked');
        $items.prop('checked', checked);
        updateRecipientsTextarea();
    });

    $(document).on('change', '.speso-recipient-item input[type="checkbox"]', function () {
        updateRecipientsTextarea();
    });

    function updateRecipientsTextarea() {
        var phones = [];
        $('.speso-recipient-item input[type="checkbox"]:checked').each(function () {
            phones.push($(this).val());
        });
        $('#speso-recipients-hidden').val(phones.join('\n'));
        $('#speso-selected-count').text(phones.length + ' selected');
    }

    // ── Load customers for bulk ────────────────────────────────────────
    if ($('#speso-customer-list').length) {
        $.post(spesoAdmin.ajaxUrl, {
            action: 'speso_get_customers',
            nonce:  spesoAdmin.nonce
        }, function (res) {
            if (!res.success) return;
            var $list = $('#speso-customer-list').empty();
            if (!res.data.length) {
                $list.html('<p style="padding:8px; color:#777; font-size:13px;">No customers with phone numbers found.</p>');
                return;
            }
            $.each(res.data, function (i, c) {
                $list.append(
                    '<div class="speso-recipient-item">' +
                    '<input type="checkbox" value="' + escHtml(c.phone) + '" id="cust-' + i + '">' +
                    '<label for="cust-' + i + '">' + escHtml(c.name) + ' <span style="color:#999">(' + escHtml(c.phone) + ')</span></label>' +
                    '</div>'
                );
            });
        });
    }

    function escHtml(str) {
        return String(str).replace(/[&<>"']/g, function (m) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
        });
    }

    // ── Manual phone entry for bulk ────────────────────────────────────
    $(document).on('input', '#speso-manual-phones', function () {
        var lines = $(this).val().split('\n').map(function (l) { return l.trim(); }).filter(Boolean);
        $('#speso-recipients-hidden').val(lines.join('\n'));
        $('#speso-selected-count').text(lines.length + ' entered');
    });

    // ── Settings: toggle template sections ────────────────────────────
    $(document).on('change', '.speso-status-toggle', function () {
        var status = $(this).data('status');
        var $section = $('#template-' + status);
        if ($section.length) {
            $section.toggle(this.checked);
        }
    });

    // Trigger on load
    $('.speso-status-toggle').trigger('change');

})(jQuery);
