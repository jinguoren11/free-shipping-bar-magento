<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model;

use GetDropFlow\FreeShippingBar\Model\Authorization\CurlTransport;
use PHPUnit\Framework\TestCase;

/**
 * PHP 8.5 deprecates curl_close(); Magento's error handler turns every deprecation into an exception,
 * so the authorize button failed on PHP 8.5 (ASUS 578).
 */
class Php85DeprecationsTest extends TestCase
{
    public function testNoModuleFileCallsDeprecatedFunctions(): void
    {
        $bad = [];
        $root = dirname(__DIR__, 3);
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            $path = (string) $file;
            if (substr($path, -4) !== '.php' || strpos($path, '/Test/') !== false || strpos($path, '/vendor/') !== false) {
                continue;
            }
            $tokens = token_get_all((string) file_get_contents($path));
            foreach ($tokens as $i => $t) {
                if (is_array($t) && $t[0] === T_STRING
                    && in_array(strtolower($t[1]), ['curl_close', 'curl_share_close', 'finfo_close', 'imagedestroy', 'xml_parser_free'], true)
                ) {
                    $bad[] = substr($path, strlen($root) + 1) . ':' . $t[2];
                }
            }
        }
        $this->assertSame([], $bad, 'These calls are deprecated in PHP 8.5');
    }

    public function testSendDoesNotRaiseDeprecationWhenDeprecationsAreExceptions(): void
    {
        $previous = set_error_handler(static function (int $no, string $msg, string $file, int $line): bool {
            throw new \ErrorException($msg, 0, $no, $file, $line);
        }, E_DEPRECATED | E_USER_DEPRECATED);
        try {
            (new CurlTransport())->send('GET', 'https://license.getdropflow.com/healthz');
            $this->addToAssertions(1);
        } catch (\RuntimeException $e) {
            // no network in the test environment is fine; only a deprecation exception is a failure
            $this->assertSame('no answer', $e->getMessage());
        } finally {
            restore_error_handler();
        }
    }
}
