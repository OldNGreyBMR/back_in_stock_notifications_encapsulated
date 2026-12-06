<?php

declare(strict_types=1);

/**
 * Throttled automatic sender for Back In Stock Notifications.
 *
 * Processes a limited number of restock e-mails per run and per rolling hour so
 * shared-host SMTP quotas are not exhausted. Each successful send deletes its
 * subscription rows immediately so the next cron hit resumes cleanly.
 *
 * @license http://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 * @author ZenExpert (https://zenexpert.com)
 * @copyright  Copyright 2026 ZenExpert
 */
class BisnCronService
{
    private const STATE_FILENAME = 'bisn_cron_state.json';

    /**
     * @return array{
     *   ok: bool,
     *   skipped?: string,
     *   sent: int,
     *   failed: int,
     *   remaining_hour: int,
     *   message: string
     * }
     */
    public static function run(): array
    {
        global $db;

        if (!defined('BACK_IN_STOCK_NOTIFICATIONS_ENABLED') || (string)BACK_IN_STOCK_NOTIFICATIONS_ENABLED !== '1') {
            return self::result(false, 0, 0, 0, 'BISN is disabled.');
        }

        if (!defined('BISN_CRON_ENABLED') || (string)BISN_CRON_ENABLED !== '1') {
            return self::result(false, 0, 0, 0, 'BISN cron is disabled.');
        }

        $maxPerRun = max(1, (int)(defined('BISN_CRON_MAX_PER_RUN') ? BISN_CRON_MAX_PER_RUN : 25));
        $maxPerHour = max(1, (int)(defined('BISN_CRON_MAX_PER_HOUR') ? BISN_CRON_MAX_PER_HOUR : 100));
        $minInterval = max(0, (int)(defined('BISN_CRON_MIN_INTERVAL') ? BISN_CRON_MIN_INTERVAL : 300));
        $delayMs = max(0, (int)(defined('BISN_CRON_DELAY_MS') ? BISN_CRON_DELAY_MS : 100));

        $now = time();
        $state = self::loadState();

        if ($minInterval > 0 && !empty($state['last_run']) && ($now - (int)$state['last_run']) < $minInterval) {
            $wait = $minInterval - ($now - (int)$state['last_run']);
            return self::result(
                true,
                0,
                0,
                max(0, $maxPerHour - (int)$state['hour_count']),
                'Skipped: minimum interval not reached (' . $wait . 's remaining).',
                'interval'
            );
        }

        if (empty($state['hour_start']) || ($now - (int)$state['hour_start']) >= 3600) {
            $state['hour_start'] = $now;
            $state['hour_count'] = 0;
        }

        $hourRemaining = $maxPerHour - (int)$state['hour_count'];
        if ($hourRemaining <= 0) {
            $resetIn = 3600 - ($now - (int)$state['hour_start']);
            return self::result(
                true,
                0,
                0,
                0,
                'Skipped: hourly e-mail limit reached (' . $maxPerHour . '/hour). Resets in ' . max(0, $resetIn) . 's.',
                'hourly_limit'
            );
        }

        $budget = min($maxPerRun, $hourRemaining);
        $sent = 0;
        $failed = 0;

        $languageIds = self::pendingLanguageIds();
        foreach ($languageIds as $languageId) {
            if ($sent + $failed >= $budget) {
                break;
            }

            $lang = self::languageStrings($languageId);
            $batch = self::collectPendingRecipients($languageId, $budget - $sent - $failed);

            foreach ($batch as $recipient) {
                if ($sent + $failed >= $budget) {
                    break;
                }

                $ok = self::sendOne($recipient, $languageId, $lang);
                if ($ok) {
                    self::deleteSubscriptionIds($recipient['subscription_ids']);
                    $sent++;
                    $state['hour_count'] = (int)$state['hour_count'] + 1;
                } else {
                    $failed++;
                }

                if ($delayMs > 0) {
                    usleep($delayMs * 1000);
                }
            }
        }

        $state['last_run'] = $now;
        self::saveState($state);

        $remainingHour = max(0, $maxPerHour - (int)$state['hour_count']);
        $message = sprintf(
            'BISN cron finished: sent=%d failed=%d budget=%d hourly_remaining=%d',
            $sent,
            $failed,
            $budget,
            $remainingHour
        );

        return self::result(true, $sent, $failed, $remainingHour, $message);
    }

