<?php
/**
 * config.bisn_sold_out_link.php
 *
 * Plugin-scoped autoloader: loads the BISN sold-out-link observer at
 * AutoLoader point #201, immediately AFTER ZcaBootstrapObserver (#200,
 * see /includes/auto_loaders/config.zca_bootstrap.php).
 *
 * Ordering is critical: ZcaBootstrapObserver's NOTIFY_ZEN_SOLD_OUT_IMAGE
 * handler ASSIGNS $p2 (overwrites it with the styled sold-out button), so
 * this observer must attach after it and APPEND the Back-In-Stock link.
 * Loading via init_observers.php (point #175) is therefore too early and
 * results in the link being clobbered.
 *
 * The 'class' entry resolves relative to THIS plugin's catalog/includes/
 * classes/ directory (InitSystem::findPluginDirectory()).
 *
 * @package     initSystem
 * @package     ceon_back_in_stock_notifications
 * @license     https://www.gnu.org/copyleft/gpl.html GNU Public License V2.0
 * @version     $Id: tpl_back_in_stock_notification_unsubscribe_default.php 2026-08-22 OldNGrey BMH Ver4.0
 */
 
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$autoLoadConfig[201][] = array(
    'autoType' => 'class',
    'loadFile' => 'observers/bisn_sold_out_link.php',
);
$autoLoadConfig[201][] = array(
    'autoType' => 'classInstantiate',
    'className' => 'zcObserverBisnSoldOutLink',
    'objectName' => 'zcObserverBisnSoldOutLink',
);
