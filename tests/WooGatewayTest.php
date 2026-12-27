<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync\Tests;

use PHPUnit\Framework\TestCase;
use Trysac\WoocommerceProductSync\GatewayException;
use Trysac\WoocommerceProductSync\ProductRow;
use Trysac\WoocommerceProductSync\WooGateway;

/**
 * Tests of WooGateway with doubles of the WordPress functions.
 *
 * @internal
 */
final class WooGatewayTest extends TestCase
{
    protected function setUp(): void
    {
        require_once __DIR__ . '/wc-stubs.php';
        FakeWoo::reset();
    }

    public function testFindReadsTheProduct(): void
    {
        FakeWoo::$ids['A-1'] = 10;
        FakeWoo::$products[10] = new FakeProduct('Mug', '9.90', 5);
        $item = new WooGateway()->find('A-1');
        self::assertNotNull($item);
        self::assertSame('Mug', $item->name);
        self::assertSame('9.90', $item->price);
        self::assertSame(5, $item->stock);
    }

    public function testUnknownSkuAndUnmanagedStock(): void
    {
        self::assertNull(new WooGateway()->find('nope'));
        FakeWoo::$ids['B-2'] = 11;
        FakeWoo::$ids['C-3'] = 12;
        FakeWoo::$products[12] = new FakeProduct('Pen', '1.00', null);
        self::assertSame(0, new WooGateway()->find('C-3')?->stock);
    }

    public function testCreateCallsTheSetters(): void
    {
        $product = new FakeProduct();
        $gateway = new WooGateway([], static fn(): object => $product);
        $gateway->create(new ProductRow('A-1', 'Mug', '9.90', 5));
        self::assertSame([
            'set_sku:A-1',
            'set_name:Mug',
            'set_regular_price:9.90',
            'set_manage_stock:true',
            'set_stock_quantity:5',
            'save',
        ], $product->calls);
    }

    public function testUpdateOnlyTouchesTheChangedFields(): void
    {
        $product = new FakeProduct('Mug', '8.00', 5);
        FakeWoo::$ids['A-1'] = 10;
        FakeWoo::$products[10] = $product;
        new WooGateway()->update(new ProductRow('A-1', 'Mug', '9.90', 5), ['price']);
        self::assertSame(['set_regular_price:9.90', 'save'], $product->calls);

        $product->calls = [];
        new WooGateway()->update(new ProductRow('A-1', 'Cup', '9.90', 7), ['name', 'stock']);
        self::assertSame(['set_name:Cup', 'set_manage_stock:true', 'set_stock_quantity:7', 'save'], $product->calls);
    }

    public function testUpdateOfAnUnknownProductFails(): void
    {
        $this->expectException(GatewayException::class);
        new WooGateway()->update(new ProductRow('X', 'n', '1', 1), ['name']);
    }

    public function testCreateWithoutProductClassFails(): void
    {
        $this->expectException(GatewayException::class);
        $this->expectExceptionMessage('WC_Product_Simple is not available');
        new WooGateway()->create(new ProductRow('X', 'n', '1', 1));
    }

    public function testAFactoryProductWithoutSettersFails(): void
    {
        $gateway = new WooGateway([], static fn(): object => new \stdClass());
        $this->expectException(GatewayException::class);
        $gateway->create(new ProductRow('X', 'n', '1', 1));
    }

    public function testSkusAreTheKnownOnes(): void
    {
        self::assertSame(['A-1'], new WooGateway(['A-1'])->skus());
    }
}
