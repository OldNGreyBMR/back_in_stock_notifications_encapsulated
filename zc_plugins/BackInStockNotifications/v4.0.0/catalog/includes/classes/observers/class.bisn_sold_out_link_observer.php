<?php
/**
 * Observer to append the Ceon Back-In-Stock Notifications link to the sold-out button, without modifying ZcaBootstrapObserver.
 *
 * Listens to NOTIFY_ZEN_SOLD_OUT_IMAGE (fired from zen_get_buy_now_button,
 * /includes/functions/functions_general.php).
 *
 * IMPORTANT: must be auto-loaded AFTER ZcaBootstrapObserver (CP#200) so
 * that $p2 already contains the Bootstrap sold-out button when this
 * observer appends the BISN link to it.
 * @version     $Id: class.bisn_sold_out_link_observer.php 2026-08-21 OldNGrey BMH Ver3.5
 */
class bisn_sold_out_link_observer extends base
{
    public function __construct()
    {
        $this->attach($this, array('NOTIFY_ZEN_SOLD_OUT_IMAGE'));
    }

    public function update(&$class, string $eventID, $p1, &$p2, &$p3, &$p4, &$p5): void
    {
        if ($eventID !== 'NOTIFY_ZEN_SOLD_OUT_IMAGE') {
            return;
        }

        // BEGIN CEON BACK IN STOCK NOTIFICATIONS 1 of 1
        if (BACK_IN_STOCK_NOTIFICATIONS_ENABLED == 1) {
            require DIR_WS_INCLUDES . 'modules/ceon_bis_product_list_link.php';
        }
        // END CEON BACK IN STOCK NOTIFICATIONS 1 of 1
    }
}
