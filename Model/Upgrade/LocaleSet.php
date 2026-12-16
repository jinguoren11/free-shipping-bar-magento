<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model\Upgrade;

/**
 * The languages setup:static-content:deploy must be run for after an upgrade: en_US, the language of every store
 * view, the default language, and the interface language of every admin user (admin_user.interface_locale).
 * Without the admin languages the settings page of an admin who uses es_ES or zh_Hans_CN asks for JS files that
 * were never deployed for that language (404). web/1001 N992-1.
 */
class LocaleSet
{
    /**
     * @param string[] $storeLocales general/locale/code of the store views and the default scope
     * @param string[] $adminLocales interface_locale of the admin users (empty / null entries are skipped)
     * @param string[] $moduleLocales languages the module itself is translated into (see shipped()). An admin can
     *     switch the interface language at the login page or in the account settings; such a language is not
     *     always in admin_user (web/1019, asus-1015 problem 2), but the module's own cards must never be blank in it.
     * @return string[] en_US first, then the others, each once, only valid codes (de_DE, es_ES, zh_Hans_CN ...)
     */
    public static function merge(array $storeLocales, array $adminLocales, array $moduleLocales = []): array
    {
        $out = ['en_US' => 'en_US'];
        foreach (array_merge($storeLocales, $adminLocales, $moduleLocales) as $code) {
            $code = trim((string) $code);
            if (self::isValid($code)) {
                $out[$code] = $code;
            }
        }
        return array_values($out);
    }

    /**
     * Language code such as en_US, es_ES or zh_Hans_CN. Nothing else may reach the command line.
     *
     * @param string $code
     * @return bool
     */
    public static function isValid(string $code): bool
    {
        return preg_match('/^[a-z]{2,3}(?:_[A-Z][a-z]{3})?_[A-Z]{2}$/D', $code) === 1;
    }

    /**
     * The languages the module ships a translation for: one i18n/<code>.csv per language.
     *
     * @param string $moduleDir folder of the module
     * @return string[]
     */
    public static function shipped(string $moduleDir): array
    {
        $codes = [];
        foreach (glob(rtrim($moduleDir, '/') . '/i18n/*.csv') ?: [] as $file) {
            $code = basename($file, '.csv');
            if (self::isValid($code)) {
                $codes[] = $code;
            }
        }
        sort($codes);
        return $codes;
    }
}
