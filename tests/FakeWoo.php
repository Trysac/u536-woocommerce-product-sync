<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync\Tests;

/**
 * The registry behind the WordPress function doubles.
 *
 * @internal
 */
final class FakeWoo
{
    /** @var array<string, int> */
    public static array $ids = [];

    /** @var array<int, FakeProduct> */
    public static array $products = [];

    public static function reset(): void
    {
        self::$ids = [];
        self::$products = [];
    }
}
