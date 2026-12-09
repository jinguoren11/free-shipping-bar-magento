<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

// COPY of dropshipkit src/Referral/ReferralClient.php (namespace line and one use line differ only). Change the original, then copy again.

namespace GetDropFlow\FreeShippingBar\Model\Network\Referral;

/**
 * web/133: the one place that talks to the website about referral codes: enter a friend's code, and read my own code with the numbers to show. Used by every plugin that has a
 * license page (GetDropFlow Admin, Personalizer, Social), so none of them writes this again. Never throws; the server decides everything.
 */
final class ReferralClient
{
    /**
     * @param \Closure(string,string,array<string,string>,string):array{0:int,1:string} $send method, url, headers, body => [status, body]; throws when the server cannot be reached.
     *        A closure (not a transport class) because the plugins are installed alone and each has its own HTTP classes; this file depends on nothing.
     */
    public function __construct(private readonly \Closure $send)
    {
    }

    /**
     * What a person typed, cleaned like the server does it: blanks, hyphens and the usual quotes / full stops removed. A merchant referral code is 6 characters (capital letters and
     * digits, no look-alikes), a promoter id 8 to 16 letters and digits: both go through the same box, the server finds out which. Returns '' when it can be neither.
     */
    public static function normalise(string $code): string
    {
        $code = preg_replace('/[\s"\'`.,;:!?()\[\]<>\x{201C}\x{201D}\x{2018}\x{2019}-]+/u', '', $code) ?? '';
        if (preg_match('/^[A-Za-z2-9]{6}$/', $code) === 1) {
            return strtoupper($code);
        }

        return preg_match('/^[A-Za-z0-9]{8,16}$/', $code) === 1 ? strtolower($code) : '';
    }

    /** @return string one of the ReferralApi words (OK = merchant code accepted, OK_PROMOTER = recognised as a promoter id) */
    public function redeem(string $baseUrl, ?string $key, string $domain, string $code, string $source = 'magento', string $termsVersion = ''): string
    {
        $code = self::normalise($code);
        if ($code === '') {
            return ReferralApi::BAD_CODE;
        }
        if ($key === null || $key === '') {
            return ReferralApi::NO_KEY;
        }
        $url = rtrim($baseUrl, '/');
        if ($domain === '' || !str_starts_with($url, 'https://')) {
            return ReferralApi::NOT_CONFIGURED;
        }
        try {
            $payload = ['license_key' => $key, 'domain' => $domain, 'code' => $code, 'source' => $source];
            if ($termsVersion !== '') {
                $payload['terms_version'] = $termsVersion;
            }
            // the key goes in the body of this one https call (the website's route reads it there); it is never logged
            [$status, $text] = ($this->send)('POST', $url . ReferralApi::PATH_REDEEM, ['Content-Type' => 'application/json'], json_encode($payload, JSON_THROW_ON_ERROR));
        } catch (\Throwable) {
            return ReferralApi::UNREACHABLE;
        }
        $body = json_decode($text, true);
        if ($status === 200) {
            return is_array($body) && ($body['recognized'] ?? '') === 'promoter_id' ? ReferralApi::OK_PROMOTER : ReferralApi::OK;
        }
        if ($status === 429 && !(is_array($body) && ($body['error'] ?? '') === 'locked')) {
            return ReferralApi::RATE_LIMITED;
        }
        $error = is_array($body) && is_string($body['error'] ?? null) ? $body['error'] : '';

        return ReferralApi::ERRORS[$error] ?? ReferralApi::FAILED;
    }

