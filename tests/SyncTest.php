<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync\Tests;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Trysac\WoocommerceProductSync\CatalogItem;
use Trysac\WoocommerceProductSync\GatewayException;
use Trysac\WoocommerceProductSync\InMemoryGateway;
use Trysac\WoocommerceProductSync\Planner;
use Trysac\WoocommerceProductSync\ProductReader;
use Trysac\WoocommerceProductSync\ProductRow;
use Trysac\WoocommerceProductSync\Sync;

/**
 * Tests of Sync and InMemoryGateway.
 *
 * @internal
 */
final class SyncTest extends TestCase
{
    private static function csv(string ...$lines): string
    {
        return implode(PHP_EOL, ['sku,name,price,stock', ...$lines]);
    }

    #[TestDox('a second run changes nothing')]
    public function testASecondRunChangesNothing(): void
    {
        $gateway = new InMemoryGateway();
        $csv = self::csv('A-1,Mug,9.90,5', 'B-2,Pen,1.00,1', 'C-3,Cup,2.00,2');
        $read = new ProductReader()->readCsvString($csv);

        $first = new Planner($gateway)->plan($read);
        self::assertCount(3, $first->creations);
        self::assertSame(3, new Sync($gateway)->apply($first)->applied);

        $second = new Planner($gateway)->plan($read);
        self::assertCount(0, $second->creations);
        self::assertCount(0, $second->updates);
        self::assertTrue($second->isEmpty());
        self::assertSame(0, new Sync($gateway)->apply($second)->applied);
        self::assertSame(3, $gateway->creates());
        self::assertSame(0, $gateway->updates());
    }

    public function testAGatewayFailureIsRecordedAndTheRestGoOn(): void
    {
        $gateway = new InMemoryGateway([], 100, ['B-2']);
        $read = new ProductReader()->readCsvString(self::csv('A-1,Mug,9.90,5', 'B-2,Pen,1.00,1', 'C-3,Cup,2.00,2'));
        $result = new Sync($gateway)->apply(new Planner($gateway)->plan($read));
        self::assertSame(2, $result->applied);
        self::assertSame(1, $result->failed);
        self::assertSame('applied: 2', 'applied: ' . $result->applied);
        self::assertSame('failed: 1', 'failed: ' . $result->failed);
        $failure = $result->failures[0] ?? self::fail('no failure');
        self::assertSame('B-2', $failure->sku);
        self::assertNull($gateway->find('B-2'));
    }

    public function testUpdatesAreApplied(): void
    {
        $gateway = new InMemoryGateway([new CatalogItem('A-1', 'Mug', '8.00', 5)]);
        $read = new ProductReader()->readCsvString(self::csv('A-1,Mug,9.90,5'));
        $result = new Sync($gateway)->apply(new Planner($gateway)->plan($read));
        self::assertSame(1, $result->applied);
        self::assertSame('9.90', $gateway->find('A-1')?->price);
        self::assertSame(1, $gateway->updates());
    }

    public function testAFullStoreRefusesWrites(): void
    {
        $gateway = new InMemoryGateway([], 1);
        $read = new ProductReader()->readCsvString(self::csv('A-1,Mug,9.90,5', 'B-2,Pen,1.00,1'));
        $result = new Sync($gateway)->apply(new Planner($gateway)->plan($read));
        self::assertSame(1, $result->applied);
        self::assertSame(1, $result->failed);
        self::assertSame(['A-1'], $gateway->skus());
    }

    public function testUpdatingAnUnknownProductFails(): void
    {
        $this->expectException(GatewayException::class);
        new InMemoryGateway()->update(new ProductRow('X', 'n', '1', 1), ['price']);
    }

    #[TestDox('JSON and CSV give the same plan')]
    public function testJsonAndCsvGiveTheSamePlan(): void
    {
        $gateway = new InMemoryGateway([new CatalogItem('A-1', 'Mug', '8.00', 5)]);
        $csv = new ProductReader()->readCsvString(self::csv('A-1,Mug,9.90,5', 'B-2,Pen,1.00,1'));
        $json = new ProductReader()->readJson('[{"sku":"A-1","name":"Mug","price":"9.90","stock":5},{"sku":"B-2","name":"Pen","price":"1.00","stock":1}]');
        $planner = new Planner($gateway);
        self::assertEquals($planner->plan($csv), $planner->plan($json));
    }

    public function testFiftyThousandRowsStayUnderSixtyFourMegabytes(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'wps');
        self::assertIsString($path);
        $handle = fopen($path, 'wb');
        self::assertNotFalse($handle);
        fwrite($handle, 'sku,name,price,stock' . PHP_EOL);
        for ($i = 0; $i < 50000; ++$i) {
            fwrite($handle, sprintf('S-%d,Item %d,%d.50,%d', $i, $i, $i % 100, $i % 7) . PHP_EOL);
        }
        fclose($handle);
        try {
            $before = memory_get_peak_usage();
            $plan = new Planner(new InMemoryGateway())->plan(new ProductReader()->readCsvFile($path));
            $increase = memory_get_peak_usage() - $before;
            self::assertCount(50000, $plan->creations);
            self::assertLessThan(64 * 1024 * 1024, $increase);
        } finally {
            unlink($path);
        }
    }
}
