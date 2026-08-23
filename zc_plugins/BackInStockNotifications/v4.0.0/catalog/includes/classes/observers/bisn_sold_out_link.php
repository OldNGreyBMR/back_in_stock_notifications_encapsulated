<?php
/**
 * Observer to append the Ceon Back-In-Stock Notifications link to the sold-out
 * button and to place the subscribe form correctly, without modifying
 * ZcaBootstrapObserver or any core template files.
 *
 * Loaded via THIS plugin's auto_loaders/config.bisn_sold_out_link.php at AutoLoader point
 * #201, i.e. AFTER ZcaBootstrapObserver (#200). Ordering  matters for
 * NOTIFY_ZEN_SOLD_OUT_IMAGE: the Bootstrap observer ASSIGNS $p2 (the sold-out button),
 * so this observer must attach after it and APPEND the BISN link. (init_observers
 * discovers "auto." observers at #175, which is too early - the link would be
 * clobbered - hence this file deliberately avoids that naming convention.)
 *
 * The subscribe form itself is placed by switching the product-info page body to
 * tpl_product_info_display_BISN.php (a copy of tpl_product_info_display.php plus one
 * include after the cart_quantity form closes). This happens in
 * NOTIFY_MAIN_TEMPLATE_VARS_EXTRA_PRODUCT_INFO, which fires in
 * /includes/modules/pages/product_info/main_template_vars.php BEFORE
 * $tpl_page_body is consumed (line ~141). Both variables live in global scope,
 * so they can be overridden from here.
 *
 * @version     $Id: bisn_sold_out_link.php 2026-08-22 OldNGrey BMH Ver4.0
 */
use Zencart\Traits\InteractsWithPlugins;

class zcObserverBisnSoldOutLink extends base
{
    use InteractsWithPlugins;

    public function __construct()
    {
        // Resolve this plugin's installed directory (zc_plugins/<key>/<version>/)
        $this->detectZcPluginDetails(__DIR__);

        $this->attach($this, array(
            'NOTIFY_ZEN_SOLD_OUT_IMAGE',                    //- listing-page link + product-info "notify me" anchor
            'NOTIFY_MAIN_TEMPLATE_VARS_EXTRA_PRODUCT_INFO', //- swap page body to ..._BISN.php to place the form
        ));
    }

    public function update(&$class, string $eventID, $p1, &$p2, &$p3, &$p4, &$p5): void
    {
        switch ($eventID) {
            case 'NOTIFY_ZEN_SOLD_OUT_IMAGE':
                if (!defined('BACK_IN_STOCK_NOTIFICATIONS_ENABLED') || BACK_IN_STOCK_NOTIFICATIONS_ENABLED != 1) {
                    break;
                }
                require $this->zcPluginPath . 'catalog/includes/modules/ceon_bis_product_list_link.php';

                // Product-info pages: show the "notify me" anchor beside the
                // out-of-stock button. The var is prepared by
                // zcObserverBackInStockNotificationsProductInfo earlier in this request.
                // It already contains its own <div id="bisnFormSubscribeLink"><p>...</p></div>.
                $link = $GLOBALS['product_back_in_stock_notification_form_link'] ?? null;
                if (!is_null($link)) {
                    $p2 .= $link;
                }
                break;

            case 'NOTIFY_MAIN_TEMPLATE_VARS_EXTRA_PRODUCT_INFO':
                // zcObserverBackInStockNotificationsProductInfo attaches to this same
                // event but was instantiated at point #175, so it has already run and
                // prepared its globals by the time we get here.
                if (!defined('BACK_IN_STOCK_NOTIFICATIONS_ENABLED') || BACK_IN_STOCK_NOTIFICATIONS_ENABLED != 1) {
                    break;
                }
                if (empty($GLOBALS['back_in_stock_notification_build_form'])) {
                    break;
                }

                // Hand the form module to the _BISN template copy...
                $GLOBALS['bisn_form_module_path'] = $this->zcPluginPath
                    . 'catalog/includes/modules/plugin_bisn_product_info_subscribe_form.php';

                // ...and render the page from that copy instead of the stock one.
                // The form then lands exactly where it belongs: after the
                // cart_quantity </form> closes and before </main>.
                $GLOBALS['tpl_page_body'] = '/tpl_product_info_display_BISN.php';
                break;
        }
    }
}