    /**
     * My own code and the numbers for the "invite friends" block. null = show nothing (switch off, no key, server unreachable, or the interface is not there yet).
     *
     * @return array{code:string,windowHours:int,referrerMonths:int,refereeMonths:int}|null
     */
    public function info(string $baseUrl, ?string $key, string $domain): ?array
    {
        $url = rtrim($baseUrl, '/');
        if ($key === null || $key === '' || $domain === '' || !str_starts_with($url, 'https://')) {
            return null;
        }
        try {
            [$status, $text] = ($this->send)('POST', $url . ReferralApi::PATH_INFO, ['Content-Type' => 'application/json'], json_encode(['license_key' => $key, 'domain' => $domain], JSON_THROW_ON_ERROR));
        } catch (\Throwable) {
            return null;
        }
        if ($status !== 200) {
            return null;
        }
        $d = json_decode($text, true);
        if (!is_array($d) || ($d['enabled'] ?? false) !== true) {
            return null;
        }
        $code = is_string($d['code'] ?? null) && preg_match('/^[A-Z2-9]{6}$/', $d['code']) === 1 ? $d['code'] : '';
        if ($code === '') {
            return null;
        }
        $n = static fn (mixed $v, int $max): int => is_int($v) && $v >= 0 && $v <= $max ? $v : 0;

        return ['code' => $code, 'windowHours' => $n($d['window_hours'] ?? null, 8760), 'referrerMonths' => $n($d['referrer_months'] ?? null, 120), 'refereeMonths' => $n($d['referee_months'] ?? null, 120)];
    }

    /**
     * web/153: the cards of the plugins (my invite code + link, the promoter link, and the owner's "what you get" texts), read from the same status call. null = show nothing:
     * programme off, cards switched off on the website (no `cards` field), no key, server unreachable, or an answer that does not fit. A block whose data is missing or odd is left
     * out, never shown empty. Every string is cut to a safe size here; the page escapes it again.
     *
     * @return array{invite:array{code:string,url:string,benefit:array{zh:string,en:string,es:string}},promoter:array{state:string,link:string,applyUrl:string,benefit:array{zh:string,en:string,es:string}}|null}|null
     */
    public function cards(string $baseUrl, ?string $key, string $domain, ?array $stats = null, string $lang = 'en', ?string $shopName = null): ?array
    {
        $url = rtrim($baseUrl, '/');
        if ($key === null || $key === '' || $domain === '' || !str_starts_with($url, 'https://')) {
            return null;
        }
        try {
            [$status, $text] = ($this->send)('POST', $url . ReferralApi::PATH_INFO, ['Content-Type' => 'application/json'], json_encode(['license_key' => $key, 'domain' => $domain] + ($stats === null ? [] : ['stats' => $stats, 'lang' => $lang] + ($shopName === null || $shopName === '' ? [] : ['shop_name' => mb_substr($shopName, 0, 40)])), JSON_THROW_ON_ERROR));
        } catch (\Throwable) {
            return null;
        }
        $d = $status === 200 ? json_decode($text, true) : null;

        return is_array($d) ? self::cardsFrom($d) : null;
    }

    /**
     * The card data out of a status answer (also used by the tests with a plain array).
     *
     * @param array<string,mixed> $d
     * @return array{invite:array{code:string,url:string,benefit:array{zh:string,en:string,es:string}},promoter:array{state:string,link:string,applyUrl:string,benefit:array{zh:string,en:string,es:string}}|null}|null
     */
    public static function cardsFrom(array $d): ?array
    {
        if (($d['enabled'] ?? false) !== true || ($d['cards'] ?? false) !== true || !is_array($d['invite'] ?? null)) {
            return null;
        }
        $inv = $d['invite'];
        $code = is_string($inv['code'] ?? null) && preg_match('/^[A-Z2-9]{6}$/', $inv['code']) === 1 ? $inv['code'] : '';
        $link = self::httpsUrl($inv['url'] ?? null);
        if ($code === '' || $link === '') {
            return null;
        }
        $out = ['invite' => ['code' => $code, 'url' => $link, 'benefit' => self::benefit($inv['benefit'] ?? null), 'level' => self::level(is_array($inv['tier'] ?? null) ? ($inv['tier']['level'] ?? null) : null), 'progress' => self::progress($inv['tier'] ?? null), 'lifetime' => self::lifetime($inv['lifetime'] ?? null), 'sharePrompt' => self::benefit($inv['share_prompt'] ?? null), 'shareCard' => self::shareCard($inv['share_card'] ?? null)], 'promoter' => null];
        $p = $d['promoter'] ?? null;
        if (is_array($p) && in_array($p['state'] ?? null, ['active', 'can_apply', 'pending'], true)) {
            $plink = self::httpsUrl($p['link'] ?? null);
            $apply = self::httpsUrl($p['apply_url'] ?? null);
            if ($p['state'] !== 'active' || $plink !== '') {
                $out['promoter'] = ['state' => $p['state'], 'link' => $plink, 'applyUrl' => $apply, 'benefit' => self::benefit($p['benefit'] ?? null), 'level' => self::level($p['level'] ?? null)];
            }
        }

        return $out;
    }

