<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace Magento\Framework\App {
    // Stand-in so the test also runs without a Magento installation (the real interface is used when present).
    if (!interface_exists(CacheInterface::class)) {
        interface CacheInterface
        {
            public function load($identifier);

            public function save($data, $identifier, $tags = [], $lifeTime = null);
        }
    }
}

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model\Announcements {

use GetDropFlow\FreeShippingBar\Model\Announcements\AnnouncementService;
use GetDropFlow\FreeShippingBar\Model\Authorization\Domain;
use GetDropFlow\FreeShippingBar\Model\Authorization\Store;
use GetDropFlow\FreeShippingBar\Model\Authorization\Transport;
use Magento\Framework\App\CacheInterface;
use PHPUnit\Framework\TestCase;

/**
 * The service behind the settings-page card: nothing without a credential, 1 h / 5 min cache, never throws.
 */
class AnnouncementServiceTest extends TestCase
{
    private function service(string $credential, ?CacheInterface $cache, ?Transport $transport): AnnouncementService
    {
        $store = $this->createStub(Store::class);
        $store->method('credential')->willReturn($credential);
        $domain = $this->createStub(Domain::class);
        $domain->method('get')->willReturn('shop.example');

        return new AnnouncementService($store, $transport ?? $this->createStub(Transport::class), $domain, $cache ?? $this->createStub(CacheInterface::class));
    }

    public function testTimesAreOneHourAndFiveMinutes(): void
    {
        $this->assertSame(3600, AnnouncementService::OK_SECONDS);
        $this->assertSame(300, AnnouncementService::EMPTY_SECONDS);
    }

    public function testNoCredentialMeansNoCardAndNoRequest(): void
    {
        $transport = $this->createMock(Transport::class);
        $transport->expects($this->never())->method('send');
        $this->assertSame('', $this->service('', null, $transport)->html('en_US'));
    }

    public function testCachedItemsAreRenderedWithoutRequest(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->method('load')->willReturn((string) json_encode([['id' => 3, 'title' => 'Cached news', 'url' => 'https://getdropflow.com/n', 'kind' => 'news']]));
        $cache->expects($this->never())->method('save');
        $transport = $this->createMock(Transport::class);
        $transport->expects($this->never())->method('send');
        $html = $this->service('KEY', $cache, $transport)->html('es_ES');
        $this->assertStringContainsString('Cached news', $html);
        $this->assertStringContainsString('Anuncios', $html);
    }

    public function testServerErrorIsEmptyAndCachedFiveMinutes(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->method('load')->willReturn(false);
        $cache->expects($this->once())->method('save')->with('[]', $this->stringContains('gdf_fsb_ann_'), [], 300);
        $transport = $this->createStub(Transport::class);
        $transport->method('send')->willReturn(['status' => 503, 'body' => '', 'headers' => []]);
        $this->assertSame('', $this->service('KEY', $cache, $transport)->html('en_US'));
    }

    public function testCacheKeyDiffersPerLanguage(): void
    {
        $keys = [];
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('load')->willReturnCallback(function (string $k) use (&$keys) {
            $keys[] = $k;
            return '[]';
        });
        $s = $this->service('KEY', $cache, null);
        $s->html('en_US');
        $s->html('zh_Hans_CN');
        $s->html('de_DE');
        $this->assertCount(2, array_unique($keys));
        $this->assertSame($keys[0], $keys[2], 'other languages share the English entry');
    }

    public function testNeverThrows(): void
    {
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('load')->willThrowException(new \RuntimeException('cache down'));
        $this->assertSame('', $this->service('KEY', $cache, null)->html('en_US'));
        $transport = $this->createStub(Transport::class);
        $transport->method('send')->willThrowException(new \RuntimeException('network'));
        $cache2 = $this->createStub(CacheInterface::class);
        $cache2->method('load')->willReturn(false);
        $this->assertSame('', $this->service('KEY', $cache2, $transport)->html('en_US'));
    }
}
}
