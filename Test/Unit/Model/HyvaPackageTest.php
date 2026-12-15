<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model;

use PHPUnit\Framework\TestCase;

/**
 * T2/T3/T5 (web/909): the Hyva package list and the single version number, checked on the sources (no build needed),
 * plus the release script smoke test (Test/shell/release-assets.test.sh) when bash, zip and python3 are available.
 */
class HyvaPackageTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../..';

    private function json(string $file): array
    {
        return json_decode((string) file_get_contents(self::ROOT . '/' . $file), true, 512, JSON_THROW_ON_ERROR);
    }

    public function testTheVersionIsDefinedOnlyInTheMainComposerJson(): void
    {
        $main = $this->json('composer.json');
        $this->assertMatchesRegularExpression('/^\d+\.\d+\.\d+$/', $main['version']);
        $hyva = $this->json('Compat/Hyva/composer.json');
        $this->assertTrue(!isset($hyva['version']) || $hyva['version'] === $main['version'], 'Hyva composer.json must not carry its own version');
    }

    public function testThePackageScriptListsEverythingTheHyvaModuleNeedsAndStampsTheVersion(): void
    {
        $script = (string) file_get_contents(self::ROOT . '/build/package.sh');
        $this->assertStringContainsString('FILES=(ViewModel etc view registration.php composer.json README.md)', $script);
        foreach (['ViewModel', 'etc', 'view', 'registration.php', 'composer.json', 'README.md'] as $entry) {
            $this->assertFileExists(self::ROOT . '/Compat/Hyva/' . $entry);
        }
        $this->assertStringContainsString('zip -X', $script, 'reproducible zip');
        $this->assertStringContainsString('"$VERSION"', $script);
    }

    public function testNoTodoOrFixmeInTheHyvaModule(): void
    {
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::ROOT . '/Compat/Hyva', \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            $this->assertDoesNotMatchRegularExpression('/(^|[^A-Za-z])(TODO|FIXME)([^A-Za-z]|$)/', (string) file_get_contents($file->getPathname()), $file->getPathname());
        }
    }

    public function testReleaseScriptBuildsEveryPackageWithChecksumsAndReproducibleBytes(): void
    {
        $script = self::ROOT . '/Test/shell/release-assets.test.sh';
        foreach (['bash', 'zip', 'python3', 'sha256sum'] as $tool) {
            if (trim((string) shell_exec('command -v ' . $tool)) === '') {
                $this->markTestSkipped($tool . ' not available');
            }
        }
        $out = [];
        exec('bash ' . escapeshellarg($script) . ' 2>&1', $out, $code);
        $this->assertSame(0, $code, implode("\n", $out));
        $this->assertStringContainsString('release-assets: all checks passed', implode("\n", $out));
    }
}
