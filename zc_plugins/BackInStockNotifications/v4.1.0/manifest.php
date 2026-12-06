<?php

$plugin_folder = basename(dirname(__DIR__));
$version_folder = basename(__DIR__);

$plugin_readme = (defined('DIR_WS_CATALOG') ? DIR_WS_CATALOG : '/') . 'zc_plugins/' . $plugin_folder . '/' . $version_folder . '/readme.html';
$button_readme = '<a class="btn btn-primary btn-sm" href="' . $plugin_readme . '" target="_blank"><i class="fa fa-book"></i> Readme</a>';
$buttons = '<div class="buttons my-2">' . $button_readme . '</div>';

return [
    'pluginVersion' => 'v4.1.0',
    'pluginName' => 'Back In Stock Notification',
    'pluginDescription' => 'If a product is out of stock, customers can subscribe/request to receive a notification when that product becomes available again.' . $buttons,
    'pluginAuthor' => 'Ceon, Torvista, OldNGrey (BMH), ZenExpert',
    'pluginId' => 773, // ID from Zen Cart forum
    'zcVersions' => ['v210', 'v220', 'v221', 'v222', 'v300'],
    'changelog' => 'changelog.txt',
    'github_repo' => 'https://github.com/zenexpert/back_in_stock_notifications',
    'pluginGroups' => [],
    'removesUnencapsulatedVersion' => true,
];
