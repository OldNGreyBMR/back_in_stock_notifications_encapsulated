<?php
/**
 * config.bisn_sold_out_link.php
 *
 * Auto-loads the BISN sold-out-link observer.
 *
 * Loaded at CP#201, i.e. AFTER ZcaBootstrapObserver (CP#200 in
 * config.zca_bootstrap.php), so this observer's update() runs after the Bootstrap sold-out button has been built and simply appends the
 * Ceon Back-In-Stock Notifications link to it.
 * @version     $Id: config.bisn_sold_out_link.php 2026-08-21 OldNGrey BMH Ver3.5
 * @package initSystem
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$autoLoadConfig[201][] = array(
    'autoType' => 'class',
    'loadFile' => 'observers/class.bisn_sold_out_link_observer.php'
);
$autoLoadConfig[201][] = array(
    'autoType' => 'classInstantiate',
    'className' => 'bisn_sold_out_link_observer',
    'objectName' => 'bisnSoldOutLink'
);
