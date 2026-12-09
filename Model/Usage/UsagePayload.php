<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 * GENERATED COPY of magento/app/code/DropshipKit/Personalizer/Model/Usage/UsagePayload.php (dropshipkit) by build/sync-shared-components.php. Do not edit here: change the original and run the script.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model\Usage;

/**
 * Task web/061: builds the body of POST /v1/usage/report. A WHITELIST: only the fields below can ever leave the store, whatever the context returns.
 * Never in it: buyer data, orders, product names or prices, e-mail, any address other than the store domain (the domain is in the body of the request, see UsageReporter).
 * The server (license-server/src/usage.ts) applies the same whitelist again; a test feeds this body to the real server function.
 */
final class UsagePayload
{
    /** the only usage keys the server accepts (USAGE_KEYS in license-server/src/usage.ts) */
    public const USAGE_KEYS = ['core.imported_products', 'core.orders_via_plugin', 'personalizer.print_items_month', 'social.posts_month'];
    public const PLATFORM = 'magento';
    public const VALUE_MAX = 1_000_000_000;

    private const VERSION = '/^[0-9][0-9A-Za-z.+_-]{0,31}$/';
    private const LOCALE = '/^[A-Za-z]{2,3}(?:[_-][A-Za-z0-9]{2,4})?$/';

    /** @return array<string,mixed> the report fields (without the store domain and the credential) */
    public static function build(UsageContext $c): array
    {
        $body = ['platform' => self::PLATFORM];
        foreach (['plugin_version' => $c->pluginVersion(), 'magento_version' => $c->magentoVersion(), 'php_version' => $c->phpVersion()] as $field => $value) {
            $value = trim($value);
            if (preg_match(self::VERSION, $value) === 1) {
                $body[$field] = $value;
            }
        }
        $country = strtoupper(trim($c->country()));
        if (preg_match('/^[A-Z]{2}$/', $country) === 1) {
            $body['country'] = $country;
        }
        $locale = trim($c->locale());
        if (preg_match(self::LOCALE, $locale) === 1) {
            $body['locale'] = str_replace('-', '_', $locale);
        }
        $usage = [];
        foreach ($c->usage() as $key => $value) {
            if (in_array($key, self::USAGE_KEYS, true) && is_int($value) && $value >= 0 && $value <= self::VALUE_MAX) {
                $usage[$key] = $value;
            }
        }
        ksort($usage);
        if ($usage !== []) {
            $body['usage'] = $usage;
        }

        return $body;
    }

    /** the plain text the settings page shows under "View what will be sent": one `name: value` line per field, the usage numbers one per line */
    public static function describe(array $body): string
    {
        $lines = [];
        foreach ($body as $name => $value) {
            if ($name === 'usage' && is_array($value)) {
                foreach ($value as $key => $n) {
                    $lines[] = 'usage.' . $key . ': ' . $n;
                }
                continue;
            }
            $lines[] = $name . ': ' . (is_scalar($value) ? (string) $value : '');
        }

        return implode("\n", $lines);
    }
}
