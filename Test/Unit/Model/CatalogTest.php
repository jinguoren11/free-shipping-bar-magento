<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model;

use GetDropFlow\FreeShippingBar\Model\MoreTools\Catalog;
use PHPUnit\Framework\TestCase;

class CatalogTest extends TestCase
{
    public function testEveryEntryIsCompleteAndSafe(): void
    {
        $items = (new Catalog())->getItems();
        $this->assertNotEmpty($items);
        foreach ($items as $item) {
            $this->assertNotSame('', trim($item['name']));
            $this->assertNotSame('', trim($item['description']));
            $this->assertStringStartsWith('https://', $item['url']);
            $this->assertNotSame('', trim($item['host']));
            $this->assertSame('https://' . $item['host'], substr($item['url'], 0, 8 + strlen($item['host'])));
            // Marketplace documentation rule: no purchase wording in the panel.
            $this->assertDoesNotMatchRegularExpression('/\b(buy|purchase|subscribe|price|discount|coupon)\b/i', $item['description']);
        }
    }

    public function testNoNetworkCodeInModule(): void
    {
        $root = dirname(__DIR__, 3);
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $path = $file->getPathname();
            if (!preg_match('/\.(php|js|phtml)$/', $path) || in_array(basename($path), ['authorize-card-v120.js', 'usage-card.js'], true) || preg_match('#/(Test|vendor|dist|\.git|Upgrade|Authorization|Announcements|Usage)/#', $path)) {
                continue;
            }
            $code = (string) file_get_contents($path);
            $this->assertDoesNotMatchRegularExpression(
                '/\b(curl_init|file_get_contents\s*\(\s*[\'"]https?:|fsockopen|Curl\\\\Client|\$\.ajax|XMLHttpRequest|fetch\s*\()/i',
                $code,
                'Network call found in ' . $path
            );
        }
    }

    public function testTheListNeverNamesTheUnreleasedSocialPlugin(): void
    {
        foreach ((new Catalog())->getItems() as $item) {
            $this->assertStringNotContainsStringIgnoringCase('social', $item['name'] . ' ' . $item['description']);
        }
    }

    /**
     * @dataProvider localeProvider
     */
    public function testLinksFollowAdminLanguage(string $locale, string $lang): void
    {
        foreach ((new Catalog())->getItems($locale) as $item) {
            $this->assertStringStartsWith('https://getdropflow.com/' . $lang . '/', $item['url']);
            if ($lang !== 'en') {
                $this->assertStringNotContainsString('/en/', $item['url']);
            }
        }
    }

    public static function localeProvider(): array
    {
        return [
            ['en_US', 'en'], ['en_GB', 'en'], ['zh_Hans_CN', 'zh'], ['zh_Hant_TW', 'zh'],
            ['es_ES', 'es'], ['es_MX', 'es'], ['de_DE', 'en'], ['', 'en'],
        ];
    }

    public function testNoSocialAndDefaultIsEnglish(): void
    {
        $items = (new Catalog())->getItems();
        foreach ($items as $item) {
            $this->assertStringNotContainsStringIgnoringCase('social', $item['name'] . $item['description'] . $item['url']);
            $this->assertStringStartsWith('https://getdropflow.com/en/', $item['url']);
        }
    }
}
