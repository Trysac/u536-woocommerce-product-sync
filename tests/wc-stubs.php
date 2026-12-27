<?php

declare(strict_types=1);

namespace {
    use Trysac\WoocommerceProductSync\Tests\FakeProduct;
    use Trysac\WoocommerceProductSync\Tests\FakeWoo;

    if (!function_exists('wc_get_product_id_by_sku')) {
        function wc_get_product_id_by_sku(string $sku): int
        {
            return FakeWoo::$ids[$sku] ?? 0;
        }
    }

    if (!function_exists('wc_get_product')) {
        function wc_get_product(int $id): ?FakeProduct
        {
            return FakeWoo::$products[$id] ?? null;
        }
    }
}
