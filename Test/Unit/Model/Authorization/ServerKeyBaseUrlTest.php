<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model\Authorization;

use GetDropFlow\FreeShippingBar\Model\Authorization\ServerKey;
use PHPUnit\Framework\TestCase;

/**
 * The server address can be overridden by config (for a test server) but the default never changes and anything
 * unusable falls back to the live server.
 */
class ServerKeyBaseUrlTest extends TestCase
{
    public function testDefaultIsUnchanged(): void
    {
        $this->assertSame('https://license.getdropflow.com', ServerKey::BASE_URL);
        $this->assertSame(ServerKey::BASE_URL, ServerKey::resolveBaseUrl(null));
        $this->assertSame(ServerKey::BASE_URL, ServerKey::resolveBaseUrl(''));
        $this->assertSame(ServerKey::BASE_URL, ServerKey::resolveBaseUrl('   '));
    }

    public function testValidHttpsOverrideIsUsedWithoutTrailingSlash(): void
    {
        $this->assertSame('https://test.example.com', ServerKey::resolveBaseUrl(' https://test.example.com/ '));
        $this->assertSame('https://test.example.com:8443/api', ServerKey::resolveBaseUrl('https://test.example.com:8443/api'));
    }

    /**
     * @dataProvider badValues
     */
    public function testUnusableValuesFallBackToDefault(string $bad): void
    {
        $this->assertSame(ServerKey::BASE_URL, ServerKey::resolveBaseUrl($bad));
    }

    public function badValues(): array
    {
        return [
            'http' => ['http://test.example.com'],
            'no scheme' => ['test.example.com'],
            'user info' => ['https://user:pw@test.example.com'],
            'query' => ['https://test.example.com/?a=1'],
            'fragment' => ['https://test.example.com/#x'],
            'no host' => ['https://'],
            'space' => ['https://test .example.com'],
            'other scheme' => ['ftp://test.example.com'],
        ];
    }

    public function testUsageContextReadsTheConfigPath(): void
    {
        $code = (string) file_get_contents(__DIR__ . '/../../../../Model/Usage/FsbUsageContext.php');
        $this->assertStringContainsString('ServerKey::CONFIG_BASE_URL', $code);
        $this->assertStringContainsString('ServerKey::resolveBaseUrl', $code);
        $this->assertStringNotContainsString('return ServerKey::BASE_URL;', $code);
    }
}
