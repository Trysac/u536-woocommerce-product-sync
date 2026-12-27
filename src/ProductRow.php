<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync;

/**
 * One validated product row of an input file.
 */
final readonly class ProductRow
{
    /**
     * Creates a product row.
     */
    public function __construct(
        /** Stock keeping unit, trimmed. */
        public string $sku,
        /** Product name. */
        public string $name,
        /** Decimal price kept as a string. */
        public string $price,
        /** Units in stock. */
        public int $stock,
    ) {}
}
