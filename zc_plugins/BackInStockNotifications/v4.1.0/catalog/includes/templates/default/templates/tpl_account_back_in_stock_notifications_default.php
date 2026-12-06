<?php

declare(strict_types=1);

/**
 * Account - Back In Stock Notifications Page Template.
 *
 * Standard Zen Cart template style: plain PHP + zen_draw_* helpers. Replaces
 * the former CeonXHTMLHiTemplate placeholder engine and its
 * inc.html.back_in_stock_notifications.html parts file (parts
 * "ACCOUNT_BACK_IN_STOCK_NOTIFICATIONS", "..._TABLE", "..._ITEM1/ITEM2").
 *
 * Variables supplied by /modules/pages/account_back_in_stock_notifications/header_php.php:
 *
 * @var string|null $intro1
 * @var string|null $intro_none_selected
 * @var string|null $intro_success
 * @var string|null $intro_unsubscribed_products
 * @var string|null $intro_instructions
 * @var array  $subscribed_notification_lists
 *
 * @package     ceon_back_in_stock_notifications
 *  * @copyright   Portions Copyright 2003-2026 Zen Cart Development Team
  * @license     https://www.gnu.org/copyleft/gpl.html GNU Public License V2.0
   * @version     $Id: tpl_account_back_in_stock_notifications_default.php 2026-08-22 OldNGrey BMH Ver4.0
 */

?>
<div class="centerColumn">

    <h1 id="accountDefaultHeading"><?= ACCOUNT_BACK_IN_STOCK_NOTIFICATIONS_HEADING_TITLE ?></h1>
<?php
echo zen_draw_form(
    'back_in_stock_notifications',
    zen_href_link(FILENAME_ACCOUNT_BACK_IN_STOCK_NOTIFICATIONS, zen_get_all_get_params(), 'SSL'),
    'post'
);

if (isset($intro1)) {
    echo '<p>' . $intro1 . '</p>';
}
if (isset($intro_none_selected)) {
    echo '<p class="FormError">' . $intro_none_selected . '</p>';
}
if (isset($intro_success)) {
    echo '<p>' . $intro_success . '</p>';
}
if (isset($intro_unsubscribed_products)) {
    echo '<p>' . $intro_unsubscribed_products . '</p>';
}
if (isset($intro_instructions)) {
    echo '<p>' . $intro_instructions . '</p>';
}

$row_class = [
    'AccountBackInStockNotificationsListing AccountBackInStockNotificationsListingCellRow1',
    'AccountBackInStockNotificationsListing AccountBackInStockNotificationsListingCellRow2',
];
?>
    <fieldset>
        <legend><?= ACCOUNT_BACK_IN_STOCK_NOTIFICATIONS_OVERVIEW_TITLE ?></legend>
<?php
if (count($subscribed_notification_lists) === 0) {
    echo ACCOUNT_BACK_IN_STOCK_NOTIFICATIONS_NOT_SUBSCRIBED;
} else {
?>
        <table style="width:100%">
            <tr>
                <th class="AccountBackInStockNotificationsListing"><?= ACCOUNT_BACK_IN_STOCK_NOTIFICATIONS_TABLE_HEADER_SUBSCRIBED ?></th>
                <th class="AccountBackInStockNotificationsListing"><?= ACCOUNT_BACK_IN_STOCK_NOTIFICATIONS_TABLE_HEADER_PRODUCT ?></th>
                <th class="AccountBackInStockNotificationsListing"><?= ACCOUNT_BACK_IN_STOCK_NOTIFICATIONS_TABLE_HEADER_DATE_SUBSCRIBED ?></th>
            </tr>
<?php
    foreach ($subscribed_notification_lists as $i => $subscription) {
        $class = $row_class[$i % 2];
        $product_page = zen_get_info_page((int)$subscription['product_id']);
        $product_link = zen_href_link($product_page, 'products_id=' . (int)$subscription['product_id'], $request_type);
        // Pre-escaped upstream by header_php.php
        $product_display_name = htmlentities($subscription['product_name'], ENT_COMPAT, CHARSET);
        $date_subscribed = zen_date_long($subscription['date']);
?>
            <tr>
                <td class="<?= $class ?>"><input type="checkbox" name="stay_subscribed_to[]" value="<?= (int)$subscription['id'] ?>" checked="checked"></td>
                <td class="<?= $class ?>"><a href="<?= $product_link ?>" target="_blank"><?= $product_display_name ?></a></td>
                <td class="<?= $class ?>"><?= $date_subscribed ?></td>
            </tr>
<?php
    }
?>
        </table>
<?php
}
?>
    </fieldset>

    <div class="buttonRow back"><a href="<?= zen_href_link(FILENAME_ACCOUNT, '', 'SSL') ?>"><?= zen_image_button(BUTTON_IMAGE_BACK, BUTTON_BACK_ALT) ?></a></div>
    <?php if (count($subscribed_notification_lists) > 0) { ?><div class="buttonRow forward"><?= zen_image_submit(BUTTON_IMAGE_UPDATE, BUTTON_UPDATE_ALT) ?></div><?php } ?>
    <input type="hidden" name="submit" value="submitted">
    <?= '</form>' ?>
</div>
