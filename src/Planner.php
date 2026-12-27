<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync;

/**
 * Compares rows with the catalogue and builds a Plan without changing anything.
 */
final class Planner
{
    /**
     * Creates a planner over a gateway.
     */
    public function __construct(private readonly ProductGateway $gateway) {}

    /**
     * Plans the changes needed to make the catalogue match the rows.
     *
     * Products absent from the rows are only listed as missing; nothing is ever deleted.
     */
    public function plan(ReadResult $read): Plan
    {
        $creations = [];
        $updates = [];
        $unchanged = [];
        $seen = [];
        foreach ($read->rows as $row) {
            $seen[(string) $row->sku] = true;
            $current = $this->gateway->find($row->sku);
            if (null === $current) {
                $creations[] = new Change(Change::CREATE, $row);

                continue;
            }
            $diff = self::diff($current, $row);
            if ([] === $diff) {
                $unchanged[] = $row->sku;
            } else {
                $updates[] = new Change(Change::UPDATE, $row, $diff);
            }
        }
        foreach ($read->errors as $error) {
            if (null !== $error->sku) {
                $seen[$error->sku] = true;
            }
        }
        $missing = [];
        foreach ($this->gateway->skus() as $sku) {
            if (!isset($seen[$sku])) {
                $missing[] = $sku;
            }
        }

        return new Plan($creations, $updates, $unchanged, $missing, $read->errors);
    }

    /**
     * @return array<string, array{from: string, to: string}>
     */
    private static function diff(CatalogItem $current, ProductRow $row): array
    {
        $diff = [];
        if ($current->name !== $row->name) {
            $diff['name'] = ['from' => $current->name, 'to' => $row->name];
        }
        if (self::canonical($current->price) !== self::canonical($row->price)) {
            $diff['price'] = ['from' => $current->price, 'to' => $row->price];
        }
        if ($current->stock !== $row->stock) {
            $diff['stock'] = ['from' => (string) $current->stock, 'to' => (string) $row->stock];
        }

        return $diff;
    }

    private static function canonical(string $price): string
    {
        $price = trim($price);
        if ('' === $price) {
            return '';
        }
        $parts = explode('.', $price, 2);
        $whole = ltrim($parts[0], '0');
        if ('' === $whole) {
            $whole = '0';
        }
        $fraction = rtrim($parts[1] ?? '', '0');

        return '' === $fraction ? $whole : $whole . '.' . $fraction;
    }
}
