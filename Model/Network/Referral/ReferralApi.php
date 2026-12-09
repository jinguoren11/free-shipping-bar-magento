<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

// COPY of dropshipkit src/Referral/ReferralApi.php (namespace line and one use line differ only). Change the original, then copy again.

namespace GetDropFlow\FreeShippingBar\Model\Network\Referral;

/**
 * web/133 + web/135: EVERYTHING the plugins know about the website's referral interface, in one file (paths, words, public pages). When the interface changes, only this file changes.
 *
 * The interface (license-server/src/referralApp.ts, docs/design/referral-api.md): both routes are POST with the license key (or the site token) in the JSON body, over https:
 *  - POST /v1/referral/redeem {license_key, domain, code, source, terms_version?}: the ONE box. The code may be a merchant referral code or a promoter id; the server finds out which.
 *  - POST /v1/referral/status {license_key, domain}: whether the box is open, plus the data of the "invite friends" block (my code, link, numbers, share text).
 */
final class ReferralApi
{
    public const PATH_REDEEM = '/v1/referral/redeem';
    public const PATH_INFO = '/v1/referral/status';

    /**
     * The website (the license server's address is a different host); the link carries the code in ?rc= so the account page prefills the box. These links are printed only inside the
     * website-only regions of the templates (the Marketplace package takes those out), so nothing in a Marketplace install sends a merchant to our website. The host is kept as a
     * bare name on purpose: this file is part of the shared library that goes into every package.
     */
    public const HOST = 'getdropflow.com';
    public const SIGNUP_PATH = '/account/referral/';
    public const TERMS_PATH = '/referral-terms/';
    public const AFFILIATE_TERMS_PATH = '/affiliate-terms/';

    /** fixed words returned by {@see ReferralClient::redeem()}; the plugins map them to sentences, never show the server's own words */
    public const OK = 'referral_ok';
    public const OK_PROMOTER = 'referral_ok_promoter';
    public const BAD_CODE = 'referral_bad_code';
    public const ALREADY = 'referral_already';
    public const BOUND = 'referral_bound';
    public const SELF = 'referral_self';
    public const SAME = 'referral_same';
    public const WINDOW = 'referral_window';
    public const OFF = 'referral_off';
    public const EXPIRED = 'referral_expired';
    public const LIMIT = 'referral_limit';
    public const TERMS = 'referral_terms';
    public const FAILED = 'referral_failed';
    public const NO_KEY = 'no_key';
    public const NOT_CONFIGURED = 'not_configured';
    public const UNREACHABLE = 'unreachable';
    public const UNKNOWN_KEY = 'unknown_key';
    public const RATE_LIMITED = 'rate_limited';

    /** server error word => plugin word. Every anti-fraud rule answers `not_eligible` (the server never says which): shown as one plain sentence. */
    public const ERRORS = [
        'disabled' => self::OFF,
        'unknown_code' => self::BAD_CODE,
        'already_redeemed' => self::ALREADY,
        'bound_to_affiliate' => self::BOUND,
        'bound_to_invite' => self::BOUND,
        'own_code' => self::SELF,
        'not_eligible' => self::SAME,
        'window_closed' => self::WINDOW,
        'locked' => self::LIMIT,
        'terms_required' => self::TERMS,
        'not_a_member' => self::UNKNOWN_KEY,
    ];

    /** 'zh_Hans_CN' / 'zh_CN' => zh, 'es_*' => es, everything else => en */
    public static function lang(string $locale): string
    {
        $l = strtolower(substr($locale, 0, 2));

        return $l === 'zh' || $l === 'es' ? $l : 'en';
    }

    /** web/393: the language of the invite card words (36): the admin locale as the language code of ReferralBox / ReferralCardWords; zh / es / en as before, anything unknown => en */
    public static function cardLang(string $locale): string
    {
        $loc = str_replace('-', '_', $locale);
        $l = strtolower(substr($loc, 0, 2));
        if ($l === 'zh') {
            return preg_match('/^zh_(Hant|TW|HK|MO)/i', $loc) === 1 ? 'zhTW' : 'zh';
        }
        if ($l === 'pt') {
            return preg_match('/^pt_(BR)/i', $loc) === 1 ? 'ptBR' : 'ptPT';
        }
        if ($l === 'no' || $l === 'nn') {
            return 'nb';
        }
        $all = ['en', 'es', 'fr', 'de', 'it', 'tr', 'nl', 'pl', 'ru', 'ja', 'ko', 'id', 'vi', 'th', 'cs', 'hu', 'ro', 'el', 'bg', 'hr', 'sk', 'sl', 'sv', 'da', 'nb', 'fi', 'lt', 'ms', 'hi', 'ar', 'he', 'ur'];

        return in_array($l, $all, true) ? $l : 'en';
    }

    public static function termsUrl(string $lang): string
    {
        return 'https://' . self::HOST . '/' . $lang . self::TERMS_PATH;
    }

    public static function signupUrl(string $lang, string $code): string
    {
        return 'https://' . self::HOST . '/' . $lang . self::SIGNUP_PATH . '?rc=' . rawurlencode($code);
    }
}