    /**
     * @return list<int>
     */
    private static function pendingLanguageIds(): array
    {
        global $db;

        $sql = '
            SELECT DISTINCT bisns.languages_id
              FROM ' . TABLE_BACK_IN_STOCK_NOTIFICATION_SUBSCRIPTIONS . ' bisns
              INNER JOIN ' . TABLE_PRODUCTS . ' p ON p.products_id = bisns.product_id
             WHERE p.products_quantity > 0
             ORDER BY bisns.languages_id';

        $ids = [];
        foreach ($db->Execute($sql) as $row) {
            $ids[] = (int)$row['languages_id'];
        }
        return $ids;
    }

    /**
     * @return list<array{
     *   email: string,
     *   name: string,
     *   subscription_ids: list<int>,
     *   products: list<array{product_id:int, product_model:string, name:string, type_handler:string}>
     * }>
     */
    private static function collectPendingRecipients(int $languageId, int $limit): array
    {
        global $db;

        if ($limit < 1) {
            return [];
        }

        $emailSql = '
            SELECT
                bisns.email_address, bisns.name, bisns.languages_id,
                c.customers_email_address, c.customers_firstname, c.customers_lastname
              FROM ' . TABLE_BACK_IN_STOCK_NOTIFICATION_SUBSCRIPTIONS . ' bisns
              LEFT JOIN ' . TABLE_PRODUCTS . ' p ON p.products_id = bisns.product_id
              LEFT JOIN ' . TABLE_CUSTOMERS . ' c ON c.customers_id = bisns.customer_id
             WHERE p.products_quantity > 0
               AND bisns.languages_id = ' . (int)$languageId . '
             GROUP BY
                bisns.email_address, c.customers_email_address, bisns.name, bisns.languages_id,
                c.customers_firstname, c.customers_lastname
             ORDER BY bisns.email_address, c.customers_email_address';

        $recipients = [];
        $seen = [];

        foreach ($db->Execute($emailSql) as $row) {
            if (count($recipients) >= $limit) {
                break;
            }

            $email = !empty($row['email_address'])
                ? (string)$row['email_address']
                : (string)$row['customers_email_address'];
            $emailKey = strtolower(trim($email));
            if ($emailKey === '' || isset($seen[$emailKey])) {
                continue;
            }
            $seen[$emailKey] = true;

            $name = !empty($row['customers_firstname'])
                ? trim($row['customers_firstname'] . ' ' . $row['customers_lastname'])
                : (string)$row['name'];

            $productsSql = '
                SELECT DISTINCT
                    bisns.id, bisns.product_id, pd.products_name, p.products_model, pt.type_handler
                  FROM ' . TABLE_BACK_IN_STOCK_NOTIFICATION_SUBSCRIPTIONS . ' bisns
                  LEFT JOIN ' . TABLE_CUSTOMERS . ' c ON c.customers_id = bisns.customer_id
                  LEFT JOIN ' . TABLE_PRODUCTS . ' p ON p.products_id = bisns.product_id
                  LEFT JOIN ' . TABLE_PRODUCTS_DESCRIPTION . ' pd
                         ON pd.products_id = bisns.product_id AND pd.language_id = ' . (int)$languageId . '
                  LEFT JOIN ' . TABLE_PRODUCT_TYPES . ' pt ON pt.type_id = p.products_type
                 WHERE p.products_quantity > 0
                   AND bisns.languages_id = ' . (int)$languageId . '
                   AND (
                        bisns.email_address = "' . zen_db_input($email) . '"
                     OR c.customers_email_address = "' . zen_db_input($email) . '"
                   )';

            $products = [];
            $subscriptionIds = [];
            foreach ($db->Execute($productsSql) as $product) {
                $subscriptionIds[] = (int)$product['id'];
                $handler = trim((string)($product['type_handler'] ?? ''));
                $products[] = [
                    'product_id' => (int)$product['product_id'],
                    'product_model' => (string)$product['products_model'],
                    'name' => (string)$product['products_name'],
                    'type_handler' => $handler !== '' ? $handler : 'product',
                ];
            }

            if ($subscriptionIds === []) {
                continue;
            }

            $recipients[] = [
                'email' => $email,
                'name' => $name,
                'subscription_ids' => $subscriptionIds,
                'products' => $products,
            ];
        }

        return $recipients;
    }

