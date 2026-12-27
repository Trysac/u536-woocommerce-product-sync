<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync;

/**
 * Rows and errors read from one input.
 */
final readonly class ReadResult
{
    /**
     * Creates a read result.
     *
     * @param list<ProductRow> $rows valid rows in file order
     * @param list<RowError> $errors problems found, one per bad row
     */
    public function __construct(
        /** Valid rows in file order. */
        public array $rows,
        /** Problems found, one per bad row. */
        public array $errors,
    ) {}
}
