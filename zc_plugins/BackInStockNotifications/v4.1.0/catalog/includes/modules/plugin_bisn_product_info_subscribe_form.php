<?php

declare(strict_types=1);
/**
 * Back In Stock Notifications subscribe form, rendered on the product info page.
 *
 * Standard Zen Cart template style: plain PHP + zen_draw_* helpers. Replaces the
 * former CeonXHTMLHiTemplate placeholder engine and its
 * inc.html.back_in_stock_notifications.html parts file (part
 * "PRODUCT_INFO_BACK_IN_STOCK_NOTIFICATION_FORM").
 *
 * Markup (ids/classes/anchor) is preserved so existing CSS and the
 * #back_in_stock_notification_form anchor keep working.
 *
 * Included from zcObserverBisnSoldOutLink on NOTIFY_MAIN_TEMPLATE_VARS_END_*;
 * all variables below arrive from global / method scope:
 *
 * @var bool   $back_in_stock_notification_build_form
 * @var string $products_name
 * @var string $request_type
 * @var string $back_in_stock_notification_form_customer_name            pre-escaped
 * @var string $back_in_stock_notification_form_customer_email           pre-escaped
 * @var string $back_in_stock_notification_form_customer_email_confirmation pre-escaped
 *
 * @package     ceon_back_in_stock_notifications
 * @copyright   Portions Copyright 2003-2026 Zen Cart Development Team
 * @license     https://www.gnu.org/copyleft/gpl.html GNU Public License V2.0
 * @version     $Id: plugin_bisn_product_info_subscribe_form.php 2026-08-22 OldNGrey BMH Ver4.0
 */

if (empty($back_in_stock_notification_build_form)) {
    return;
}

// Pre-escaped upstream by zcObserverBackInStockNotificationsProductInfo
$name_value = $back_in_stock_notification_form_customer_name ?? '';
$email_value = $back_in_stock_notification_form_customer_email ?? '';
$email_confirmation_value = $back_in_stock_notification_form_customer_email_confirmation ?? '';

$intro_text = sprintf(
    BACK_IN_STOCK_NOTIFICATION_TEXT_FORM_INTRO,
    htmlentities($products_name, ENT_COMPAT, CHARSET)
);

echo zen_draw_form(
    'back_in_stock_notification',
    zen_href_link(
        FILENAME_BACK_IN_STOCK_NOTIFICATION_SUBSCRIBE,
        zen_get_all_get_params(),
        $request_type
    ),
    'POST'
);
?>
<a id="back_in_stock_notification_form"></a>
<fieldset>
    <legend><?= BACK_IN_STOCK_NOTIFICATION_TEXT_FORM_TITLE ?></legend>
    <p><?= $intro_text ?></p>
    <p><?= BACK_IN_STOCK_NOTIFICATION_TEXT_FORM_NOTICE ?></p>

    <label class="inputLabel" for="name"><?= BACK_IN_STOCK_NOTIFICATION_TEXT_FORM_ENTRY_NAME ?>:</label>
    <input type="text" size="25" minlength="5" maxlength="64" name="name" id="name" autocomplete="name" required value="<?= $name_value ?>">
    <br class="clearBoth">

    <label class="inputLabel" for="email"><?= BACK_IN_STOCK_NOTIFICATION_TEXT_FORM_ENTRY_EMAIL ?>:</label>
    <input type="email" size="35" maxlength="96" name="email" id="email" autocomplete="email" required value="<?= $email_value ?>">
    <br class="clearBoth">

    <label class="inputLabel" for="email_confirmation"><?= BACK_IN_STOCK_NOTIFICATION_TEXT_FORM_ENTRY_CONFIRM_EMAIL ?>:</label>
    <input type="email" size="35" maxlength="96" name="cofnospam" id="email_confirmation" autocomplete="email" required value="<?= $email_confirmation_value ?>">
    <p class="alert bisn-email-mismatch" role="status" aria-live="polite"><?= BACK_IN_STOCK_NOTIFICATION_FORM_ERROR_EMAIL_CONFIRMATION_DOESNT_MATCH ?></p>
    <br class="clearBoth">

<?php
// Google reCaptcha: https://github.com/torvista/Zen_Cart-Google_reCAPTCHA
if (defined('GOOGLE_RECAPTCHA_BISN_SUBSCRIBE') && GOOGLE_RECAPTCHA_BISN_SUBSCRIBE === 'true') {
    echo recaptcha_get_html(false, 'light', 'normal', 'margin:5px');
} else {
    echo '<!-- Google reCaptcha: not used/enabled -->';
}
?>
    <div class="buttonRow forward"><?= zen_image_submit(BUTTON_IMAGE_NOTIFY_ME, BUTTON_NOTIFY_ME_ALT, 'name="notify_me" id="bisn_notify_submit"') ?></div>
    <input type="hidden" name="notify_me" value="true">
</fieldset>
<?= '</form>' ?>
<?php require __DIR__ . '/plugin_bisn_email_confirm_check.php'; ?>
