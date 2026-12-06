<?php
/**
 * Observer to append the Ceon Back-In-Stock Notifications link to the sold-out
 * button and to place the subscribe form without replacing the active template.
 *
 * Loaded via THIS plugin's auto_loaders/config.bisn_sold_out_link.php at AutoLoader point
 * #201, i.e. AFTER ZcaBootstrapObserver (#200). Ordering matters for
 * NOTIFY_ZEN_SOLD_OUT_IMAGE: the Bootstrap observer ASSIGNS $p2 (the sold-out button),
 * so this observer must attach after it and APPEND the BISN link. (init_observers
 * discovers "auto." observers at #175, which is too early - the link would be
 * clobbered - hence this file deliberately avoids that naming convention.)
 *
 * The subscribe form is rendered on NOTIFY_MAIN_TEMPLATE_VARS_END_* after the
 * storefront's own product-info template (Alpine, Bootstrap, etc.), so we do not
 * swap $tpl_page_body to a forked tpl_product_info_display_BISN.php that breaks
 * on templates whose module paths differ.
 *
 * @version     $Id: bisn_sold_out_link.php 2026-12-06 ZenExpert v4.1.0
 */
declare(strict_types=1);

use Zencart\Traits\InteractsWithPlugins;

class zcObserverBisnSoldOutLink extends base
{
    use InteractsWithPlugins;

    protected bool $formRendered = false;

    public function __construct()
    {
        // Resolve this plugin's installed directory (zc_plugins/<key>/<version>/)
        $this->detectZcPluginDetails(__DIR__);

        $this->attach($this, [
            'NOTIFY_ZEN_SOLD_OUT_IMAGE',
            'NOTIFY_MAIN_TEMPLATE_VARS_END_PRODUCT_INFO',
            'NOTIFY_MAIN_TEMPLATE_VARS_END_DOCUMENT_GENERAL_INFO',
            'NOTIFY_MAIN_TEMPLATE_VARS_END_DOCUMENT_PRODUCT_INFO',
            'NOTIFY_MAIN_TEMPLATE_VARS_END_PRODUCT_MUSIC_INFO',
            'NOTIFY_MAIN_TEMPLATE_VARS_END_PRODUCT_FREE_SHIPPING_INFO',
        ]);
    }

    public function update(&$class, string $eventID, $p1 = null, &$p2 = null, &$p3 = null, &$p4 = null, &$p5 = null): void
    {
        if ($eventID === 'NOTIFY_ZEN_SOLD_OUT_IMAGE') {
            $this->appendSoldOutLink($p2);
            return;
        }

        if (str_starts_with($eventID, 'NOTIFY_MAIN_TEMPLATE_VARS_END_')) {
            $this->renderSubscribeForm();
        }
    }

    /**
     * @param mixed $p2 sold-out button HTML (append only)
     */
    protected function appendSoldOutLink(&$p2): void
    {
        if (!defined('BACK_IN_STOCK_NOTIFICATIONS_ENABLED') || BACK_IN_STOCK_NOTIFICATIONS_ENABLED != 1) {
            return;
        }

        require $this->zcPluginPath . 'catalog/includes/modules/ceon_bis_product_list_link.php';

        // Product-info pages: show the "notify me" anchor beside the
        // out-of-stock button. The var is prepared by
        // zcObserverBackInStockNotificationsProductInfo earlier in this request.
        $link = $GLOBALS['product_back_in_stock_notification_form_link'] ?? null;
        if ($link !== null && $link !== '') {
            $p2 .= $link;
        }
    }

    /**
     * Output the subscribe form after the storefront product template.
     * Requires the same globals the form module expects.
     */
    protected function renderSubscribeForm(): void
    {
        if ($this->formRendered) {
            return;
        }
        if (!defined('BACK_IN_STOCK_NOTIFICATIONS_ENABLED') || BACK_IN_STOCK_NOTIFICATIONS_ENABLED != 1) {
            return;
        }
        if (empty($GLOBALS['back_in_stock_notification_build_form'])) {
            return;
        }

        // Import into this method scope so the included form module can see them.
        global $back_in_stock_notification_build_form, $products_name, $request_type,
               $back_in_stock_notification_form_customer_name,
               $back_in_stock_notification_form_customer_email,
               $back_in_stock_notification_form_customer_email_confirmation;

        $formModule = $this->zcPluginPath
            . 'catalog/includes/modules/plugin_bisn_product_info_subscribe_form.php';
        if (!is_file($formModule)) {
            return;
        }

        $this->formRendered = true;
        include $formModule;
    }
}
