<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model\Authorization;

use GetDropFlow\FreeShippingBar\Model\Authorization\CurlTransport;
use PHPUnit\Framework\TestCase;

/**
 * Magento production mode turns every E_DEPRECATED into an exception. PHP 8.5 deprecates curl_close().
 */
class CurlTransportPhp85Test extends TestCase
{
    public function testSendDoesNotRaiseDeprecationWhenDeprecationsBecomeExceptions(): void
    {
        if (!function_exists('curl_init')) {
            $this->markTestSkipped('curl extension missing');
        }
        set_error_handler(static function (int $no, string $str, string $file, int $line): bool {
            throw new \ErrorException($str, 0, $no, $file, $line);
        }, E_DEPRECATED | E_USER_DEPRECATED);
        try {
            // Either an answer or the plugin's own "no answer" is fine; a deprecation exception is not.
            $result = (new CurlTransport())->send('GET', 'https://license.getdropflow.com/healthz');
            $this->assertArrayHasKey('status', $result);
        } catch (\RuntimeException $e) {
            $this->assertSame('no answer', $e->getMessage());
        } finally {
            restore_error_handler();
        }
    }

    public function testNoDeprecatedCurlCloseInModuleCode(): void
    {
        $root = dirname(__DIR__, 4);
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            $path = (string) $f;
            if (substr($path, -4) !== '.php' || strpos($path, '/Test/') !== false || strpos($path, '/vendor/') !== false) {
                continue;
            }
            $this->assertStringNotContainsString('curl_close(', (string) file_get_contents($path), $path);
        }
    }
}
