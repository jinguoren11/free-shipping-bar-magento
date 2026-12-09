<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

// COPY of dropshipkit src/Announcements/AnnouncementsFeed.php (namespace line and one use line differ only). Change the original, then copy again.

namespace GetDropFlow\FreeShippingBar\Model\Network\Announcements;

use GetDropFlow\FreeShippingBar\Model\Network\SignedResponse;

/**
 * web/343: the announcements and the promo card for the plugins that have no GetDropFlow Admin module of their own (Social, Personalizer). The source is the SAME one the core
 * Admin module uses: GET /v1/announcements (published in the website back office, signed, only for a running membership). One back office, no new endpoint.
 *
 * The checks are those of DropshipKit\Admin\Model\Support\AnnouncementParser (signature first, then the shape, https links only, image hosts from a built-in list). A test
 * (tests/Announcements/AnnouncementsFeedParityTest.php) feeds both parsers the same answers so that the two can not drift apart.
 * Nothing here throws: any problem is "nothing to show".
 */
final class AnnouncementsFeed
{
    public const MAX_ITEMS = 20;
    public const TITLE_MAX = 200;
    public const URL_MAX = 500;
    public const BODY_MAX = 400;
    public const BUTTON_MAX = 60;
    public const PROMO_IMAGE_HOSTS = ['getdropflow.com'];
    public const MAX_AGE_SECONDS = 172800;
    public const CONNECT_SECONDS = 2.0;
    public const TOTAL_SECONDS = 4.0;

    /** the language of the admin user as the license server knows it: en, es or zh; every other language gets English */
    public static function langFor(string $locale): string
    {
        $two = strtolower(substr($locale, 0, 2));

        return in_array($two, ['es', 'zh'], true) ? $two : 'en';
    }

    /**
     * Asks the license server. `$send` takes (method, url, headers) and returns [status, body, headers] (header names in lower case) or throws.
     *
     * @param callable(string, string, array<string,string>): array{0:int,1:string,2:array<string,string>} $send
     * @return list<array<string,mixed>> the items (news and promos), [] for anything else; never throws
     */
    public static function fetch(callable $send, string $baseUrl, ?string $licenseKey, string $publicKey, string $lang, \DateTimeImmutable $now): array
    {
        try {
            $base = rtrim($baseUrl, '/');
            if ($licenseKey === null || $licenseKey === '' || $publicKey === '' || !str_starts_with($base, 'https://')) {
                return [];
            }
            [$status, $body, $headers] = $send('GET', $base . '/v1/announcements?lang=' . rawurlencode($lang), ['X-License-Key' => $licenseKey]);
            if ($status !== 200) {
                return []; // 403 / 404 = nothing to show, anything else = failed; both are silent
            }

            return self::parse($body, $headers['x-signature'] ?? null, $publicKey, $now) ?? [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string,mixed>>|null null = refuse everything. Item keys: id, title, url, published_at, kind (news|promo), and for a promo body, button, image (string|null), dismissible
     */
    public static function parse(string $body, ?string $signatureBase64, string $publicKeyBase64, \DateTimeImmutable $now): ?array
    {
        if ($publicKeyBase64 === '' || !SignedResponse::isAuthentic($body, $signatureBase64, $publicKeyBase64)) {
            return null;
        }
        try {
            $data = json_decode($body, true, 8, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
        if (!is_array($data) || !isset($data['announcements'], $data['issued_at']) || !is_array($data['announcements']) || !array_is_list($data['announcements']) || !is_string($data['issued_at'])) {
            return null;
        }
        $issued = self::date($data['issued_at']);
        if ($issued === null || $now->getTimestamp() - $issued->getTimestamp() > self::MAX_AGE_SECONDS || $issued->getTimestamp() - $now->getTimestamp() > 3600) {
            return null;
        }
        if (count($data['announcements']) > self::MAX_ITEMS) {
            return null;
        }
        $items = [];
        foreach ($data['announcements'] as $a) {
            if (!is_array($a) || !isset($a['id'], $a['title'], $a['url'], $a['published_at']) || !is_int($a['id']) || $a['id'] < 1
                || !is_string($a['title']) || !is_string($a['url']) || !is_string($a['published_at'])) {
                return null;
            }
            $title = trim($a['title']);
            if ($title === '' || mb_strlen($title) > self::TITLE_MAX || preg_match('/[\x00-\x1f\x7f]/', $title) === 1) {
                return null;
            }
            if (!self::safeHttpsUrl($a['url']) || self::date($a['published_at']) === null) {
                return null;
            }
            $kind = $a['kind'] ?? 'news';
            if ($kind === 'news') {
                $items[] = ['id' => $a['id'], 'title' => $title, 'url' => $a['url'], 'published_at' => $a['published_at'], 'kind' => 'news'];
                continue;
            }
            if ($kind !== 'promo') {
                continue;
            }
            $promo = self::promo($a, $title);
            if ($promo === null) {
                return null;
            }
            $items[] = $promo;
        }

        return $items;
    }

    /** @param array<mixed> $a @return array<string,mixed>|null */
    private static function promo(array $a, string $title): ?array
    {
        $body = $a['body'] ?? null;
        $button = $a['button_label'] ?? null;
        $dismissible = $a['dismissible'] ?? true;
        if (!is_string($body) || !is_string($button) || !is_bool($dismissible)) {
            return null;
        }
        $body = trim($body);
        $button = trim($button);
        foreach ([[$body, self::BODY_MAX], [$button, self::BUTTON_MAX]] as [$text, $max]) {
            if ($text === '' || mb_strlen($text) > $max || preg_match('/[\x00-\x1f\x7f]/', $text) === 1) {
                return null;
            }
        }
        $image = $a['image_url'] ?? null;
        if ($image !== null && (!is_string($image) || !self::safeImageUrl($image))) {
            $image = null;
        }

        return ['id' => $a['id'], 'title' => $title, 'url' => $a['url'], 'published_at' => $a['published_at'], 'kind' => 'promo', 'body' => $body, 'button' => $button, 'image' => $image, 'dismissible' => $dismissible];
    }

    public static function safeImageUrl(string $url): bool
    {
        if (!self::safeHttpsUrl($url)) {
            return false;
        }
        $p = parse_url($url);
        $host = strtolower((string) ($p['host'] ?? ''));
        if (isset($p['port'])) {
            return false;
        }
        foreach (self::PROMO_IMAGE_HOSTS as $allowed) {
            if ($host === $allowed || str_ends_with($host, '.' . $allowed)) {
                return true;
            }
        }

        return false;
    }

    public static function safeHttpsUrl(string $url): bool
    {
        if ($url === '' || strlen($url) > self::URL_MAX || preg_match('/[\s\x00-\x1f\x7f<>"\'\\\\]/', $url) === 1 || preg_match('~^https://~i', $url) !== 1) {
            return false;
        }
        $p = parse_url($url);

        return is_array($p) && ($p['scheme'] ?? '') === 'https' && ($p['host'] ?? '') !== '' && !isset($p['user']) && !isset($p['pass']);
    }

    private static function date(string $text): ?\DateTimeImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2}(\.\d+)?)?(Z|[+-]\d{2}:\d{2})$/', $text) !== 1) {
            return null;
        }
        try {
            return new \DateTimeImmutable($text);
        } catch (\Exception) {
            return null;
        }
    }
}
