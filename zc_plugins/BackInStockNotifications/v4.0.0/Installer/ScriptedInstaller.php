<?php
/** Module Back In Stock Notifications
 * @requires    Zen CArt 2.1.0 or later and PHP 8.3+
 * @author      OldNGrey , based on origina;l work by Ceon an d extensive updates by torvista
 * @copyright   2026, Zen Cart
 * @license     GNU General Public License (GPL) - https://www.gnu.org/licenses/gpl-3.0.html
 * @version     4.0.0
 * @github
 */
//Scripted installer for the Back In Stock Notifications plugin

use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{
    private string $configGroupTitle = 'Back In Stock Notifications';
    public const BISN_CURRENT_VERSION = '4.0.0';
    private ?string $purgeLogFile = null;
   // protected int $configurationGroupId;

    protected function executeInstall()
    {
        if (!$this->purgeOldFiles()) {
            return false;
        }

        $cgi = $this->installConfigGroup(
            'Back In Stock Notifications',
            'Set Back In Stock Notifications Options'
        );

        if (!zen_page_key_exists('ceon_bisn_cg')) {
            // Add Back In Stock Notifications configuration link to Configuration menu
            zen_register_admin_page('ceon_bisn_cg', 'BOX_CEON_BACK_IN_STOCK_NOTIFICATIONS_CONFIG_GROUP',
                'FILENAME_CONFIGURATION', "gID=$cgi", 'configuration', 'Y');
        }

        return $this->copyEmailTemplates();
    }


  protected function executeUninstall()
    {
        $this->removeEmailTemplates();
        zen_deregister_admin_pages('ceon_bisn_cg');
        return true;
    }
    protected function executeUpgrade($oldVersion)
    {
        // Refresh shipped email templates on upgrade
        return $this->copyEmailTemplates();
    }

    protected function executeInstallerSelectSql(string $sql)
    {
        $this->dbConn->dieOnErrors = false;
        $result = $this->dbConn->Execute($sql);
        if ($this->dbConn->error_number !== 0) {
            $this->errorContainer->addError(0, $this->dbConn->error_text, true, PLUGIN_INSTALL_SQL_FAILURE);
            return false;
        }
        $this->dbConn->dieOnErrors = true;
        return $result;
    }

    protected function installConfigGroup(string $config_group_title, string $config_group_description): int
    {
        $sql =
            "INSERT IGNORE INTO " . TABLE_CONFIGURATION_GROUP . "
                (configuration_group_title, configuration_group_description, sort_order, visible)
             VALUES
                ('$config_group_title', '$config_group_description', 1, 1)";
        $this->executeInstallerSql($sql);
        $sql = "SELECT configuration_group_id FROM " . TABLE_CONFIGURATION_GROUP . " WHERE configuration_group_title = '$config_group_title' LIMIT 1";
        $config_group = $this->executeInstallerSelectSql($sql);
        $cgi = $config_group->fields['configuration_group_id'];
        $sql = "UPDATE " . TABLE_CONFIGURATION_GROUP . " SET sort_order = $cgi WHERE configuration_group_id = $cgi LIMIT 1";
        $this->executeInstallerSql($sql);
        return (int)$cgi;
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