    /**
     * @param array{
     *   email: string,
     *   name: string,
     *   subscription_ids: list<int>,
     *   products: list<array{product_id:int, product_model:string, name:string, type_handler:string}>
     * } $recipient
     * @param array<string, string> $lang
     */
    private static function sendOne(array $recipient, int $languageId, array $lang): bool
    {
        $plain = '';
        $html = '';
        $moreThanOne = count($recipient['products']) > 1;

        foreach ($recipient['products'] as $product) {
            $page = $product['type_handler'] . '_info';
            $link = zen_catalog_href_link($page, 'products_id=' . $product['product_id']);
            $label = $product['product_model'] . ' - ' . $product['name'];

            $plain .= $label . "\n\n" . $lang['EMAIL_LINK'] . $link . "\n\n\n";
            $html .= '<p class="BackInStockNotificationProduct"><a href="' . $link . '" target="_blank">'
                . htmlentities($label, ENT_COMPAT, CHARSET) . '</a></p>' . "\n";
        }
        $plain = substr($plain, 0, max(0, strlen($plain) - 3));

        return self::mailNotification(
            $recipient['name'],
            $recipient['email'],
            $plain,
            $html,
            $languageId,
            $moreThanOne,
            $lang
        );
    }

    /**
     * @param array<string, string> $lang
     */
    private static function mailNotification(
        string $name,
        string $email,
        string $plainTextMsg,
        string $htmlMsg,
        int $languageId,
        bool $moreThanOne,
        array $lang
    ): bool {
        global $ENABLE_SSL;

        $plainParts = [];
        $htmlParts = [];

        $plainParts['EMAIL_GREETING'] = sprintf($lang['EMAIL_GREETING'], $name);
        $htmlParts['EMAIL_GREETING'] = htmlentities(sprintf($lang['EMAIL_GREETING'], $name), ENT_COMPAT, CHARSET);

        if (!$moreThanOne) {
            $plainParts['EMAIL_INTRO_1'] = $lang['EMAIL_INTRO_SINGULAR1'];
            $plainParts['EMAIL_INTRO_2'] = $lang['EMAIL_INTRO_SINGULAR2'];
            $htmlParts['EMAIL_INTRO_1'] = $lang['EMAIL_INTRO_SINGULAR1'];
            $htmlParts['EMAIL_INTRO_2'] = $lang['EMAIL_INTRO_SINGULAR2'];
            $plainParts['PRODUCTS_DETAIL_TITLE'] = $lang['PRODUCTS_DETAIL_TITLE_SINGULAR'];
            $htmlParts['PRODUCTS_DETAIL_TITLE'] = $lang['PRODUCTS_DETAIL_TITLE_SINGULAR'];
        } else {
            $plainParts['EMAIL_INTRO_1'] = $lang['EMAIL_INTRO_PLURAL1'];
            $plainParts['EMAIL_INTRO_2'] = $lang['EMAIL_INTRO_PLURAL2'];
            $htmlParts['EMAIL_INTRO_1'] = $lang['EMAIL_INTRO_PLURAL1'];
            $htmlParts['EMAIL_INTRO_2'] = $lang['EMAIL_INTRO_PLURAL2'];
            $plainParts['PRODUCTS_DETAIL_TITLE'] = $lang['PRODUCTS_DETAIL_TITLE_PLURAL'];
            $htmlParts['PRODUCTS_DETAIL_TITLE'] = $lang['PRODUCTS_DETAIL_TITLE_PLURAL'];
        }

        $ssl = (!empty($ENABLE_SSL) && $ENABLE_SSL === 'true') ? 'SSL' : 'NONSSL';
        $plainParts['STORE_URL'] = HTTP_CATALOG_SERVER . DIR_WS_CATALOG;
        $plainParts['STORE_ACCOUNT_URL'] = zen_catalog_href_link(FILENAME_ACCOUNT, '', $ssl);
        $plainParts['STORE_CONTACT_URL'] = zen_catalog_href_link(FILENAME_CONTACT_US);
        $htmlParts['STORE_URL'] = $plainParts['STORE_URL'];
        $htmlParts['STORE_ACCOUNT_URL'] = $plainParts['STORE_ACCOUNT_URL'];
        $htmlParts['STORE_CONTACT_URL'] = $plainParts['STORE_CONTACT_URL'];

        $plainParts['PRODUCTS_DETAIL'] = $plainTextMsg;
        $htmlParts['PRODUCTS_DETAIL'] = '<table class="product-details" border="0" width="100%" cellspacing="0" cellpadding="2">'
            . $htmlMsg . '</table>';

        $disclaimer = defined('EMAIL_DISCLAIMER') ? EMAIL_DISCLAIMER : $lang['EMAIL_DISCLAIMER'];
        $plainParts['EMAIL_DISCLAIMER'] = "\n-----\n" . sprintf($disclaimer, STORE_OWNER_EMAIL_ADDRESS) . "\n\n";
        if (defined('EMAIL_FOOTER_COPYRIGHT')) {
            $plainParts['EMAIL_DISCLAIMER'] .= "\n-----\n" . EMAIL_FOOTER_COPYRIGHT . "\n\n";
        }
        $htmlParts['EMAIL_DISCLAIMER'] = sprintf(
            $disclaimer,
            '<a href="mailto:' . STORE_OWNER_EMAIL_ADDRESS . '">' . STORE_OWNER_EMAIL_ADDRESS . ' </a>'
        );

        $langCode = self::languageCode($languageId);
        $languageFolder = (strtolower($langCode) === 'en') ? '' : strtolower($langCode) . '/';
        $templateFile = DIR_FS_EMAIL_TEMPLATES . $languageFolder . 'email_template_back_in_stock_notification.txt';
        if (!is_file($templateFile) && $languageFolder !== '') {
            $templateFile = DIR_FS_EMAIL_TEMPLATES . 'email_template_back_in_stock_notification.txt';
        }
        if (!is_file($templateFile)) {
            return false;
        }

        $textSource = (string)file_get_contents($templateFile);
        foreach ($plainParts as $key => $value) {
            $textSource = str_replace('$' . $key, $value, $textSource);
        }

        $previousCode = $_SESSION['languages_code'] ?? null;
        $previousId = $_SESSION['languages_id'] ?? null;
        $_SESSION['languages_code'] = $langCode;
        $_SESSION['languages_id'] = $languageId;

        $error = zen_mail(
            $name,
            $email,
            $lang['EMAIL_BACK_IN_STOCK_NOTIFICATIONS_SUBJECT'],
            $textSource,
            STORE_NAME,
            EMAIL_FROM,
            $htmlParts,
            'back_in_stock_notification'
        );

        if ($previousCode !== null) {
            $_SESSION['languages_code'] = $previousCode;
        }
        if ($previousId !== null) {
            $_SESSION['languages_id'] = $previousId;
        }

        return $error === '';
    }

