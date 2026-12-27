<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync;

/**
 * The preview of a run: what would be created, updated, left alone or is missing.
 */
final readonly class Plan
{
    /**
     * Creates a plan.
     *
     * @param list<Change> $creations products to create
     * @param list<Change> $updates products to update
     * @param list<string> $unchanged SKUs that are already equal
     * @param list<string> $missing catalogue SKUs absent from the file; never deleted
     * @param list<RowError> $errors rows that were rejected
     */
    public function __construct(
        /** Products to create. */
        public array $creations,
        /** Products to update. */
        public array $updates,
        /** SKUs that are already equal. */
        public array $unchanged,
        /** Catalogue SKUs absent from the file; they are only listed. */
        public array $missing,
        /** Rows that were rejected. */
        public array $errors,
    ) {}

    /**
     * Tells whether applying this plan would change nothing.
     */
    public function isEmpty(): bool
    {
        return [] === $this->creations && [] === $this->updates;
    }
}
