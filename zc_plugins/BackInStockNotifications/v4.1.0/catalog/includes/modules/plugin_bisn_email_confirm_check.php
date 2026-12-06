<?php

declare(strict_types=1);
/**
 * Live email / confirm-email match check for Back In Stock Notification forms.
 *
 * Disables the Notify Me submit control until both email fields are non-empty
 * and match (case-insensitive). Shows the server-side mismatch string as a
 * real-time hint. Include once after the form markup.
 *
 * @package     ceon_back_in_stock_notifications
 * @copyright   Portions Copyright 2003-2026 Zen Cart Development Team
 * @license     https://www.gnu.org/copyleft/gpl.html GNU Public License V2.0
 */

$bisn_mismatch_msg = defined('BACK_IN_STOCK_NOTIFICATION_FORM_ERROR_EMAIL_CONFIRMATION_DOESNT_MATCH')
    ? BACK_IN_STOCK_NOTIFICATION_FORM_ERROR_EMAIL_CONFIRMATION_DOESNT_MATCH
    : 'The confirmation E-mail Address doesn\'t match!';
?>
<style>
form[name="back_in_stock_notification"] .bisn-email-mismatch { display: none; margin: 0.35em 0 0.75em; }
form[name="back_in_stock_notification"] .bisn-email-mismatch.is-visible { display: block; }
form[name="back_in_stock_notification"] .bisn-submit-disabled,
form[name="back_in_stock_notification"] .bisn-submit-disabled input {
    opacity: 0.45;
    cursor: not-allowed;
    pointer-events: none;
}
</style>
<script>
(function () {
    var mismatchText = <?= json_encode($bisn_mismatch_msg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    function initBisnEmailConfirm(form) {
        if (!form || form.getAttribute('data-bisn-email-check') === '1') {
            return;
        }
        form.setAttribute('data-bisn-email-check', '1');

        var email = form.querySelector('[name="email"]');
        var confirm = form.querySelector('[name="cofnospam"]');
        if (!email || !confirm) {
            return;
        }

        var submitWrap = form.querySelector('.buttonRow.forward') || form;
        var submitControls = form.querySelectorAll('input[type="image"], input[type="submit"], button[type="submit"]');
        var hint = form.querySelector('.bisn-email-mismatch');
        if (!hint) {
            hint = document.createElement('p');
            hint.className = 'alert bisn-email-mismatch';
            hint.setAttribute('role', 'status');
            hint.setAttribute('aria-live', 'polite');
            confirm.insertAdjacentElement('afterend', hint);
        }
        hint.textContent = mismatchText;

        function emailsMatch() {
            var e = (email.value || '').trim().toLowerCase();
            var c = (confirm.value || '').trim().toLowerCase();
            return e !== '' && c !== '' && e === c;
        }

        function confirmHasMismatch() {
            var e = (email.value || '').trim().toLowerCase();
            var c = (confirm.value || '').trim().toLowerCase();
            return c !== '' && e !== c;
        }

        function sync() {
            var ok = emailsMatch();
            var showHint = confirmHasMismatch();

            submitControls.forEach(function (el) {
                el.disabled = !ok;
                if (ok) {
                    el.removeAttribute('aria-disabled');
                } else {
                    el.setAttribute('aria-disabled', 'true');
                }
            });
            submitWrap.classList.toggle('bisn-submit-disabled', !ok);

            hint.classList.toggle('is-visible', showHint);
            confirm.setAttribute('aria-invalid', showHint ? 'true' : 'false');
        }

        ['input', 'change', 'blur', 'keyup', 'paste'].forEach(function (evt) {
            email.addEventListener(evt, sync);
            confirm.addEventListener(evt, sync);
        });

        form.addEventListener('submit', function (e) {
            if (!emailsMatch()) {
                e.preventDefault();
                sync();
                confirm.focus();
            }
        });

        sync();
    }

    function boot() {
        document.querySelectorAll('form[name="back_in_stock_notification"]').forEach(initBisnEmailConfirm);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
</script>