    /**
     * web/187: the cards as the plugins keep them in their cache (the output of {@see cardsFrom()}), checked once more like an answer of the server. The old per-plugin copies of this
     * mapping dropped the progress, the level-4 block and the share words on the way out of the cache; ONE function here keeps them all.
     *
     * @param mixed $c
     * @return array<string,mixed>|null
     */
    public static function cardsFromCache(mixed $c): ?array
    {
        if (!is_array($c) || !is_array($c['invite'] ?? null)) {
            return null;
        }
        $i = $c['invite'];
        $pg = is_array($i['progress'] ?? null) ? $i['progress'] : null;
        $lf = is_array($i['lifetime'] ?? null) ? $i['lifetime'] : null;
        $p = is_array($c['promoter'] ?? null) ? $c['promoter'] : null;

        return self::cardsFrom([
            'enabled' => true,
            'cards' => true,
            'invite' => [
                'code' => $i['code'] ?? null,
                'url' => $i['url'] ?? null,
                'benefit' => $i['benefit'] ?? null,
                'tier' => ['level' => $i['level'] ?? 0] + ($pg === null ? [] : ['invited' => $pg['invited'] ?? null, 'next' => ['level' => $pg['nextLevel'] ?? null, 'remaining' => $pg['remaining'] ?? null]]),
                'lifetime' => $lf === null ? null : ['granted' => $lf['granted'] ?? false, 'count' => $lf['count'] ?? null, 'threshold' => $lf['threshold'] ?? null, 'remaining' => $lf['remaining'] ?? null, 'min_paid_months' => $lf['months'] ?? null],
                'share_prompt' => $i['sharePrompt'] ?? null,
                'share_card' => $i['shareCard'] ?? null,
            ],
            'promoter' => $p === null ? null : ['state' => $p['state'] ?? null, 'link' => $p['link'] ?? null, 'apply_url' => $p['applyUrl'] ?? null, 'benefit' => $p['benefit'] ?? null, 'level' => $p['level'] ?? 0],
        ]);
    }

    /**
     * web/186: how many friends were invited and how many more the next level needs (null = the levels are off / nothing to say)
     *
     * @return array{invited:int,nextLevel:int,remaining:int}|null
     */
    private static function progress(mixed $t): ?array
    {
        if (!is_array($t) || !is_int($t['invited'] ?? null) || !is_array($t['next'] ?? null)) {
            return null;
        }
        $n = $t['next'];
        if (!is_int($n['level'] ?? null) || !is_int($n['remaining'] ?? null)) {
            return null;
        }

        return ['invited' => max(0, min(1000000, $t['invited'])), 'nextLevel' => max(1, min(4, $n['level'])), 'remaining' => max(0, min(1000000, $n['remaining']))];
    }

    /**
     * web/186: level 4 "free for life": given or not, how many friends count now and how many are needed, the rule in months (null = off)
     *
     * @return array{granted:bool,count:int,threshold:int,remaining:int,months:int}|null
     */
    private static function lifetime(mixed $l): ?array
    {
        if (!is_array($l) || !is_int($l['count'] ?? null) || !is_int($l['threshold'] ?? null) || !is_int($l['remaining'] ?? null)) {
            return null;
        }

        return ['granted' => ($l['granted'] ?? false) === true, 'count' => max(0, min(1000000, $l['count'])), 'threshold' => max(1, min(1000000, $l['threshold'])), 'remaining' => max(0, min(1000000, $l['remaining'])), 'months' => is_int($l['min_paid_months'] ?? null) ? max(1, min(120, $l['min_paid_months'])) : 6];
    }

