<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model;

use PHPUnit\Framework\TestCase;

/**
 * T1 (web/909): static consistency of the Hyva layout files. Whether the Hyva containers exist on a real Hyva theme is
 * decided by the ASUS Hyva run, not here.
 */
class HyvaLayoutTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../..';
    private const POSITIONS = ['minicart', 'cart', 'product'];

    private function layout(string $name): \SimpleXMLElement
    {
        $xml = simplexml_load_string((string) file_get_contents(self::ROOT . '/Compat/Hyva/view/frontend/layout/' . $name . '.xml'));
        $this->assertNotFalse($xml, $name . ' is not well-formed XML');
        return $xml;
    }

    /** @return string[] names of all blocks the main module declares in its own layout files */
    private function mainBlockNames(): array
    {
        $names = [];
        foreach (glob(self::ROOT . '/view/frontend/layout/*.xml') as $file) {
            preg_match_all('/<block\b[^>]*\bname="([^"]+)"/', (string) file_get_contents($file), $m);
            $names = array_merge($names, $m[1]);
        }
        return $names;
    }

    public function testTheThreeHyvaLayoutsExistAndOnlyUseHyvaHandles(): void
    {
        $files = array_map('basename', glob(self::ROOT . '/Compat/Hyva/view/frontend/layout/*.xml'));
        sort($files);
        $this->assertSame(['hyva_catalog_product_view.xml', 'hyva_checkout_cart_index.xml', 'hyva_default.xml'], $files);
    }

    public function testEveryRemovedBlockIsDeclaredByTheMainModule(): void
    {
        $main = $this->mainBlockNames();
        $this->assertNotEmpty($main);
        $removed = [];
        foreach (['hyva_catalog_product_view', 'hyva_checkout_cart_index', 'hyva_default'] as $name) {
            foreach ($this->layout($name)->xpath('//referenceBlock[@remove="true"]') as $node) {
                $removed[] = (string) $node['name'];
            }
        }
        sort($removed);
        $this->assertSame(['gdf.fsb.cart', 'gdf.fsb.minicart', 'gdf.fsb.product'], $removed, 'one Luma block removed per position');
        foreach ($removed as $block) {
            $this->assertContains($block, $main, $block . ' is removed for Hyva but the main module does not declare it');
        }
    }

    public function testEachPositionHasItsHyvaBlockWithValidArguments(): void
    {
        $seen = [];
        foreach (['hyva_catalog_product_view', 'hyva_checkout_cart_index', 'hyva_default'] as $name) {
            foreach ($this->layout($name)->xpath('//block[@template="GetDropFlow_FreeShippingBarHyva::bar.phtml"]') as $block) {
                $position = (string) $block->xpath('arguments/argument[@name="position"]')[0];
                $this->assertContains($position, self::POSITIONS);
                $kindNode = $block->xpath('arguments/argument[@name="kind"]');
                $kind = $kindNode ? (string) $kindNode[0] : 'page';
                $this->assertContains($kind, ['page', 'drawer', 'footer']);
                $state = $block->xpath('arguments/argument[@name="initial_state"]')[0];
                $this->assertSame('object', (string) $state['xsi:type'] ?: (string) $state->attributes('http://www.w3.org/2001/XMLSchema-instance')['type']);
                $this->assertSame('GetDropFlow\\FreeShippingBarHyva\\ViewModel\\InitialState', (string) $state);
                $seen[$position . ':' . $kind] = ($seen[$position . ':' . $kind] ?? 0) + 1;
            }
        }
        ksort($seen);
        $this->assertSame(
            ['cart:page' => 1, 'minicart:drawer' => 1, 'minicart:footer' => 1, 'product:page' => 1],
            $seen,
            'cart page, product page, cart drawer, and the spare footer mount - one block each'
        );
    }

    public function testBlockNamesAreUniqueAndTheTemplateAndScriptExist(): void
    {
        $names = [];
        foreach (['hyva_catalog_product_view', 'hyva_checkout_cart_index', 'hyva_default'] as $name) {
            foreach ($this->layout($name)->xpath('//block') as $block) {
                $names[] = (string) $block['name'];
            }
        }
        $this->assertSame($names, array_values(array_unique($names)));
        $this->assertFileExists(self::ROOT . '/Compat/Hyva/view/frontend/templates/bar.phtml');
        $this->assertFileExists(self::ROOT . '/Compat/Hyva/view/frontend/web/js/hyva-bar-v120.js');
        $phtml = (string) file_get_contents(self::ROOT . '/Compat/Hyva/view/frontend/templates/bar.phtml');
        $this->assertStringContainsString('GetDropFlow_FreeShippingBarHyva::js/hyva-bar-v120.js', $phtml);
        $this->assertStringContainsString('claimAssets()', $phtml, 'the script is printed once per page');
        $this->assertStringNotContainsString('<link', $phtml, 'the stylesheet is a head asset, never printed by the template');
        $this->assertStringNotContainsString('bar.css', $phtml);
    }

    public function testStylesheetIsAHeadAssetOfBothModulesWithTheSamePath(): void
    {
        $hyva = $this->layout('hyva_default')->xpath('//head/css');
        $this->assertCount(1, $hyva);
        $this->assertSame('GetDropFlow_FreeShippingBar::css/bar.css', (string) $hyva[0]['src']);
        $main = simplexml_load_file(self::ROOT . '/view/frontend/layout/default.xml')->xpath('//head/css');
        $this->assertSame((string) $main[0]['src'], (string) $hyva[0]['src'], 'same path so Magento prints one link');
    }
}
