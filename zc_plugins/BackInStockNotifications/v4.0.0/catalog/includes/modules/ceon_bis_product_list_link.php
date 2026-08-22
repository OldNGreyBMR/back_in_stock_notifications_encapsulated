<?php
declare(strict_types=1);
/**
 * Ceon Back In Stock Notifications common link build for product listing pages.
 *
 * Provides a link to the subscription form from the main product listing
 *
 * @package     ceon_back_in_stock_notifications
 * @author      Conor Kerr <zen-cart.back-in-stock-notifications@dev.ceon.net>
 * @copyright   Copyright 2004-2012 Ceon
 * @copyright   Portions Copyright 2003-2006 Zen Cart Development Team
 * @copyright   Portions Copyright 2003 osCommerce
 * @link        https://dev.ceon.net/web/zen-cart/back-in-stock-notifications
 * @license     http://www.gnu.org/copyleft/gpl.html   GNU Public License V2.0
 * @version     $Id: header_php.php 2024 01 20 torvista
 * @version     $Id: ceon_bis_product_list_link.php 2026-08-19 OldNGrey BMH Ver3.5
 */

// BEGIN CEON BACK IN STOCK NOTIFICATIONS 1 of 1
//echo '<!-- ceon_bis_product_list_link --> ';  //  BMH DEBUG to remove
global $db, $current_page;
//global $p1, $p2; Do not declare as this is an include file

if ((BACK_IN_STOCK_NOTIFICATIONS_ENABLED == 1) && ($current_page != 'product_info')) {
    // Add a link, to the Back In Stock Notification form on the product listing page for this product
    //BUT exclude product_info page which has its own  logic

    $productid = $p1['products_id'];                                        // products id from ZcaBootstrapObserver.php

    $product_listing_bisn_link = '';                                        // initialise the link

    if (isset($_SESSION['customer_id']) && $_SESSION['customer_id']) {      // Check if this user has already requested to be notified when this product is back in stock
        $customer_details_query = "
              SELECT
                customers_firstname, customers_lastname, customers_email_address
              FROM
                " . TABLE_CUSTOMERS . "
              WHERE
                customers_id = '" . (int) $_SESSION['customer_id'] . "'";

        $customer_details = $db->Execute($customer_details_query);

        $already_to_be_notified_query = "
              SELECT
                id
              FROM
                " . TABLE_BACK_IN_STOCK_NOTIFICATION_SUBSCRIPTIONS . "
              WHERE

                product_id = '" . $productid . "'
              AND
              (
                customer_id = '" . (int) $_SESSION['customer_id'] . "'
              OR
                email_address = '" . $customer_details->fields['customers_email_address'] . "'
              );";

        $already_to_be_notified = $db->Execute($already_to_be_notified_query);

        if ($already_to_be_notified->RecordCount() > 0) {               // Customer is already subscribed to the notification list for this product
            $product_listing_bisn_link =
                BACK_IN_STOCK_NOTIFICATION_TEXT_ALREADY_SUBSCRIBED;
        }
    }
    if ($product_listing_bisn_link == '') {                             // Build link to BISN form in product details page

        if (BACK_IN_STOCK_REQUIRES_LOGIN != '1') {                      // no login required
            $params = zen_get_all_get_params(array('sort', 'filter_id', 'alpha_filter'));

            if (!empty($_GET['cPath'])) {
                $linkCpath = $_GET['cPath'];
            }

            if (strlen($params) > 0) {
                if (substr($params, -1) == '&') {
                    $params = substr($params, 0, strlen($params) - 1);
                }
            }

            $params .= '&products_id=' . $productid;

            $product_listing_bisn_link = sprintf(
                BACK_IN_STOCK_NOTIFICATION_TEXT_PRODUCT_LISTING_FORM_LINK,
                zen_href_link(
                    zen_get_info_page($p1['products_id']),
                    'cPath=' . zen_get_generated_category_path_rev($linkCpath) .
                    '&products_id=' . $p1['products_id'] .
                    '#back_in_stock_notification'
                )
            );
        } else {                                                // login required

            if (zen_is_logged_in()) {
                $product_listing_bisn_link = sprintf(
                    BACK_IN_STOCK_NOTIFICATION_TEXT_PRODUCT_LISTING_FORM_LINK,
                    zen_href_link(
                        'back_in_stock_notification_subscribe' .
                        '&products_id=' . $p1['products_id']
                    )
                );
            } else {
                $product_listing_bisn_link = sprintf(
                    BACK_IN_STOCK_NOTIFICATION_TEXT_PRODUCT_LISTING_FORM_LINK_LOGIN,
                    zen_href_link(
                        'back_in_stock_notification_subscribe' .
                        '&products_id=' . $p1['products_id']
                    )
                );
            }
        }

        $p2 .= $product_listing_bisn_link;
    }
}
// END CEON BACK IN STOCK NOTIFICATIONS 1 of 1

