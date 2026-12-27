<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync;

/**
 * A change that the gateway refused.
 */
final readonly class Failure
{
    /**
     * Creates a failure record.
     */
    public function __construct(
        /** SKU of the product that failed. */
        public string $sku,
        /** Short reason. */
        public string $message,
    ) {}
}
