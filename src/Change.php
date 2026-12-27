<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync;

/**
 * One planned change: a creation or an update.
 */
final readonly class Change
{
    /** Marks a creation. */
    public const CREATE = 'create';

    /** Marks an update. */
    public const UPDATE = 'update';

    /**
     * Creates a change.
     *
     * @param array<string, array{from: string, to: string}> $changes changed fields
     */
    public function __construct(
        /** Kind of change, CREATE or UPDATE. */
        public string $type,
        /** The wanted state of the product. */
        public ProductRow $row,
        /** @var array<string, array{from: string, to: string}> Changed fields with old and new value. */
        public array $changes = [],
    ) {}

    /**
     * Describes the changed fields, for example `price: 8.00 -> 9.90`.
     */
    public function describe(): string
    {
        $parts = [];
        foreach ($this->changes as $field => $change) {
            $parts[] = sprintf('%s: %s -> %s', $field, $change['from'], $change['to']);
        }

        return implode('; ', $parts);
    }
}
