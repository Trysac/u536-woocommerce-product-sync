<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync;

/**
 * The outcome of applying a plan.
 */
final readonly class SyncResult
{
    /**
     * Creates a sync result.
     *
     * @param list<Failure> $failures one entry per failed product
     */
    public function __construct(
        /** Number of changes the gateway accepted. */
        public int $applied,
        /** Number of changes the gateway refused. */
        public int $failed,
        /** One entry per failed product. */
        public array $failures,
    ) {}
}
