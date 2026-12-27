<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync;

/**
 * A problem found in one row of the input.
 */
final readonly class RowError
{
    /**
     * Creates a row error.
     */
    public function __construct(
        /** One-based row number (the header of a CSV is row 1). */
        public int $line,
        /** Message, for example `row 3: price is not a decimal`. */
        public string $message,
        /** The SKU of the row when it could be read. */
        public ?string $sku = null,
    ) {}
}
