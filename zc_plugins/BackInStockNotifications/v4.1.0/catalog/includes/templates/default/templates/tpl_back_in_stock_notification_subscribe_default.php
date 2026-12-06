<?php

declare(strict_types=1);

/**
 * Back In Stock Notifications Subscription Page Template.
 *
 * Standard Zen Cart template style: plain PHP + zen_draw_* helpers. Replaces
 * the former CeonXHTMLHiTemplate placeholder engine and its
 * inc.html.back_in_stock_notifications.html parts file (parts
 * "BACK_IN_STOCK_NOTIFICATION_FORM", "..._ALREADY_SUBSCRIBED", "..._SUCCESS").
 *
 * Variables supplied by /modules/pages/back_in_stock_notification_subscribe/header_php.php:
 *
 * @var bool   $build_form
 * @var bool   $already_subscribed
 * @var string $product_name
 * @var array  $form_errors
 * @var string $back_in_stock_notification_form_customer_name            pre-escaped
 * @var string $back_in_stock_notification_form_customer_email           pre-escaped
 * @var string $back_in_stock_notification_form_customer_email_confirmation pre-escaped
 * @var string|null $success_message1
 * @var string|null $success_message2
 * @var string|null $unsubscribe_message
 *
 * @package     ceon_back_in_stock_notifications
 * @copyright   Portions Copyright 2003-2026 Zen Cart Development Team
 * @license     https://www.gnu.org/copyleft/gpl.html GNU Public License V2.0
 * @version     $Id: tpl_back_in_stock_notification_subscribe_default.php 2026-08-22 OldNGrey BMH Ver4.0
 */

// Pre-escaped upstream by header_php.php
$name_value = $back_in_stock_notification_form_customer_name ?? '';
$email_value = $back_in_stock_notification_form_customer_email ?? '';
$email_confirmation_value = $back_in_stock_notification_form_customer_email_confirmation ?? '';

$intro_text = sprintf(
    BACK_IN_STOCK_NOTIFICATION_TEXT_FORM_INTRO,
    htmlentities($product_name, ENT_COMPAT, CHARSET)
);

?>
<div class="centerColumn">
<?php
if ($build_form) {
    // ----- Subscription request form -------------------------------------
    echo '<h1>' . BACK_IN_STOCK_NOTIFICATION_TEXT_FORM_TITLE . '</h1>';
    echo '<p>' . $intro_text . '</p>';
    echo '<p>' . BACK_IN_STOCK_NOTIFICATION_TEXT_FORM_NOTICE . '</p>';
    if (count($form_errors) > 0) {
        echo '<p class="alert">' . BACK_IN_STOCK_NOTIFICATION_FORM_ERROR_INTRO . '</p>';
    }

    echo zen_draw_form(
        'back_in_stock_notification',
        zen_href_link(
            FILENAME_BACK_IN_STOCK_NOTIFICATION_SUBSCRIBE,
            zen_get_all_get_params(['number_of_uploads']),
            $request_type
        ),
        'post'
    );
?>
    <fieldset>
        <legend><?= BACK_IN_STOCK_NOTIFICATION_TEXT_FORM_TITLE ?></legend>

<?php if (isset($form_errors['name'])) { ?>
        <br class="clearBoth"><p class="alert"><?= $form_errors['name'] ?></p>
<?php } ?>
        <label class="inputLabel" for="name"><?= BACK_IN_STOCK_NOTIFICATION_TEXT_FORM_ENTRY_NAME ?>:</label>
        <input type="text" size="25" maxlength="64" name="name" id="name" autocomplete="name" value="<?= $name_value ?>">

        <br class="clearBoth">

<?php if (isset($form_errors['email'])) { ?>
        <br class="clearBoth"><p class="alert"><?= $form_errors['email'] ?></p>
<?php } ?>
        <label class="inputLabel" for="email"><?= BACK_IN_STOCK_NOTIFICATION_TEXT_FORM_ENTRY_EMAIL ?>:</label>
        <input type="text" size="35" maxlength="96" name="email" id="email" autocomplete="email" value="<?= $email_value ?>">

        <br class="clearBoth">

<?php if (isset($form_errors['cofnospam'])) { ?>
        <br class="clearBoth"><p class="alert"><?= $form_errors['cofnospam'] ?></p>
<?php } ?>
        <label class="inputLabel" for="email_confirmation"><?= BACK_IN_STOCK_NOTIFICATION_TEXT_FORM_ENTRY_CONFIRM_EMAIL ?>:</label>
        <input type="text" size="35" maxlength="96" name="cofnospam" id="email_confirmation" autocomplete="email" value="<?= $email_confirmation_value ?>">
        <p class="alert bisn-email-mismatch" role="status" aria-live="polite"><?= BACK_IN_STOCK_NOTIFICATION_FORM_ERROR_EMAIL_CONFIRMATION_DOESNT_MATCH ?></p>

        <br class="clearBoth">

<?php if (isset($form_errors['captcha'])) { ?>
        <br class="clearBoth"><p class="alert"><?= $form_errors['captcha'] ?></p>
<?php }
// Google reCaptcha: https://github.com/torvista/Zen_Cart-Google_reCAPTCHA
if (defined('GOOGLE_RECAPTCHA_BISN_SUBSCRIBE') && GOOGLE_RECAPTCHA_BISN_SUBSCRIBE === 'true') {
    echo recaptcha_get_html(false, 'light', 'normal', 'margin:5px');
} else {
    echo '<!-- Google reCaptcha: not used/enabled -->';
}
?>
    </fieldset>
    <div class="buttonRow forward"><?= zen_image_submit(BUTTON_IMAGE_NOTIFY_ME, BUTTON_NOTIFY_ME_ALT, 'name="notify_me" id="bisn_notify_submit"') ?></div>
    <input type="hidden" name="notify_me" value="true">
    <?= '</form>' ?>
<?php
    require dirname(__DIR__, 3) . '/modules/plugin_bisn_email_confirm_check.php';
?>

<?php
} elseif ($already_subscribed) {
    // ----- Already subscribed message ------------------------------------
    $continue_button = '<a href="' . zen_href_link(
        zen_get_info_page((int)$_GET['products_id']),
        zen_get_all_get_params(['number_of_uploads']),
        $request_type
    ) . '">' . zen_image_button(BUTTON_IMAGE_CONTINUE, BUTTON_CONTINUE_ALT) . '</a>';
?>
    <h1><?= BACK_IN_STOCK_NOTIFICATION_ALREADY_SUBSCRIBED_TITLE ?></h1>
    <p><?= sprintf(BACK_IN_STOCK_NOTIFICATION_ALREADY_SUBSCRIBED_MESSAGE, htmlentities($product_name, ENT_COMPAT, CHARSET)) ?></p>
    <div class="buttonRow forward"><?= $continue_button ?></div>

<?php
} else {
    // ----- Success message -------------------------------------------------
    $continue_button = '<a href="' . zen_href_link(
        zen_get_info_page((int)$_GET['products_id']),
        zen_get_all_get_params(['number_of_uploads']),
        $request_type
    ) . '">' . zen_image_button(BUTTON_IMAGE_CONTINUE, BUTTON_CONTINUE_ALT) . '</a>';
?>
    <h1><?= BACK_IN_STOCK_NOTIFICATION_SUCCESS_TITLE ?></h1>
    <p><?= $success_message1 ?></p>
    <p><?= $success_message2 ?></p>
    <p><?= $unsubscribe_message ?></p>
    <div class="buttonRow forward"><?= $continue_button ?></div>
<?php
}
?>
</div>
