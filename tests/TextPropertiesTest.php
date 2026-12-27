<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Trysac\WoocommerceProductSync\CatalogItem;
use Trysac\WoocommerceProductSync\InMemoryGateway;
use Trysac\WoocommerceProductSync\Planner;
use Trysac\WoocommerceProductSync\ProductReader;

/**
 * Property tests: CSV and JSON of the same data give equal plans.
 *
 * @internal
 */
final class TextPropertiesTest extends TestCase
{
    /**
     * @return iterable<string, array{int}>
     */
    public static function seeds(): iterable
    {
        for ($seed = 1; $seed <= 15; ++$seed) {
            yield 'seed ' . $seed => [$seed];
        }
    }

    #[DataProvider('seeds')]
    public function testCsvAndJsonPlansAreEqual(int $seed): void
    {
        mt_srand($seed);
        $count = mt_rand(1, 20);
        $rows = [];
        $items = [];
        for ($i = 0; $i < $count; ++$i) {
            $row = [
                'sku' => 'S-' . $i,
                'name' => 'Item' . mt_rand(1, 3),
                'price' => mt_rand(0, 500) . '.' . sprintf('%02d', mt_rand(0, 99)),
                'stock' => mt_rand(0, 50),
            ];
            $rows[] = $row;
            if (0 === mt_rand(0, 1)) {
                $items[] = new CatalogItem($row['sku'], 'Item1', $row['price'], mt_rand(0, 1) * $row['stock']);
            }
        }
        $items[] = new CatalogItem('OLD', 'Old', '1.00', 1);
        $delimiter = 0 === $seed % 2 ? ';' : ',';
        $lines = [implode($delimiter, ['sku', 'name', 'price', 'stock'])];
        foreach ($rows as $row) {
            $lines[] = implode($delimiter, [$row['sku'], $row['name'], $row['price'], (string) $row['stock']]);
        }
        $prefix = 1 === $seed % 3 ? (string) hex2bin('EFBBBF') : '';
        $reader = new ProductReader();
        $planner = new Planner(new InMemoryGateway($items));

        $fromCsv = $planner->plan($reader->readCsvString($prefix . implode(PHP_EOL, $lines)));
        $fromJson = $planner->plan($reader->readJson(json_encode($rows, JSON_THROW_ON_ERROR)));

        self::assertEquals($fromJson, $fromCsv);
        self::assertSame($count, count($fromCsv->creations) + count($fromCsv->updates) + count($fromCsv->unchanged));
        self::assertSame(['OLD'], $fromCsv->missing);
    }
}