    /**
     * @param list<int> $ids
     */
    private static function deleteSubscriptionIds(array $ids): void
    {
        global $db;

        $ids = array_values(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0));
        if ($ids === []) {
            return;
        }

        $db->Execute(
            'DELETE FROM ' . TABLE_BACK_IN_STOCK_NOTIFICATION_SUBSCRIPTIONS
            . ' WHERE id IN (' . implode(',', $ids) . ')'
        );
    }

    /**
     * @return array<string, string>
     */
    private static function languageStrings(int $languageId): array
    {
        $fallbacks = [
            'EMAIL_GREETING' => 'Dear %s,',
            'EMAIL_INTRO_SINGULAR1' => 'We have restocked a product you asked to be notified about.',
            'EMAIL_INTRO_SINGULAR2' => 'Please check it out before it goes out of stock again!',
            'EMAIL_INTRO_PLURAL1' => 'We have restocked several products you asked to be notified about.',
            'EMAIL_INTRO_PLURAL2' => 'Please check them out before they go out of stock again!',
            'PRODUCTS_DETAIL_TITLE_SINGULAR' => 'Product Back In Stock',
            'PRODUCTS_DETAIL_TITLE_PLURAL' => 'Products Back In Stock',
            'EMAIL_LINK' => 'Link: ',
            'EMAIL_BACK_IN_STOCK_NOTIFICATIONS_SUBJECT' => (defined('STORE_NAME') ? STORE_NAME . ' ' : '') . 'Back In Stock Notification',
            'EMAIL_DISCLAIMER' => 'If you did not request this notification, please contact %s',
        ];

        $candidates = [
            self::pluginAdminLangPath(self::languageDirectory($languageId)),
            self::pluginAdminLangPath('english'),
        ];

        foreach ($candidates as $path) {
            if (!is_file($path)) {
                continue;
            }
            $define = include $path;
            if (!is_array($define)) {
                continue;
            }
            foreach ($fallbacks as $key => $default) {
                if (isset($define[$key]) && is_string($define[$key])) {
                    $fallbacks[$key] = $define[$key];
                }
            }
            break;
        }

        return $fallbacks;
    }

    private static function pluginAdminLangPath(string $languageDirectory): string
    {
        static $pluginRoot = null;
        if ($pluginRoot === null) {
            // .../vX.Y.Z/catalog/includes/classes -> vX.Y.Z
            $pluginRoot = dirname(__DIR__, 3);
        }
        return $pluginRoot . '/admin/includes/languages/' . $languageDirectory . '/lang.back_in_stock_notifications.php';
    }

    /**
     * @return array{code:string, directory:string}
     */
    private static function languageMeta(int $languageId): array
    {
        global $db;

        static $cache = [];
        if (isset($cache[$languageId])) {
            return $cache[$languageId];
        }

        $row = $db->Execute(
            'SELECT directory, code FROM ' . TABLE_LANGUAGES . ' WHERE languages_id = ' . (int)$languageId . ' LIMIT 1'
        );
        $cache[$languageId] = [
            'code' => (!$row->EOF && $row->fields['code'] !== '') ? (string)$row->fields['code'] : 'en',
            'directory' => (!$row->EOF && $row->fields['directory'] !== '') ? (string)$row->fields['directory'] : 'english',
        ];
        return $cache[$languageId];
    }

    private static function languageCode(int $languageId): string
    {
        return self::languageMeta($languageId)['code'];
    }

    private static function languageDirectory(int $languageId): string
    {
        return self::languageMeta($languageId)['directory'];
    }

    private static function statePath(): string
    {
        return DIR_FS_LOGS . '/' . self::STATE_FILENAME;
    }

    /**
     * @return array{last_run:int, hour_start:int, hour_count:int}
     */
    private static function loadState(): array
    {
        $defaults = ['last_run' => 0, 'hour_start' => 0, 'hour_count' => 0];
        $path = self::statePath();
        if (!is_file($path)) {
            return $defaults;
        }
        $raw = file_get_contents($path);
        if ($raw === false || $raw === '') {
            return $defaults;
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return $defaults;
        }
        return [
            'last_run' => (int)($data['last_run'] ?? 0),
            'hour_start' => (int)($data['hour_start'] ?? 0),
            'hour_count' => (int)($data['hour_count'] ?? 0),
        ];
    }

    /**
     * @param array{last_run:int, hour_start:int, hour_count:int} $state
     */
    private static function saveState(array $state): void
    {
        $path = self::statePath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        @file_put_contents(
            $path,
            json_encode($state, JSON_PRETTY_PRINT),
            LOCK_EX
        );
    }

    /**
     * @return array{ok:bool, skipped?:string, sent:int, failed:int, remaining_hour:int, message:string}
     */
    private static function result(
        bool $ok,
        int $sent,
        int $failed,
        int $remainingHour,
        string $message,
        ?string $skipped = null
    ): array {
        $out = [
            'ok' => $ok,
            'sent' => $sent,
            'failed' => $failed,
            'remaining_hour' => $remainingHour,
            'message' => $message,
        ];
        if ($skipped !== null) {
            $out['skipped'] = $skipped;
        }
        return $out;
    }
}
