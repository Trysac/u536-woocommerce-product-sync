<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync;

/**
 * A gateway that keeps products in memory, for tests and previews.
 */
final class InMemoryGateway implements ProductGateway
{
    /** @var array<string, CatalogItem> */
    private array $items = [];

    private int $createCalls = 0;

    private int $updateCalls = 0;

    /**
     * Creates an in-memory gateway.
     *
     * @param list<CatalogItem> $items initial catalogue
     * @param int $maxEntries writes are refused with a GatewayException beyond this size
     * @param list<string> $failingSkus SKUs whose writes always fail, to simulate store errors
     */
    public function __construct(array $items = [], private readonly int $maxEntries = 100000, private readonly array $failingSkus = [])
    {
        foreach ($items as $item) {
            $this->items[$item->sku] = $item;
        }
    }

    /**
     * Finds a product by SKU.
     */
    public function find(string $sku): ?CatalogItem
    {
        return $this->items[$sku] ?? null;
    }

    /**
     * Lists the SKUs held in memory.
     *
     * @return list<string>
     */
    public function skus(): array
    {
        return array_map(static fn(int|string $key): string => (string) $key, array_keys($this->items));
    }

    /**
     * Creates a product.
     */
    public function create(ProductRow $row): void
    {
        ++$this->createCalls;
        $this->guard($row->sku);
        if (count($this->items) >= $this->maxEntries) {
            throw new GatewayException('store is full', 'store_full');
        }
        $this->items[$row->sku] = new CatalogItem($row->sku, $row->name, $row->price, $row->stock);
    }

    /**
     * Updates the listed fields of a product.
     *
     * @param list<string> $fields any of name, price, stock
     */
    public function update(ProductRow $row, array $fields): void
    {
        ++$this->updateCalls;
        $this->guard($row->sku);
        $current = $this->items[$row->sku] ?? null;
        if (null === $current) {
            throw new GatewayException('product not found', 'not_found');
        }
        $this->items[$row->sku] = new CatalogItem(
            $current->sku,
            in_array('name', $fields, true) ? $row->name : $current->name,
            in_array('price', $fields, true) ? $row->price : $current->price,
            in_array('stock', $fields, true) ? $row->stock : $current->stock,
        );
    }

    /**
     * Returns how many times create was called.
     */
    public function creates(): int
    {
        return $this->createCalls;
    }

    /**
     * Returns how many times update was called.
     */
    public function updates(): int
    {
        return $this->updateCalls;
    }

    private function guard(string $sku): void
    {
        if (in_array($sku, $this->failingSkus, true)) {
            throw new GatewayException('simulated store failure', 'simulated');
        }
    }
}
