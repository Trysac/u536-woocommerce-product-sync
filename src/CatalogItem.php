<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync;

/**
 * A product as it exists in the catalogue.
 */
final readonly class CatalogItem
{
    /**
     * Creates a catalogue item.
     */
    public function __construct(
        /** Stock keeping unit. */
        public string $sku,
        /** Product name. */
        public string $name,
        /** Regular price as a string. */
        public string $price,
        /** Units in stock. */
        public int $stock,
    ) {}
}