    /**
     * web/188: the "brag card" spec of the server (numbers, title, QR modules, stamp), checked field by field; null when anything is off. It is only DRAWN by share-card.js; no number in it is ever made here.
     *
     * @return array<string,mixed>|null
     */
    public static function shareCard(mixed $c): ?array
    {
        $str = static fn (mixed $x, int $max): ?string => is_string($x) && mb_strlen($x) <= $max ? trim(preg_replace('/[\x00-\x1f<>"\']+/u', ' ', $x) ?? '') : null;
        if (!is_array($c) || ($c['v'] ?? null) !== 1 || !in_array($c['lang'] ?? null, ['en', 'zh', 'es'], true) || !is_array($c['fields'] ?? null) || !is_array($c['invite'] ?? null) || !is_array($c['qr'] ?? null) || !is_array($c['text'] ?? null)) {
            return null;
        }
        $fields = [];
        foreach (array_slice(array_values($c['fields']), 0, 7) as $f) {
            $label = is_array($f) ? $str($f['label'] ?? null, 40) : null;
            $value = is_array($f) ? $str($f['value'] ?? null, 24) : null;
            if ($label === null || $value === null || !in_array($f['key'] ?? null, ['orders', 'profit', 'revenue', 'products', 'time', 'posts', 'designs'], true)) {
                return null;
            }
            $fields[] = ['key' => $f['key'], 'label' => $label, 'value' => $value, 'on' => ($f['on'] ?? false) === true];
        }
        $url = self::httpsUrl($c['invite']['url'] ?? null);
        $code = is_string($c['invite']['code'] ?? null) && preg_match('/^[A-Z2-9]{6}$/', $c['invite']['code']) === 1 ? $c['invite']['code'] : '';
        $qr = array_values($c['qr']);
        $n = count($qr);
        if ($url === '' || $code === '' || $n < 21 || $n > 53 || ($n - 17) % 4 !== 0) {
            return null;
        }
        foreach ($qr as $row) {
            if (!is_string($row) || strlen($row) !== $n || preg_match('/^[01]+$/', $row) !== 1) {
                return null;
            }
        }
        $text = [];
        foreach (['scan', 'perk', 'code', 'stamp', 'mileCap'] as $k) {
            $v = $str($c['text'][$k] ?? null, 120);
            if ($v === null || $v === '') {
                return null;
            }
            $text[$k] = $v;
        }
        $title = $str($c['title'] ?? null, 60);
        $stamp = $c['stamp'] ?? null;
        if ($title === null || $title === '' || !is_string($stamp) || preg_match('/^[A-Za-z0-9_-]{10}$/', $stamp) !== 1) {
            return null;
        }
        $m = $c['milestone'] ?? null;
        $milestone = null;
        if (is_array($m) && is_string($m['id'] ?? null) && preg_match('/^[a-z0-9_]{1,24}$/', $m['id']) === 1) {
            $mt = $str($m['text'] ?? null, 80);
            $mp = $str($m['prompt'] ?? null, 200);
            $milestone = $mt === null || $mp === null ? null : ['id' => $m['id'], 'text' => $mt, 'prompt' => $mp];
        }
        $shop = is_string($c['shop'] ?? null) ? $str($c['shop'], 40) : null;

        return ['v' => 1, 'lang' => $c['lang'], 'brand' => 'GetDropFlow', 'title' => $title, 'tier' => max(0, min(5, (int) ($c['tier'] ?? 0))), 'milestone' => $milestone, 'fields' => $fields, 'shop' => $shop === '' ? null : $shop,
            'invite' => ['url' => $url, 'code' => $code], 'qr' => $qr, 'text' => $text, 'stamp' => $stamp];
    }

    /** web/181: the level of the member (0 = none / not shown, 1..3) */
    private static function level(mixed $v): int
    {
        return is_int($v) && $v >= 1 && $v <= 3 ? $v : 0;
    }

    private static function httpsUrl(mixed $v): string
    {
        return is_string($v) && strlen($v) <= 300 && preg_match('#^https://[A-Za-z0-9.-]+(/[A-Za-z0-9._~:/?\#\[\]@!$&\'()*+,;=%-]*)?$#', $v) === 1 ? $v : '';
    }

    /** @return array{zh:string,en:string,es:string} */
    private static function benefit(mixed $v): array
    {
        $one = static fn (mixed $x): string => is_string($x) ? mb_substr(trim(preg_replace('/[\x00-\x1f<>]+/u', ' ', $x) ?? ''), 0, 300) : '';
        $v = is_array($v) ? $v : [];

        return ['zh' => $one($v['zh'] ?? null), 'en' => $one($v['en'] ?? null), 'es' => $one($v['es'] ?? null)];
    }
}
