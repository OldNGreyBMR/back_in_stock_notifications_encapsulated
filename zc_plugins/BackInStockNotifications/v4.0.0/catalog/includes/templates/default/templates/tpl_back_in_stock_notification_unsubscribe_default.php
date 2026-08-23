<?php

declare(strict_types=1);

/**
 * Back In Stock Notification Unsubscribe Page Template.
 *
 * Standard Zen Cart template style: plain PHP + zen_draw_* helpers. Replaces
 * the former CeonXHTMLHiTemplate placeholder engine and its
 * inc.html.back_in_stock_notifications.html parts file (parts
 * "BACK_IN_STOCK_NOTIFICATION_UNSUBSCRIBE_FORM", "..._UNSUBSCRIBE_MESSAGE").
 *
 * Variables supplied by /modules/pages/back_in_stock_notification_unsubscribe/header_php.php:
 *
 * @var string $action
 * @var string $product_name
 * @var int    $back_in_stock_notification_id
 * @var string $back_in_stock_notification_code
 * @var string $back_in_stock_notification_unsubscribe_title
 * @var string $back_in_stock_notification_unsubscribe_message
 *
 * @package     ceon_back_in_stock_notifications
 * @copyright   Portions Copyright 2003-2026 Zen Cart Development Team
 * @license     https://www.gnu.org/copyleft/gpl.html GNU Public License V2.0
 * @version     $Id: tpl_back_in_stock_notification_unsubscribe_default.php 2026-08-22 OldNGrey BMH Ver4.0
 */

?>
<div class="centerColumn">

    <h1 id="accountDefaultHeading"><?= BACK_IN_STOCK_NOTIFICATION_UNSUBSCRIBE_HEADING_TITLE ?></h1>
<?php
if ($action == 'display_details') {
    // ----- Unsubscribe confirmation form ---------------------------------
    echo zen_draw_form(
        'back_in_stock_notification',
        zen_href_link(FILENAME_BACK_IN_STOCK_NOTIFICATION_UNSUBSCRIBE, '', $request_type),
        'post'
    );
?>
    <p><?= sprintf(
        BACK_IN_STOCK_NOTIFICATION_UNSUBSCRIBE_TEXT_FORM_MESSAGE,
        htmlentities($product_name, ENT_COMPAT, CHARSET),
        htmlentities(BUTTON_UNSUBSCRIBE, ENT_COMPAT, CHARSET)
    ) ?></p>

    <div class="buttonRow back"><a href="<?= zen_href_link(FILENAME_DEFAULT, '', $request_type) ?>"><?= zen_image_button(BUTTON_IMAGE_BACK, BUTTON_BACK_ALT) ?></a></div>
    <div class="buttonRow forward"><?= zen_image_submit(BUTTON_IMAGE_UNSUBSCRIBE, BUTTON_UNSUBSCRIBE, 'name="confirm"') ?></div>

    <input type="hidden" name="id" value="<?= (int)$back_in_stock_notification_id ?>">
    <input type="hidden" name="code" value="<?= htmlspecialchars($back_in_stock_notification_code, ENT_COMPAT, CHARSET) ?>">
    <?= '</form>' ?>

<?php
} else {
    // ----- Result message --------------------------------------------------
?>
    <h1><?= $back_in_stock_notification_unsubscribe_title ?></h1>
    <p><?= $back_in_stock_notification_unsubscribe_message ?></p>
    <div class="buttonRow forward"><a href="<?= zen_href_link(FILENAME_DEFAULT, zen_get_all_get_params(), $request_type) ?>"><?= zen_image_button(BUTTON_IMAGE_CONTINUE, BUTTON_CONTINUE_ALT) ?></a></div>
<?php
}
?>
</div>
