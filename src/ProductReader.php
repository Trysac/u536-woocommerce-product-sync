<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync;

/**
 * Reads product rows from CSV (line by line) or JSON, validating each row.
 *
 * Columns are found by header name, so their order does not matter. A byte order mark and the
 * separators comma and semicolon are accepted. A bad row becomes a RowError; the others are kept.
 */
final class ProductReader
{
    /** Default maximum number of data rows. */
    public const MAX_ROWS = 100000;

    /** Default maximum size in bytes of a file or text. */
    public const MAX_BYTES = 10485760;

    /** Maximum nesting depth of a JSON document. */
    public const MAX_JSON_DEPTH = 8;

    private const MAX_LINE = 65536;

    private const COLUMNS = ['sku', 'name', 'price', 'stock'];

    /**
     * Creates a reader with limits.
     *
     * @param int $maxRows maximum number of data rows
     * @param int $maxBytes maximum size in bytes of a file or text
     */
    public function __construct(private readonly int $maxRows = self::MAX_ROWS, private readonly int $maxBytes = self::MAX_BYTES) {}

    /**
     * Reads a CSV file as a stream.
     *
     * @throws InputException when the file cannot be read, is too large or has no valid header
     */
    public function readCsvFile(string $path): ReadResult
    {
        $size = is_file($path) && is_readable($path) ? filesize($path) : false;
        if (false === $size) {
            throw new InputException('file cannot be read', 'file_unreadable');
        }
        if ($size > $this->maxBytes) {
            throw new InputException('input is too large', 'input_too_large');
        }
        $handle = fopen($path, 'rb');
        if (false === $handle) {
            throw new InputException('file cannot be opened', 'file_unreadable');
        }
        try {
            return $this->readCsvStream($handle);
        } finally {
            fclose($handle);
        }
    }

    /**
     * Reads CSV text.
     *
     * @throws InputException when the text is too large or has no valid header
     */
    public function readCsvString(string $csv): ReadResult
    {
        if (strlen($csv) > $this->maxBytes) {
            throw new InputException('input is too large', 'input_too_large');
        }
        $handle = fopen('php://memory', 'r+b');
        if (false === $handle) {
            throw new InputException('memory stream cannot be opened', 'file_unreadable');
        }
        try {
            fwrite($handle, $csv);
            rewind($handle);

            return $this->readCsvStream($handle);
        } finally {
            fclose($handle);
        }
    }

    /**
     * Reads CSV from an open stream, one record at a time.
     *
     * @param resource $stream a readable stream positioned at the header
     *
     * @throws InputException when the header is missing or lacks a column, or there are too many rows
     */
    public function readCsvStream($stream): ReadResult
    {
        $header = fgets($stream, self::MAX_LINE + 1);
        if (false === $header) {
            throw new InputException('input is empty', 'empty_input');
        }
        $bom = hex2bin('EFBBBF');
        if (is_string($bom) && str_starts_with($header, $bom)) {
            $header = substr($header, 3);
        }
        $delimiter = substr_count($header, ';') > substr_count($header, ',') ? ';' : ',';
        $index = [];
        foreach (str_getcsv(trim($header), $delimiter, '"', '') as $position => $name) {
            $index[strtolower(trim((string) $name))] = $position;
        }
        foreach (self::COLUMNS as $column) {
            if (!isset($index[$column])) {
                throw new InputException('missing column: ' . $column, 'missing_column');
            }
        }
        $need = max($index['sku'], $index['name'], $index['price'], $index['stock']) + 1;

        $rows = [];
        $first = [];
        $errors = [];
        $line = 1;
        while (false !== ($record = fgetcsv($stream, self::MAX_LINE, $delimiter, '"', ''))) {
            ++$line;
            if ([null] === $record) {
                continue;
            }
            if ($line - 1 > $this->maxRows) {
                throw new InputException('too many rows', 'too_many_rows');
            }
            if (count($record) < $need) {
                $errors[] = new RowError($line, sprintf('row %d: wrong number of columns', $line));

                continue;
            }
            $this->add($line, $this->validate($line, $record[$index['sku']] ?? null, $record[$index['name']] ?? null, $record[$index['price']] ?? null, $record[$index['stock']] ?? null), $rows, $first, $errors);
        }

        return new ReadResult(array_values($rows), $errors);
    }

