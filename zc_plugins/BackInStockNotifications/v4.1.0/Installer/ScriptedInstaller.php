<?php
/**
 * Scripted installer / upgrader for Back In Stock Notifications.
 *
 * All schema, configuration, admin-page, e-mail template, and catalog-entrypoint
 * changes must go through this class via Plugin Manager Install or Upgrade.
 * There is no runtime / in-page installer.
 *
 * @requires    Zen Cart 2.1.0 or later and PHP 8.3+
 * @author      OldNGrey, based on original work by Ceon and extensive updates by torvista
 * @copyright   2026, Zen Cart
 * @license     GNU General Public License (GPL) - https://www.gnu.org/licenses/gpl-3.0.html
 * @version     4.1.0
 */

use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{
    private string $configGroupTitle = 'Back In Stock Notifications';
    public const BISN_CURRENT_VERSION = '4.1.0';
    private ?string $purgeLogFile = null;

    private const CATALOG_ENTRYPOINTS = [
        'bisn_cron.php',
    ];

    private const CONFIG_KEYS = [
        'BACK_IN_STOCK_NOTIFICATIONS_ENABLED',
        'BACK_IN_STOCK_REQUIRES_LOGIN',
        'SEND_EXTRA_BACK_IN_STOCK_NOTIFICATION_SUBSCRIPTION_EMAILS_TO',
        'BISN_TEST_EMAIL_TO',
        'BISN_CRON_ENABLED',
        'BISN_CRON_KEY',
        'BISN_CRON_MAX_PER_RUN',
        'BISN_CRON_MAX_PER_HOUR',
        'BISN_CRON_MIN_INTERVAL',
        'BISN_CRON_DELAY_MS',
    ];

    private const ADMIN_PAGES = [
        'ceon_bisn',
        'ceon_bisn_cg',
    ];

    protected function executeInstall()
    {
        if (!$this->purgeOldFiles()) {
            return false;
        }

        if (!$this->installSchema()) {
            return false;
        }

        $cgi = $this->installConfiguration($this->getOrCreateConfigGroupId(
            $this->configGroupTitle,
            'Set Back In Stock Notifications Options',
            0
        ));
        $this->installAdminPages($cgi);
        $this->installCatalogEntrypoints();

        return $this->copyEmailTemplates();
    }

    protected function executeUninstall()
    {
        $this->removeEmailTemplates();
        $this->removeCatalogEntrypoints();

        if (function_exists('zen_deregister_admin_pages')) {
            zen_deregister_admin_pages(self::ADMIN_PAGES);
        }

        $this->deleteConfigurationKeys(self::CONFIG_KEYS);
        // Also remove the legacy singular key if it is still present.
        $this->deleteConfigurationKeys(['BACK_IN_STOCK_NOTIFICATION_ENABLED']);
        $this->deleteConfigurationGroup($this->configGroupTitle, true);

        $table = $this->subscriptionsTable();
        $this->executeInstallerSql('DROP TABLE IF EXISTS `' . str_replace('`', '``', $table) . '`');

        return true;
    }

    protected function executeUpgrade($oldVersion)
    {
        // Same idempotent steps as install: schema, config keys (incl. cron), pages,
        // catalog entrypoints, e-mail templates, and purge of leftover drop-ins.
        if (!$this->purgeOldFiles()) {
            return false;
        }

        if (!$this->installSchema()) {
            return false;
        }

        $cgi = $this->installConfiguration($this->getOrCreateConfigGroupId(
            $this->configGroupTitle,
            'Set Back In Stock Notifications Options',
            0
        ));
        $this->installAdminPages($cgi);
        $this->installCatalogEntrypoints();

        return $this->copyEmailTemplates();
    }

    private function installCatalogEntrypoints(): void
    {
        $pluginCatalog = dirname(__DIR__) . '/catalog';
        foreach (self::CATALOG_ENTRYPOINTS as $file) {
            $src = $pluginCatalog . '/' . $file;
            $dest = DIR_FS_CATALOG . $file;
            if (is_file($src)) {
                @copy($src, $dest);
            }
        }
    }

    private function removeCatalogEntrypoints(): void
    {
        foreach (self::CATALOG_ENTRYPOINTS as $file) {
            $dest = DIR_FS_CATALOG . $file;
            if (is_file($dest)) {
                @unlink($dest);
            }
        }
    }

    private function subscriptionsTable(): string
    {
        if (defined('TABLE_BACK_IN_STOCK_NOTIFICATION_SUBSCRIPTIONS')) {
            return TABLE_BACK_IN_STOCK_NOTIFICATION_SUBSCRIPTIONS;
        }
        return (defined('DB_PREFIX') ? DB_PREFIX : '') . 'back_in_stock_notification_subscriptions';
    }

    private function installSchema(): bool
    {
        $table = $this->subscriptionsTable();
        $sql = 'CREATE TABLE IF NOT EXISTS `' . str_replace('`', '``', $table) . "` (
            `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
            `product_id` int(10) UNSIGNED NOT NULL DEFAULT '0',
            `customer_id` int(10) UNSIGNED DEFAULT NULL,
            `subscription_code` VARCHAR(10) DEFAULT NULL,
            `name` varchar(64) NOT NULL DEFAULT '',
            `email_address` VARCHAR(96) DEFAULT NULL,
            `date_subscribed` DATETIME NOT NULL DEFAULT '0001-01-01 00:00:00',
            `languages_id` int(2) UNSIGNED NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`)
        )";
        if (!$this->executeInstallerSql($sql)) {
            return false;
        }

        // Older installs may lack languages_id; add it when missing.
        $check = $this->executeInstallerSelectQuery(
            "SHOW COLUMNS FROM `" . str_replace('`', '``', $table) . "` LIKE 'languages_id'"
        );
        if ($check !== false && $check->EOF) {
            return $this->executeInstallerSql(
                'ALTER TABLE `' . str_replace('`', '``', $table) . '`
                    ADD COLUMN languages_id INT(2) UNSIGNED NOT NULL DEFAULT 1 AFTER date_subscribed'
            );
        }

        return true;
    }

    private function installConfiguration(int $cgi): int
    {
        // Rename legacy singular key when present.
        if ($this->getConfigurationKeyDetails('BACK_IN_STOCK_NOTIFICATION_ENABLED', true) !== false) {
            $this->executeInstallerSql(
                "UPDATE " . TABLE_CONFIGURATION . "
                    SET configuration_key = 'BACK_IN_STOCK_NOTIFICATIONS_ENABLED',
                        configuration_group_id = " . (int)$cgi . "
                  WHERE configuration_key = 'BACK_IN_STOCK_NOTIFICATION_ENABLED'
                  LIMIT 1"
            );
        }

        $emailFrom = defined('EMAIL_FROM') ? (string)EMAIL_FROM : '';
        $select01 = "zen_cfg_select_option(array('0', '1'), ";

        $rows = [
            'BACK_IN_STOCK_NOTIFICATIONS_ENABLED' => [
                'configuration_title' => 'Enable/Disable Back In Stock Notifications',
                'configuration_value' => '1',
                'configuration_description' => '<br>If enabled, when a customer comes across a product that is out of stock, the customer will be offered the chance to be notified when it is back in stock<br><br>0 = off <br>1 = on',
                'sort_order' => 1,
                'set_function' => $select01,
            ],
            'BACK_IN_STOCK_REQUIRES_LOGIN' => [
                'configuration_title' => 'Back in Stock requires login',
                'configuration_value' => '0',
                'configuration_description' => '<br>If enabled, only logged in customers may use the Back in Stock notification system<br><br>0 = off <br>1 = on',
                'sort_order' => 2,
                'set_function' => $select01,
            ],
            'SEND_EXTRA_BACK_IN_STOCK_NOTIFICATION_SUBSCRIPTION_EMAILS_TO' => [
                'configuration_title' => 'Send Copy of Back In Stock Notification Subscription E-mails To',
                'configuration_value' => $emailFrom !== '' ? ('Admin <' . $emailFrom . '>') : '',
                'configuration_description' => '<br>Send copy of Back In Stock Notification Subscription e-mails to the following email addresses, in this format: <br><br><code>Name 1 &lt;email@address1&gt;, Name 2 &lt;email@address2&gt;</code>',
                'sort_order' => 3,
            ],
            'BISN_TEST_EMAIL_TO' => [
                'configuration_title' => 'Send test Back In Stock Notification E-mails To',
                'configuration_value' => $emailFrom,
                'configuration_description' => '<br>Send the test Back In Stock Notification e-mails to the following email addresses',
                'sort_order' => 4,
            ],
            'BISN_CRON_ENABLED' => [
                'configuration_title' => 'Enable Automatic Cron Sending',
                'configuration_value' => '0',
                'configuration_description' => '<br>When enabled, a scheduled cron hit to <code>bisn_cron.php</code> automatically sends restock notification e-mails in small throttled batches.<br><br>0 = off <br>1 = on',
                'sort_order' => 20,
                'set_function' => $select01,
            ],
            'BISN_CRON_KEY' => [
                'configuration_title' => 'Cron Security Key',
                'configuration_value' => bin2hex(random_bytes(16)),
                'configuration_description' => '<br>Secret key required as <code>?key=</code> on the cron URL. Keep this private. Regenerate by saving a new value here.',
                'sort_order' => 21,
            ],
            'BISN_CRON_MAX_PER_RUN' => [
                'configuration_title' => 'Cron: Max E-mails Per Run',
                'configuration_value' => '25',
                'configuration_description' => '<br>Maximum notification e-mails to send on a single cron hit. Keep this low on shared hosting. Default: <b>25</b>.',
                'sort_order' => 22,
            ],
            'BISN_CRON_MAX_PER_HOUR' => [
                'configuration_title' => 'Cron: Max E-mails Per Hour',
                'configuration_value' => '100',
                'configuration_description' => '<br>Rolling 60-minute cap across all cron hits. Set this at or below your host\'s outbound mail quota (often 100–200/hour on shared plans). Default: <b>100</b>.',
                'sort_order' => 23,
            ],
            'BISN_CRON_MIN_INTERVAL' => [
                'configuration_title' => 'Cron: Minimum Seconds Between Runs',
                'configuration_value' => '300',
                'configuration_description' => '<br>Even if cron fires more often, sending is skipped until this many seconds have passed since the last run. Default: <b>300</b> (5 minutes). Use <b>0</b> to disable.',
                'sort_order' => 24,
            ],
            'BISN_CRON_DELAY_MS' => [
                'configuration_title' => 'Cron: Delay Between E-mails (ms)',
                'configuration_value' => '100',
                'configuration_description' => '<br>Optional pause between individual e-mails in one run to reduce SMTP burstiness. Default: <b>100</b> ms. Use <b>0</b> for no delay.',
                'sort_order' => 25,
            ],
        ];

        foreach ($rows as $key => $properties) {
            $properties['configuration_group_id'] = $cgi;
            if ($this->getConfigurationKeyDetails($key, true) !== false) {
                $update = [
                    'configuration_title' => $properties['configuration_title'],
                    'configuration_description' => $properties['configuration_description'],
                    'configuration_group_id' => $cgi,
                    'sort_order' => $properties['sort_order'],
                ];
                if (array_key_exists('set_function', $properties)) {
                    $update['set_function'] = $properties['set_function'];
                }
                // Never overwrite an existing merchant cron key on upgrade.
                if ($key === 'BISN_CRON_KEY') {
                    unset($properties['configuration_value']);
                }
                $this->updateConfigurationKey($key, $update);
                continue;
            }
            $this->addConfigurationKey($key, $properties);
        }

        return $cgi;
    }

    private function installAdminPages(int $cgi): void
    {
        if (!function_exists('zen_register_admin_page')) {
            return;
        }

        // Catalog → Ceon Back In Stock Notifications (management tool).
        if (function_exists('zen_page_key_exists') && !zen_page_key_exists('ceon_bisn')) {
            zen_register_admin_page(
                'ceon_bisn',
                'BOX_CEON_BACK_IN_STOCK_NOTIFICATIONS',
                'FILENAME_CEON_BACK_IN_STOCK_NOTIFICATIONS',
                '',
                'catalog',
                'Y'
            );
        }

        // Configuration → Ceon Back In Stock Notifications.
        if (function_exists('zen_deregister_admin_pages')) {
            zen_deregister_admin_pages(['ceon_bisn_cg']);
        }
        zen_register_admin_page(
            'ceon_bisn_cg',
            'BOX_CEON_BACK_IN_STOCK_NOTIFICATIONS_CONFIG_GROUP',
            'FILENAME_CONFIGURATION',
            'gID=' . (int)$cgi,
            'configuration',
            'Y'
        );
    }

    protected function getEmailTemplateFiles(): array
    {
        $sourceDir = $this->pluginDir . '/email';
        if (!is_dir($sourceDir)) {
            return [];
        }
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($sourceDir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );
        $files = [];
        foreach ($iterator as $fileinfo) {
            $files[] = [
                'source' => $fileinfo->getPathname(),
                'subpath' => str_replace('//', '/', substr($fileinfo->getPath(), strlen($sourceDir))),
                'filename' => $fileinfo->getFilename(),
            ];
        }
        return $files;
    }

    protected function copyEmailTemplates(): bool
    {
        $files = $this->getEmailTemplateFiles();
        if (empty($files)) {
            return true;
        }
        $errorOccurred = false;
        foreach ($files as $fileInfo) {
            $targetDir = DIR_FS_CATALOG . 'email' . $fileInfo['subpath'];
            $targetFile = $targetDir . '/' . $fileInfo['filename'];
            if (file_exists($targetFile)) {
                if (md5_file($targetFile) === md5_file($fileInfo['source'])) {
                    continue;
                }
                if ($this->isCustomizedTemplate($fileInfo, $targetFile)) {
                    $displayFile = str_replace([DIR_FS_ADMIN, DIR_FS_CATALOG], ['[admin_directory]/', ''], $targetFile);
                    $this->errorContainer->addError(
                        0,
                        sprintf('Skipped customized email template: %s', $displayFile),
                        false,
                        sprintf('Skipped customized email template: %s', $displayFile)
                    );
                    continue;
                }
            }
            if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
                $errorOccurred = true;
                continue;
            }
            if (!copy($fileInfo['source'], $targetFile)) {
                $errorOccurred = true;
                $displayFile = str_replace([DIR_FS_ADMIN, DIR_FS_CATALOG], ['[admin_directory]/', ''], $targetFile);
                $this->errorContainer->addError(
                    0,
                    sprintf('Unable to copy email template: %s', $displayFile),
                    false,
                    sprintf('Unable to copy email template: %s', $displayFile)
                );
            }
        }
        return !$errorOccurred;
    }

    protected function isCustomizedTemplate(array $fileInfo, string $targetFile): bool
    {
        if (!empty($this->oldVersion)) {
            $previousFile = DIR_FS_CATALOG . 'zc_plugins/' . $this->pluginKey . '/' . $this->oldVersion . '/email' . $fileInfo['subpath'] . '/' . $fileInfo['filename'];
            if (file_exists($previousFile) && md5_file($targetFile) === md5_file($previousFile)) {
                return false;
            }
        }
        return true;
    }

    protected function removeEmailTemplates(): void
    {
        foreach ($this->getEmailTemplateFiles() as $fileInfo) {
            $targetFile = DIR_FS_CATALOG . 'email' . $fileInfo['subpath'] . '/' . $fileInfo['filename'];
            if (!file_exists($targetFile)) {
                continue;
            }
            if (md5_file($targetFile) !== md5_file($fileInfo['source'])) {
                $displayFile = str_replace([DIR_FS_ADMIN, DIR_FS_CATALOG], ['[admin_directory]/', ''], $targetFile);
                $this->errorContainer->addError(
                    0,
                    sprintf('Kept customized email template: %s', $displayFile),
                    false,
                    sprintf('Kept customized email template: %s', $displayFile)
                );
                continue;
            }
            if (!@unlink($targetFile)) {
                $this->reportPurgeFailure($targetFile);
            }
        }
    }

    protected function purgeOldFiles(): bool
    {
        $filesToDelete = [
            DIR_FS_ADMIN . 'back_in_stock_notifications.php',
            DIR_FS_ADMIN . 'images/ceon-button-logo.png',
            DIR_FS_ADMIN . 'images/ceon-tab-background-selected.png',

            DIR_FS_ADMIN . 'includes/classes/class.CeonBISNInstallOrUpgrade.php',
            DIR_FS_CATALOG . 'includes/classes/class.CeonBISNInstallOrUpgrade.php',
            DIR_FS_ADMIN . 'includes/css/back_in_stock_notifications.css',
            DIR_FS_ADMIN . 'includes/extra_datafiles/back_in_stock_notifications_database_tables.php',
            DIR_FS_ADMIN . 'includes/extra_datafiles/back_in_stock_notifications_filenames.php',

            DIR_FS_ADMIN . 'includes/functions/plugin_bisn_functions.php',
            DIR_FS_ADMIN . 'includes/functions/back_in_stock_notifications_functions.php',
            DIR_FS_ADMIN . 'includes/functions/extra_functions/back_in_stock_notifications_admin_page_reg.php',
            DIR_FS_ADMIN . 'includes/languages/english/back_in_stock_notifications.php',
            DIR_FS_ADMIN . 'includes/languages/english/lang.back_in_stock_notifications.php',
            DIR_FS_ADMIN . 'includes/languages/english/extra_definitions/back_in_stock_notifications.php',
            DIR_FS_ADMIN . 'includes/languages/english/extra_definitions/lang.back_in_stock_notifications.php',

            DIR_FS_CATALOG . 'email/email_template_back_in_stock_notification.html',
            DIR_FS_CATALOG . 'email/email_template_back_in_stock_notification.txt',
            DIR_FS_CATALOG . 'email/email_template_back_in_stock_notification_subscribe.html',
            DIR_FS_CATALOG . 'email/email_template_back_in_stock_notification_subscribe.txt',
            DIR_FS_CATALOG . 'email/email_template_back_in_stock_notification_subscribe_extra.html',

            DIR_FS_CATALOG . 'includes/auto_loaders/config.bisn_sold_out_link.php',

            DIR_FS_CATALOG . 'includes/classes/class.CeonEmailValidation.php',
            DIR_FS_CATALOG . 'includes/classes/class.CeonXHTMLHiTemplate.php',

            DIR_FS_CATALOG . 'includes/classes/observers/auto.back_in_stock_notificationsAccount.php',
            DIR_FS_CATALOG . 'includes/classes/observers/auto.back_in_stock_notificationsProductInfo.php',
            DIR_FS_CATALOG . 'includes/classes/observers/class.bisn_sold_out_link_observer.php',

            DIR_FS_CATALOG . 'includes/extra_datafiles/back_in_stock_notifications_database_tables.php',
            DIR_FS_CATALOG . 'includes/extra_datafiles/back_in_stock_notifications_filenames.php',

            DIR_FS_CATALOG . 'includes/languages/english/account_back_in_stock_notifications.php',
            DIR_FS_CATALOG . 'includes/languages/english/lang.account_back_in_stock_notifications.php',
            DIR_FS_CATALOG . 'includes/languages/english/back_in_stock_notification_subscribe.php',
            DIR_FS_CATALOG . 'includes/languages/english/lang.back_in_stock_notification_subscribe.php',
            DIR_FS_CATALOG . 'includes/languages/english/back_in_stock_notification_unsubscribe.php',
            DIR_FS_CATALOG . 'includes/languages/english/lang.back_in_stock_notification_unsubscribe.php',
            DIR_FS_CATALOG . 'includes/languages/english/extra_definitions/lang.back_in_stock_notifications.php',

            DIR_FS_CATALOG . 'includes/modules/plugin_bisn_product_info_subscribe_form.php',
            DIR_FS_CATALOG . 'includes/modules/ceon_bis_product_list_link.php',
            DIR_FS_CATALOG . 'includes/modules/ceon_bis_product_info.php',
            DIR_FS_CATALOG . 'includes/modules/ceon_bis_form.php',

            DIR_FS_CATALOG . 'includes/modules/pages/account_back_in_stock_notifications/header_php.php',
            DIR_FS_CATALOG . 'includes/modules/pages/back_in_stock_notification_subscribe/header_php.php',
            DIR_FS_CATALOG . 'includes/modules/pages/back_in_stock_notification_unsubscribe/header_php.php',

            DIR_FS_CATALOG . 'includes/templates/template_default/buttons/english/notify_me.png',
            DIR_FS_CATALOG . 'includes/templates/template_default/templates/inc.html.back_in_stock_notifications.html',
            DIR_FS_CATALOG . 'includes/templates/template_default/templates/tpl_account_back_in_stock_notifications_default.php',
            DIR_FS_CATALOG . 'includes/templates/template_default/templates/tpl_back_in_stock_notification_subscribe_default.php',
            DIR_FS_CATALOG . 'includes/templates/template_default/templates/tpl_back_in_stock_notification_unsubscribe_default.php',

            DIR_FS_CATALOG . 'includes/templates/bootstrap BISN TO MERGE/templates/tpl_account_default.php',
            DIR_FS_CATALOG . 'includes/templates/bootstrap BISN TO MERGE/templates/tpl_product_info_display.php',
            DIR_FS_CATALOG . 'includes/templates/bootstrap BISN TO MERGE/templates/css/stylesheet_bisn.css',

            DIR_FS_CATALOG . 'includes/templates/responsive_classic BISN TO MERGE/templates/tpl_account_default.php',
            DIR_FS_CATALOG . 'includes/templates/responsive_classic BISN TO MERGE/templates/tpl_product_info_display.php',
            DIR_FS_CATALOG . 'includes/templates/responsive_classic BISN TO MERGE/templates/css/account_back_in_stock_notifications.css',

        ];

        $errorOccurred = false;
        foreach ($filesToDelete as $key => $nextFile) {
            if (file_exists($nextFile)) {
                $result = unlink($nextFile);
                if (!$result && file_exists($nextFile)) {
                    $errorOccurred = true;
                    $this->reportPurgeFailure($nextFile);
                }
            }
        }

        return !$errorOccurred && $this->purgeOldDirectories();
    }

    protected function purgeOldDirectories(): bool
    {
        $dirsToDelete = [
            DIR_FS_CATALOG . 'includes/modules/pages/account_back_in_stock_notifications',
            DIR_FS_CATALOG . 'includes/modules/pages/back_in_stock_notification_subscribe',
            DIR_FS_CATALOG . 'includes/modules/pages/back_in_stock_notification_unsubscribe',
            DIR_FS_CATALOG . 'includes/templates/bootstrap BISN TO MERGE',
            DIR_FS_CATALOG . 'includes/templates/responsive_classic BISN TO MERGE',
        ];

        $errorOccurred = false;
        foreach ($dirsToDelete as $nextDir) {
            if (!is_dir($nextDir)) {
                continue;
            }
            // CHILD_FIRST so contents (leaves) are removed before their parent directory
            $entries = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($nextDir, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($entries as $entry) {
                $path = $entry->getPathname();
                if ($entry->isDir() ? !rmdir($path) : !unlink($path)) {
                    $errorOccurred = true;
                    $this->reportPurgeFailure($path);
                }
            }
            if (!rmdir($nextDir)) {
                $errorOccurred = true;
                $this->reportPurgeFailure($nextDir);
            }
        }

        return !$errorOccurred;
    }

    private function reportPurgeFailure(string $path): void
    {
        // this str_replace has to do DIR_FS_ADMIN before CATALOG because catalog is contained within admin, so results are wrong.
        $displayPath = str_replace([DIR_FS_ADMIN, DIR_FS_CATALOG], ['[admin_directory]/', ''], $path);
        $this->errorContainer->addError(
            0,
            sprintf('Unable to delete: %s', $path),
            false,
            sprintf('Unable to delete: %s', $displayPath)
        );
        $this->writePurgeLog(sprintf('Unable to delete: %s', $path));
    }

    private function purgeLogFile(): string
    {
        if ($this->purgeLogFile === null) {
            $name = !empty($this->pluginKey) ? $this->pluginKey : 'BackInStockNotifications';
            $logDir = defined('DIR_FS_LOGS') ? rtrim(DIR_FS_LOGS, '///') : rtrim(DIR_FS_CATALOG, '///') . '/logs';
            $this->purgeLogFile = $logDir . '/' . $name . '_install_' . date('Y-m-d_His') . '.log';
        }
        return $this->purgeLogFile;
    }

    private function writePurgeLog(string $message): void
    {
        @error_log(sprintf('[%s] %s%s', date('Y-m-d H:i:s'), $message, PHP_EOL), 3, $this->purgeLogFile());
    }



}

