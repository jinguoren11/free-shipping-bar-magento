<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model\Authorization;

/**
 * Address and public key of the GetDropFlow license server. Public keys are safe to ship (same key as the other GetDropFlow plugins).
 */
class ServerKey
{
    public const BASE_URL = 'https://license.getdropflow.com';
    public const PUBLIC_KEY_BASE64 = 'hEa289v4xzpVxiFRoGNIwyTix7GkyUuUmBqWtjblYGM=';
    /** Short product name sent to /v1/link/start (the account's free membership is used). */
    public const PRODUCT = 'shipping-bar';
    /** An answer older than this is no longer "valid now" (offline rules decide). */
    public const MAX_AGE_SECONDS = 172800;
    /** Config path of the optional server address override (no admin field; set with bin/magento config:set, e.g. for a test server). */
    public const CONFIG_BASE_URL = 'getdropflow_fsb/advanced/server_base_url';

    /**
     * The server address to use: the configured override when it is a plain https address (no user info, query or
     * fragment), otherwise the built-in live server. Anything unusable falls back silently to the default.
     *
     * @param string|null $configured
     * @return string
     */
    public static function resolveBaseUrl(?string $configured): string
    {
        $value = rtrim(trim((string) $configured), '/');
        if ($value === '' || strpos($value, 'https://') !== 0) {
            return self::BASE_URL;
        }
        $parts = parse_url($value);
        if ($parts === false || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment'])
            || preg_match('/[\s\x00-\x1f]/', $value)
        ) {
            return self::BASE_URL;
        }
        return $value;
    }
}
