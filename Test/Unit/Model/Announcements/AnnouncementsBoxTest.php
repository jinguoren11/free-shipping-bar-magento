<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model\Announcements;

use GetDropFlow\FreeShippingBar\Model\Announcements\AnnouncementsBox;
use PHPUnit\Framework\TestCase;

/**
 * The HTML of the announcements card: escaped, three languages, closable, nothing when empty, no network from the browser.
 */
class AnnouncementsBoxTest extends TestCase
{
    /** @return array<string,mixed> */
    private function news(int $id, string $title = 'News'): array
    {
        return ['id' => $id, 'title' => $title, 'url' => 'https://getdropflow.com/n/' . $id, 'kind' => 'news'];
    }

    public function testEmptyPrintsNothing(): void
    {
        $this->assertSame('', AnnouncementsBox::render('en', [], 'p'));
        $this->assertSame('', AnnouncementsBox::render('en', [['id' => 1, 'title' => 'x', 'url' => 'http://bad']], 'p'));
    }

    public function testThreeLanguagesAndFallback(): void
    {
        $this->assertStringContainsString('Announcements', AnnouncementsBox::render('en', [$this->news(1)]));
        $this->assertStringContainsString('Anuncios', AnnouncementsBox::render('es', [$this->news(1)]));
        $this->assertStringContainsString('公告', AnnouncementsBox::render('zh', [$this->news(1)]));
        $this->assertStringContainsString('Announcements', AnnouncementsBox::render('fr', [$this->news(1)]));
    }

    public function testTitlesAreEscaped(): void
    {
        $html = AnnouncementsBox::render('en', [$this->news(1, '<script>alert(1)</script>"x')], 'p');
        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;&quot;x', $html);
    }

    public function testAtMostThreeNewsAndOnePromo(): void
    {
        $items = array_map(fn ($i) => $this->news($i), [1, 2, 3, 4, 5]);
        $items[] = ['id' => 8, 'title' => 'P1', 'url' => 'https://getdropflow.com/p', 'kind' => 'promo', 'body' => 'b', 'button' => 'Go', 'image' => null, 'dismissible' => true];
        $items[] = ['id' => 9, 'title' => 'P2', 'url' => 'https://getdropflow.com/p', 'kind' => 'promo', 'body' => 'b', 'button' => 'Go', 'image' => null, 'dismissible' => true];
        $html = AnnouncementsBox::render('en', $items, 'p');
        $this->assertSame(3, substr_count($html, '<li data-id='));
        $this->assertSame(1, substr_count($html, '<aside class="p-promo"'));
        $this->assertStringContainsString('P1', $html);
        $this->assertStringNotContainsString('P2', $html);
    }

    public function testPromoNotDismissibleHasNoCloseButton(): void
    {
        $p = ['id' => 8, 'title' => 'P', 'url' => 'https://getdropflow.com/p', 'kind' => 'promo', 'body' => 'b', 'button' => 'Go', 'image' => null, 'dismissible' => false];
        $this->assertStringNotContainsString('data-x="p8"', AnnouncementsBox::render('en', [$p], 'p'));
        $p['dismissible'] = true;
        $this->assertStringContainsString('data-x="p8"', AnnouncementsBox::render('en', [$p], 'p'));
    }

    public function testPromoImageOnlyFromAllowedHost(): void
    {
        $p = ['id' => 8, 'title' => 'P', 'url' => 'https://getdropflow.com/p', 'kind' => 'promo', 'body' => 'b', 'button' => 'Go', 'image' => 'https://getdropflow.com/i.png', 'dismissible' => true];
        $this->assertStringContainsString('<img src="https://getdropflow.com/i.png"', AnnouncementsBox::render('en', [$p], 'p'));
        $p['image'] = 'https://evil.example/i.png';
        $this->assertStringNotContainsString('<img', AnnouncementsBox::render('en', [$p], 'p'));
    }

    public function testBrowserMakesNoRequestAndLinksAreSafe(): void
    {
        $html = AnnouncementsBox::render('en', [$this->news(1)], 'p');
        $this->assertStringNotContainsString('XMLHttpRequest', $html);
        $this->assertStringNotContainsString('fetch(', $html);
        $this->assertStringContainsString('rel="noopener noreferrer"', $html);
        $this->assertStringContainsString('localStorage', $html);
    }

    public function testPrefixIsSanitised(): void
    {
        $html = AnnouncementsBox::render('en', [$this->news(1)], 'a"><b');
        $this->assertStringNotContainsString('a"><b', $html);
        $this->assertStringContainsString('class="ab-wrap"', $html);
    }
}
