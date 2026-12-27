<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync;

/**
 * Applies a Plan through a gateway, one call per change.
 */
final class Sync
{
    /**
     * Creates a sync over a gateway.
     */
    public function __construct(private readonly ProductGateway $gateway) {}

    /**
     * Applies every creation and update; a failing product is recorded and the rest go on.
     */
    public function apply(Plan $plan): SyncResult
    {
        $applied = 0;
        $failures = [];
        foreach ([...$plan->creations, ...$plan->updates] as $change) {
            try {
                if (Change::CREATE === $change->type) {
                    $this->gateway->create($change->row);
                } else {
                    $this->gateway->update($change->row, array_map(static fn(int|string $field): string => (string) $field, array_keys($change->changes)));
                }
                ++$applied;
            } catch (\Throwable $error) {
                $failures[] = new Failure($change->row->sku, Text::snippet($error->getMessage()));
            }
        }

        return new SyncResult($applied, count($failures), $failures);
    }
}
