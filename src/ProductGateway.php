<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync;

/**
 * The small interface between the planner and a product store.
 */
interface ProductGateway
{
    /**
     * Finds a product by SKU.
     *
     * @return CatalogItem|null the product, or null when the SKU is unknown
     */
    public function find(string $sku): ?CatalogItem;

    /**
     * Lists the SKUs the store is known to hold, used to report missing products.
     *
     * @return list<string>
     */
    public function skus(): array;

    /**
     * Creates a product.
     *
     * @throws GatewayException when the store refuses it
     */
    public function create(ProductRow $row): void;

    /**
     * Updates the listed fields of an existing product with the values of the row.
     *
     * @param list<string> $fields any of name, price, stock
     *
     * @throws GatewayException when the product is missing or the store refuses it
     */
    public function update(ProductRow $row, array $fields): void;
}
