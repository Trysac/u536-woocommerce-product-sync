<?php

declare(strict_types=1);

namespace Trysac\WoocommerceProductSync;

/**
 * Gateway over the WordPress and WooCommerce functions.
 *
 * It uses only wc_get_product_id_by_sku, wc_get_product and the product getters, setters and save.
 * Tests replace those functions with doubles; it was not run inside a WordPress site.
 */
final class WooGateway implements ProductGateway
{
    private const FN_ID = 'wc_get_product_id_by_sku';

    private const FN_GET = 'wc_get_product';

    /**
     * Creates a gateway over the WooCommerce functions.
     *
     * @param list<string> $knownSkus SKUs of the store, used to report missing products
     * @param (\Closure(): object)|null $productFactory builds a new empty product; defaults to WC_Product_Simple
     */
    public function __construct(private readonly array $knownSkus = [], private readonly ?\Closure $productFactory = null) {}

    /**
     * Finds a product by SKU.
     */
    public function find(string $sku): ?CatalogItem
    {
        $product = $this->product($sku);
        if (null === $product) {
            return null;
        }

        return new CatalogItem(
            $sku,
            self::text($this->method($product, 'get_name')),
            self::text($this->method($product, 'get_regular_price')),
            self::whole($this->method($product, 'get_stock_quantity')),
        );
    }

    /**
     * Returns the SKUs given to the constructor.
     *
     * @return list<string>
     */
    public function skus(): array
    {
        return $this->knownSkus;
    }

    /**
     * Creates a simple product.
     */
    public function create(ProductRow $row): void
    {
        $product = null !== $this->productFactory ? ($this->productFactory)() : self::newSimpleProduct();
        $this->method($product, 'set_sku', [$row->sku]);
        $this->method($product, 'set_name', [$row->name]);
        $this->method($product, 'set_regular_price', [$row->price]);
        $this->method($product, 'set_manage_stock', [true]);
        $this->method($product, 'set_stock_quantity', [$row->stock]);
        $this->method($product, 'save');
    }

    /**
     * Updates the listed fields of an existing product.
     *
     * @param list<string> $fields any of name, price, stock
     */
    public function update(ProductRow $row, array $fields): void
    {
        $product = $this->product($row->sku);
        if (null === $product) {
            throw new GatewayException('product not found', 'not_found');
        }
        if (in_array('name', $fields, true)) {
            $this->method($product, 'set_name', [$row->name]);
        }
        if (in_array('price', $fields, true)) {
            $this->method($product, 'set_regular_price', [$row->price]);
        }
        if (in_array('stock', $fields, true)) {
            $this->method($product, 'set_manage_stock', [true]);
            $this->method($product, 'set_stock_quantity', [$row->stock]);
        }
        $this->method($product, 'save');
    }

    private function product(string $sku): ?object
    {
        $id = $this->call(self::FN_ID, [$sku]);
        if (!is_numeric($id) || (int) $id <= 0) {
            return null;
        }
        $product = $this->call(self::FN_GET, [(int) $id]);

        return is_object($product) ? $product : null;
    }

    private static function newSimpleProduct(): object
    {
        $class = 'WC_Product_Simple';
        if (!class_exists($class)) {
            throw new GatewayException('WC_Product_Simple is not available', 'missing_class');
        }

        $product = new $class();
        if (!is_object($product)) {
            throw new GatewayException('WC_Product_Simple is not available', 'missing_class');
        }

        return $product;
    }

    /**
     * @param list<mixed> $args
     */
    private function call(string $function, array $args): mixed
    {
        if (!is_callable($function)) {
            throw new GatewayException('WordPress function is not available: ' . $function, 'missing_function');
        }

        return call_user_func_array($function, $args);
    }

    /**
     * @param list<mixed> $args
     */
    private function method(object $product, string $name, array $args = []): mixed
    {
        $callable = [$product, $name];
        if (!is_callable($callable)) {
            throw new GatewayException('product method is not available: ' . $name, 'missing_method');
        }

        return call_user_func_array($callable, $args);
    }

    private static function text(mixed $value): string
    {
        return is_string($value) || is_int($value) || is_float($value) ? (string) $value : '';
    }

    private static function whole(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }
}
