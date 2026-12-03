<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model\Authorization;

use GetDropFlow\FreeShippingBar\Model\Authorization\CurlTransport;
use PHPUnit\Framework\TestCase;

/**
 * PHP 8.5 deprecates curl_close() (no effect since PHP 8.0). Magento in production mode turns every E_DEPRECATED into an
 * exception, which made "Log in to GetDropFlow to authorize" fail on PHP 8.5 (asus/578).
 */
class Php85DeprecationTest extends TestCase
{
    public function testNoModuleCodeCallsCurlClose(): void
    {
        $root = dirname(__DIR__, 4);
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            $path = (string) $file;
            if (substr($path, -4) !== '.php' || strpos($path, '/Test/') !== false || strpos($path, '/vendor/') !== false) {
                continue;
            }
            $this->assertStringNotContainsString('curl_close(', (string) file_get_contents($path), $path);
        }
    }

    public function testSendDoesNotRaiseADeprecationEvenWhenDeprecationsBecomeExceptions(): void
    {
        if (!function_exists('curl_init')) {
            $this->markTestSkipped('curl extension missing');
        }
        set_error_handler(static function (int $no, string $str, string $file, int $line): bool {
            throw new \ErrorException($str, 0, $no, $file, $line);
        }, E_DEPRECATED | E_USER_DEPRECATED);
        try {
            try {
                (new CurlTransport())->send('GET', 'https://license.getdropflow.com/api/health');
            } catch (\RuntimeException $e) {
                // no network or no answer: fine, only a deprecation exception would fail this test
                $this->addToAssertionCount(1);
            }
            $this->addToAssertionCount(1);
        } finally {
            restore_error_handler();
        }
    }
}
