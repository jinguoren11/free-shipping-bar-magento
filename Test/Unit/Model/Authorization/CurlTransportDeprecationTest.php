<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model\Authorization;

use GetDropFlow\FreeShippingBar\Model\Authorization\CurlTransport;
use PHPUnit\Framework\TestCase;

/**
 * 1.1.1: curl_close() is deprecated in PHP 8.5 and Magento's error handler turns a deprecation into an exception,
 * which made the authorization button fail on PHP 8.5 ("this server cannot reach the website").
 */
class CurlTransportDeprecationTest extends TestCase
{
    public function testSendDoesNotRaiseADeprecationWhenDeprecationsBecomeExceptions(): void
    {
        $previous = set_error_handler(static function (int $no, string $msg, string $file, int $line): bool {
            throw new \ErrorException($msg, 0, $no, $file, $line);
        }, E_DEPRECATED | E_USER_DEPRECATED);
        try {
            // Port 1 on a name that is not the license host is refused before curl runs; use the real host with a
            // path the server cannot answer offline. Either an answer or "no answer" is fine; a deprecation is not.
            try {
                (new CurlTransport())->send('GET', 'https://license.getdropflow.com/api/ping', []);
            } catch (\RuntimeException $e) {
                $this->assertSame('no answer', $e->getMessage());
            }
        } finally {
            restore_error_handler();
        }
        $this->assertTrue(true);
    }

    public function testNoCodeOfTheModuleCallsCurlClose(): void
    {
        $root = dirname(__DIR__, 4);
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            $path = (string) $file;
            if (substr($path, -4) !== '.php' || strpos($path, '/Test/') !== false || strpos($path, '/vendor/') !== false) {
                continue;
            }
            $this->assertDoesNotMatchRegularExpression('/\bcurl_close\s*\(/', (string) file_get_contents($path), $path);
        }
    }
}
