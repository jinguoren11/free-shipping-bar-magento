<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model\Announcements;

use GetDropFlow\FreeShippingBar\Model\Announcements\AnnouncementsFeed;
use GetDropFlow\FreeShippingBar\Model\Announcements\SignedResponse;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the announcements feed: signature first, strict shape, https-only links, image host list, never throws.
 */
class AnnouncementsFeedTest extends TestCase
{
    private string $secret;
    private string $public;
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $pair = sodium_crypto_sign_keypair();
        $this->secret = sodium_crypto_sign_secretkey($pair);
        $this->public = base64_encode(sodium_crypto_sign_publickey($pair));
        $this->now = new \DateTimeImmutable('2026-12-14T12:00:00Z');
    }

    private function sign(string $body): string
    {
        return base64_encode(sodium_crypto_sign_detached($body, $this->secret));
    }

    /** @param array<mixed> $items */
    private function body(array $items, string $issued = '2026-12-14T11:00:00Z'): string
    {
        return (string) json_encode(['announcements' => $items, 'issued_at' => $issued]);
    }

    /** @return array<string,mixed> */
    private function news(int $id = 1): array
    {
        return ['id' => $id, 'title' => 'Hello', 'url' => 'https://getdropflow.com/en/news/1', 'published_at' => '2026-12-10T08:00:00Z', 'kind' => 'news'];
    }

    /** @return array<string,mixed> */
    private function promo(): array
    {
        return ['id' => 7, 'title' => 'Try it', 'url' => 'https://getdropflow.com/en/p', 'published_at' => '2026-12-10T08:00:00Z', 'kind' => 'promo',
            'body' => 'Body text', 'button_label' => 'Go', 'image_url' => 'https://getdropflow.com/i.png', 'dismissible' => false];
    }

    /** @return array<mixed>|null */
    private function parse(string $body, ?string $sig = null): ?array
    {
        return AnnouncementsFeed::parse($body, $sig ?? $this->sign($body), $this->public, $this->now);
    }

    public function testLangMapping(): void
    {
        $this->assertSame('en', AnnouncementsFeed::langFor('en_US'));
        $this->assertSame('es', AnnouncementsFeed::langFor('es_ES'));
        $this->assertSame('zh', AnnouncementsFeed::langFor('zh_Hans_CN'));
        $this->assertSame('en', AnnouncementsFeed::langFor('de_DE'));
        $this->assertSame('en', AnnouncementsFeed::langFor(''));
    }

    public function testGoodAnswerWithNewsAndPromo(): void
    {
        $items = $this->parse($this->body([$this->news(), $this->promo()]));
        $this->assertCount(2, $items);
        $this->assertSame('news', $items[0]['kind']);
        $this->assertSame('promo', $items[1]['kind']);
        $this->assertSame('Go', $items[1]['button']);
        $this->assertFalse($items[1]['dismissible']);
        $this->assertSame('https://getdropflow.com/i.png', $items[1]['image']);
    }

    public function testEmptyListIsValid(): void
    {
        $this->assertSame([], $this->parse($this->body([])));
    }

    public function testBadSignatureRefusedEverything(): void
    {
        $body = $this->body([$this->news()]);
        $other = base64_encode(sodium_crypto_sign_detached($body, sodium_crypto_sign_secretkey(sodium_crypto_sign_keypair())));
        $this->assertNull($this->parse($body, $other));
        $this->assertNull($this->parse($body, 'not base64!!'));
        $this->assertNull(AnnouncementsFeed::parse($body, null, $this->public, $this->now));
        $this->assertNull(AnnouncementsFeed::parse($body, $this->sign($body), '', $this->now));
        $this->assertNull($this->parse($body . ' ', $this->sign($body)), 'one changed byte');
    }

    public function testSignedResponseRejectsWrongLengths(): void
    {
        $this->assertFalse(SignedResponse::isAuthentic('x', base64_encode('short'), $this->public));
        $this->assertFalse(SignedResponse::isAuthentic('x', $this->sign('x'), base64_encode('short')));
    }

    public function testStaleOrFutureAnswerRefused(): void
    {
        $this->assertNull($this->parse($this->body([$this->news()], '2026-12-10T11:00:00Z')));
        $this->assertNull($this->parse($this->body([$this->news()], '2026-12-14T14:00:00Z')));
    }

    public function testShapeProblemsRefuse(): void
    {
        $bad = $this->news();
        $bad['url'] = 'http://getdropflow.com/x';
        $this->assertNull($this->parse($this->body([$bad])), 'http link');
        $bad = $this->news();
        $bad['url'] = 'https://u:p@getdropflow.com/x';
        $this->assertNull($this->parse($this->body([$bad])), 'user info');
        $bad = $this->news();
        $bad['title'] = '   ';
        $this->assertNull($this->parse($this->body([$bad])), 'empty title');
        $bad = $this->news();
        $bad['title'] = str_repeat('a', 201);
        $this->assertNull($this->parse($this->body([$bad])), 'long title');
        $bad = $this->news();
        $bad['id'] = '1';
        $this->assertNull($this->parse($this->body([$bad])), 'id not int');
        $bad = $this->news();
        $bad['published_at'] = 'yesterday';
        $this->assertNull($this->parse($this->body([$bad])), 'bad date');
        $this->assertNull($this->parse('not json'));
        $this->assertNull($this->parse((string) json_encode(['issued_at' => '2026-12-14T11:00:00Z'])));
        $this->assertNull($this->parse($this->body(array_map(fn ($i) => $this->news($i), range(1, 21)))), 'more than 20');
    }

    public function testUnknownKindIsSkipped(): void
    {
        $x = $this->news(2);
        $x['kind'] = 'surprise';
        $items = $this->parse($this->body([$this->news(), $x]));
        $this->assertCount(1, $items);
    }

    public function testPromoNeedsBodyAndButton(): void
    {
        $p = $this->promo();
        unset($p['button_label']);
        $this->assertNull($this->parse($this->body([$p])));
        $p = $this->promo();
        $p['body'] = '';
        $this->assertNull($this->parse($this->body([$p])));
    }

    public function testPromoImageFromOtherHostIsDropped(): void
    {
        $p = $this->promo();
        $p['image_url'] = 'https://evil.example/i.png';
        $items = $this->parse($this->body([$p]));
        $this->assertNull($items[0]['image']);
    }

    public function testImageHostRules(): void
    {
        $this->assertTrue(AnnouncementsFeed::safeImageUrl('https://getdropflow.com/a.png'));
        $this->assertTrue(AnnouncementsFeed::safeImageUrl('https://cdn.getdropflow.com/a.png'));
        $this->assertFalse(AnnouncementsFeed::safeImageUrl('https://notgetdropflow.com/a.png'));
        $this->assertFalse(AnnouncementsFeed::safeImageUrl('https://getdropflow.com:8443/a.png'));
        $this->assertFalse(AnnouncementsFeed::safeImageUrl('http://getdropflow.com/a.png'));
    }

    public function testSafeHttpsUrl(): void
    {
        $this->assertTrue(AnnouncementsFeed::safeHttpsUrl('https://getdropflow.com/a?b=1'));
        foreach (['', 'javascript:alert(1)', 'https://', 'https://a.com/"x', "https://a.com/x y", 'ftp://a.com', 'https://a.com/<s>'] as $u) {
            $this->assertFalse(AnnouncementsFeed::safeHttpsUrl($u), $u);
        }
        $this->assertFalse(AnnouncementsFeed::safeHttpsUrl('https://a.com/' . str_repeat('a', 500)));
    }

    public function testFetchSendsKeyAndLangAndParses(): void
    {
        $body = $this->body([$this->news()]);
        $seen = [];
        $send = function (string $m, string $url, array $h) use ($body, &$seen): array {
            $seen = [$m, $url, $h];
            return [200, $body, ['x-signature' => $this->sign($body)]];
        };
        $items = AnnouncementsFeed::fetch($send, 'https://license.example/', 'KEY', $this->public, 'es', $this->now);
        $this->assertCount(1, $items);
        $this->assertSame('GET', $seen[0]);
        $this->assertSame('https://license.example/v1/announcements?lang=es', $seen[1]);
        $this->assertSame(['X-License-Key' => 'KEY'], $seen[2]);
    }

    public function testFetchIsSilentOnEverythingElse(): void
    {
        $ok = static fn (): array => [200, '{}', []];
        $this->assertSame([], AnnouncementsFeed::fetch($ok, 'https://x.example', '', $this->public, 'en', $this->now), 'no key');
        $this->assertSame([], AnnouncementsFeed::fetch($ok, 'https://x.example', null, $this->public, 'en', $this->now));
        $this->assertSame([], AnnouncementsFeed::fetch($ok, 'http://x.example', 'K', $this->public, 'en', $this->now), 'not https');
        $this->assertSame([], AnnouncementsFeed::fetch($ok, 'https://x.example', 'K', '', 'en', $this->now), 'no public key');
        foreach ([403, 404, 500, 503] as $status) {
            $this->assertSame([], AnnouncementsFeed::fetch(static fn (): array => [$status, '', []], 'https://x.example', 'K', $this->public, 'en', $this->now));
        }
        $this->assertSame([], AnnouncementsFeed::fetch($ok, 'https://x.example', 'K', $this->public, 'en', $this->now), 'unsigned');
        $this->assertSame([], AnnouncementsFeed::fetch(static function (): array {
            throw new \RuntimeException('timeout');
        }, 'https://x.example', 'K', $this->public, 'en', $this->now));
    }
}
