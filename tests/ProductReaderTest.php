<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync\Tests;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Trysac\WoocommerceProductSync\InputException;
use Trysac\WoocommerceProductSync\ProductReader;

/**
 * Tests of ProductReader.
 *
 * @internal
 */
final class ProductReaderTest extends TestCase
{
    private static function csv(string ...$lines): string
    {
        return implode(PHP_EOL, ['sku,name,price,stock', ...$lines]);
    }

    public function testReadsAValidRow(): void
    {
        $result = new ProductReader()->readCsvString(self::csv('A-1,Mug,9.90,5'));
        self::assertSame([], $result->errors);
        self::assertCount(1, $result->rows);
        $row = $result->rows[0];
        self::assertSame('9.90', $row->price);
        self::assertSame(5, $row->stock);
    }

    public function testABadPriceIsReportedAndOtherRowsAreKept(): void
    {
        $result = new ProductReader()->readCsvString(self::csv('A-1,Mug,9.90,5', 'A-2,Pen,"9,90x",3', 'A-3,Cup,2.00,1'));
        self::assertCount(2, $result->rows);
        self::assertCount(1, $result->errors);
        $error = $result->errors[0];
        self::assertSame('row 3: price is not a decimal', $error->message);
    }

    public function testDuplicateSkusNameBothLinesAndNeitherIsKept(): void
    {
        $result = new ProductReader()->readCsvString(self::csv(
            'A-1,Mug,9.90,5',
            'B-2,Pen,1.00,1',
            'C-3,Cup,2.00,2',
            'D-4,Bowl,3.00,3',
            'E-5,Fork,4.00,4',
            'A-1,Mug,9.50,5',
        ));
        $error = $result->errors[0] ?? self::fail('no error');
        self::assertSame('rows 2 and 7: duplicate SKU A-1', $error->message);
        self::assertCount(4, $result->rows);
        foreach ($result->rows as $row) {
            self::assertNotSame('A-1', $row->sku);
        }
    }

    public function testAcceptsByteOrderMarkSemicolonAndMovedColumns(): void
    {
        $csv = hex2bin('EFBBBF') . implode(PHP_EOL, ['Price;SKU;Stock;Name', '9.90;A-1;5;Mug']);
        $result = new ProductReader()->readCsvString($csv);
        self::assertSame([], $result->errors);
        $row = $result->rows[0] ?? self::fail('no row');
        self::assertSame('A-1', $row->sku);
        self::assertSame('Mug', $row->name);
        self::assertSame(5, $row->stock);
    }

    public function testOtherRowProblems(): void
    {
        $result = new ProductReader()->readCsvString(self::csv(
            ',Mug,1.00,1',
            'A-1,,1.00,1',
            'A-2,Pen,1.00,x',
            'A-3,Cup',
            '',
            'A-4,Ok,0.5,0',
        ));
        self::assertCount(1, $result->rows);
        $messages = array_map(static fn($e): string => $e->message, $result->errors);
        self::assertSame([
            'row 2: sku is empty or too long',
            'row 3: name is empty or too long',
            'row 4: stock is not an integer',
            'row 5: wrong number of columns',
        ], $messages);
    }

    public function testMissingColumnAndEmptyInput(): void
    {
        try {
            new ProductReader()->readCsvString('sku,name,price');
            self::fail('expected an exception');
        } catch (InputException $e) {
            self::assertSame('missing_column', $e->errorCode());
        }
        $this->expectException(InputException::class);
        new ProductReader()->readCsvString('');
    }

    public function testLimits(): void
    {
        try {
            new ProductReader(2)->readCsvString(self::csv('A,a,1,1', 'B,b,1,1', 'C,c,1,1'));
            self::fail('expected an exception');
        } catch (InputException $e) {
            self::assertSame('too_many_rows', $e->errorCode());
        }
        try {
            new ProductReader(10, 5)->readCsvString(self::csv('A,a,1,1'));
            self::fail('expected an exception');
        } catch (InputException $e) {
            self::assertSame('input_too_large', $e->errorCode());
        }
        $this->expectException(InputException::class);
        new ProductReader(10, 5)->readJson('[1,2,3,4,5,6]');
    }

    public function testReadsAFile(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'wps');
        self::assertIsString($path);
        file_put_contents($path, self::csv('A-1,Mug,9.90,5'));
        try {
            self::assertCount(1, new ProductReader()->readCsvFile($path)->rows);
            $this->expectException(InputException::class);
            new ProductReader(10, 3)->readCsvFile($path);
        } finally {
            unlink($path);
        }
    }

    public function testAMissingFileFails(): void
    {
        $this->expectException(InputException::class);
        $this->expectExceptionMessage('file cannot be read');
        new ProductReader()->readCsvFile('/nonexistent/dir/file.csv');
    }

    public function testReadsJson(): void
    {
        $json = '[{"sku":"A","name":"N","price":"1.00","stock":1},1,{"sku":"","name":"x","price":2,"stock":"3"},{"sku":"B","name":"n","price":2,"stock":"3"}]';
        $result = new ProductReader()->readJson(hex2bin('EFBBBF') . $json);
        self::assertCount(2, $result->rows);
        self::assertSame('2', $result->rows[1]->price);
        $first = $result->errors[0] ?? self::fail('no error');
        $second = $result->errors[1] ?? self::fail('no error');
        self::assertSame('row 2: not an object', $first->message);
        self::assertSame('row 3: sku is empty or too long', $second->message);
    }

    #[TestDox('JSON errors')]
    public function testJsonErrors(): void
    {
        foreach (['{bad', '{"a":1}', '"text"', '[[[[[[[[[[1]]]]]]]]]]'] as $input) {
            try {
                new ProductReader()->readJson($input);
                self::fail('expected an exception for ' . $input);
            } catch (InputException $e) {
                self::assertSame('invalid_json', $e->errorCode());
            }
        }
        $this->expectException(InputException::class);
        new ProductReader(1)->readJson('[1,2]');
    }
}