    /**
     * Reads a JSON list of objects with the keys sku, name, price and stock.
     *
     * @throws InputException when the text is too large, not valid JSON, not a list or has too many rows
     */
    public function readJson(string $json): ReadResult
    {
        if (strlen($json) > $this->maxBytes) {
            throw new InputException('input is too large', 'input_too_large');
        }
        $bom = hex2bin('EFBBBF');
        if (is_string($bom) && str_starts_with($json, $bom)) {
            $json = substr($json, 3);
        }
        try {
            $data = json_decode($json, true, self::MAX_JSON_DEPTH, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new InputException('input is not valid JSON', 'invalid_json', $e);
        }
        if (!is_array($data) || !array_is_list($data)) {
            throw new InputException('JSON must be a list of objects', 'invalid_json');
        }
        if (count($data) > $this->maxRows) {
            throw new InputException('too many rows', 'too_many_rows');
        }
        $rows = [];
        $first = [];
        $errors = [];
        foreach ($data as $position => $item) {
            $line = $position + 1;
            if (!is_array($item)) {
                $errors[] = new RowError($line, sprintf('row %d: not an object', $line));

                continue;
            }
            $this->add($line, $this->validate($line, $item['sku'] ?? null, $item['name'] ?? null, $item['price'] ?? null, $item['stock'] ?? null), $rows, $first, $errors);
        }

        return new ReadResult(array_values($rows), $errors);
    }

    private function validate(int $line, mixed $sku, mixed $name, mixed $price, mixed $stock): ProductRow|RowError
    {
        $skuText = is_string($sku) ? trim($sku) : '';
        if ('' === $skuText || strlen($skuText) > 100) {
            return new RowError($line, sprintf('row %d: sku is empty or too long', $line));
        }
        $nameText = is_string($name) ? trim($name) : '';
        if ('' === $nameText || strlen($nameText) > 255) {
            return new RowError($line, sprintf('row %d: name is empty or too long', $line), $skuText);
        }
        $priceText = is_int($price) ? (string) $price : (is_string($price) ? trim($price) : '');
        if (1 !== preg_match('/^\d{1,12}(\.\d{1,4})?\z/', $priceText)) {
            return new RowError($line, sprintf('row %d: price is not a decimal', $line), $skuText);
        }
        $stockText = is_int($stock) ? (string) $stock : (is_string($stock) ? trim($stock) : '');
        if (1 !== preg_match('/^\d{1,9}\z/', $stockText)) {
            return new RowError($line, sprintf('row %d: stock is not an integer', $line), $skuText);
        }

        return new ProductRow($skuText, $nameText, $priceText, (int) $stockText);
    }

    /**
     * @param array<string, ProductRow> $rows
     * @param array<string, int> $first
     * @param list<RowError> $errors
     */
    private function add(int $line, ProductRow|RowError $result, array &$rows, array &$first, array &$errors): void
    {
        if ($result instanceof RowError) {
            $errors[] = $result;
            if (null !== $result->sku) {
                if (isset($first[$result->sku])) {
                    unset($rows[$result->sku]);
                } else {
                    $first[$result->sku] = $line;
                }
            }

            return;
        }
        if (isset($first[$result->sku])) {
            $message = sprintf('rows %d and %d: duplicate SKU %s', $first[$result->sku], $line, Text::snippet($result->sku, 60));
            $errors[] = new RowError($line, $message, $result->sku);
            unset($rows[$result->sku]);

            return;
        }
        $first[$result->sku] = $line;
        $rows[$result->sku] = $result;
    }
}
