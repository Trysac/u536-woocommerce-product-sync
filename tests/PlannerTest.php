<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync\Tests;

use PHPUnit\Framework\TestCase;
use Trysac\WoocommerceProductSync\CatalogItem;
use Trysac\WoocommerceProductSync\Change;
use Trysac\WoocommerceProductSync\InMemoryGateway;
use Trysac\WoocommerceProductSync\Planner;
use Trysac\WoocommerceProductSync\ProductReader;

/**
 * Tests of Planner.
 *
 * @internal
 */
final class PlannerTest extends TestCase
{
    public function testUpdateCreationUnchangedAndMissing(): void
    {
        $gateway = new InMemoryGateway([
            new CatalogItem('A-1', 'Mug', '8.00', 5),
            new CatalogItem('B-2', 'Pen', '1.5', 1),
            new CatalogItem('Z-9', 'Old', '1.00', 1),
        ]);
        $csv = implode(PHP_EOL, ['sku,name,price,stock', 'A-1,Mug,9.90,5', 'B-2,Pen,1.50,1', 'N-3,New,2.00,2']);
        $plan = new Planner($gateway)->plan(new ProductReader()->readCsvString($csv));

        self::assertCount(1, $plan->updates);
        self::assertSame('price: 8.00 -> 9.90', $plan->updates[0]->describe());
        self::assertSame(Change::UPDATE, $plan->updates[0]->type);
        self::assertCount(1, $plan->creations);
        self::assertSame('N-3', $plan->creations[0]->row->sku);
        self::assertSame(['B-2'], $plan->unchanged);
        self::assertSame(['Z-9'], $plan->missing);
        self::assertFalse($plan->isEmpty());
        self::assertSame(1, $gateway->updates() + 1);
    }

    public function testNameAndStockDifferencesAreDescribed(): void
    {
        $gateway = new InMemoryGateway([new CatalogItem('A-1', 'Mug', '9.90', 5)]);
        $plan = new Planner($gateway)->plan(new ProductReader()->readJson('[{"sku":"A-1","name":"Cup","price":"09.9","stock":7}]'));
        $update = $plan->updates[0] ?? self::fail('no update');
        self::assertSame('name: Mug -> Cup; stock: 5 -> 7', $update->describe());
    }

    public function testRejectedRowsAreNotReportedMissing(): void
    {
        $gateway = new InMemoryGateway([new CatalogItem('A-1', 'Mug', '9.90', 5), new CatalogItem('B-2', 'Pen', '0.00', 1)]);
        $csv = implode(PHP_EOL, ['sku,name,price,stock', 'A-1,Mug,bad,5', 'B-2,Pen,0,1']);
        $plan = new Planner($gateway)->plan(new ProductReader()->readCsvString($csv));
        self::assertSame([], $plan->missing);
        self::assertCount(1, $plan->errors);
        self::assertSame(['B-2'], $plan->unchanged);
    }
}
