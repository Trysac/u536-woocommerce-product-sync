<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync\Tests;

/**
 * A double of a WooCommerce product that records the setter calls.
 *
 * @internal
 */
final class FakeProduct
{
    /** @var list<string> */
    public array $calls = [];

    public function __construct(private string $name = '', private string $price = '', private ?int $stock = null) {}

    public function get_name(): string
    {
        return $this->name;
    }

    public function get_regular_price(): string
    {
        return $this->price;
    }

    public function get_stock_quantity(): ?int
    {
        return $this->stock;
    }

    public function set_sku(string $sku): void
    {
        $this->calls[] = 'set_sku:' . $sku;
    }

    public function set_name(string $name): void
    {
        $this->calls[] = 'set_name:' . $name;
    }

    public function set_regular_price(string $price): void
    {
        $this->calls[] = 'set_regular_price:' . $price;
    }

    public function set_manage_stock(bool $manage): void
    {
        $this->calls[] = 'set_manage_stock:' . ($manage ? 'true' : 'false');
    }

    public function set_stock_quantity(int $stock): void
    {
        $this->calls[] = 'set_stock_quantity:' . $stock;
    }

    public function save(): int
    {
        $this->calls[] = 'save';

        return 1;
    }
}
