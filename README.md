# woocommerce-product-sync

Plans and applies product changes for a WooCommerce store from CSV or JSON, with validation per row, a preview and safe repeated runs.

## Why

Importing a price list straight into a shop breaks products when a column moves or a price has a comma. This library validates each row, shows the difference with the current catalogue and applies only what changed, through a small interface.

## Install

The package is not published. Install it from the repository:

```
composer config repositories.wps vcs https://github.com/Trysac/u536-woocommerce-product-sync
composer require trysac/u536-woocommerce-product-sync:dev-main
```

## Usage

```php
<?php
require 'vendor/autoload.php';
use Trysac\WoocommerceProductSync\{InMemoryGateway, Planner, ProductReader, Sync};
$gateway = new InMemoryGateway();
$read = (new ProductReader())->readCsvString('sku,name,price,stock' . PHP_EOL . 'A-1,Mug,9.90,5');
$plan = (new Planner($gateway))->plan($read);
$result = (new Sync($gateway))->apply($plan);
echo $result->applied, ' applied, ', count($plan->creations), ' creations', PHP_EOL;
```

- `ProductReader` reads CSV (line by line, `,` or `;`, optional byte order mark, columns found by header name) or a JSON list of objects with `sku`, `name`, `price`, `stock`. A bad row becomes a `RowError` such as `row 3: price is not a decimal`; the other rows are still planned. A SKU that appears twice is rejected on every line that carries it (`rows 2 and 7: duplicate SKU A-1`).
- `Planner::plan($read)` returns a `Plan` with `creations`, `updates` (for example `price: 8.00 -> 9.90`), `unchanged` SKUs, `missing` SKUs and `errors`. Missing products are only listed; nothing is ever deleted.
- `Sync::apply($plan)` calls the gateway once per change and returns a `SyncResult` with `applied`, `failed` and `failures`. A failing product is recorded with its SKU and the rest go on. Running the same input again produces an empty plan.
- `WooGateway` uses only `wc_get_product_id_by_sku`, `wc_get_product` and the product getters, setters and `save`. Creating a product needs the `WC_Product_Simple` class or an injected factory closure. It cannot list the catalogue, so pass the known SKUs to its constructor to get `missing` entries.
- `ProductGateway` is the interface; `InMemoryGateway` implements it for tests and previews and refuses writes beyond its maximum size with `store_full`.

## Limits

Default limits: 100000 rows, 10 MB per file or text, JSON depth 8, 64 KB per CSV line. Product names are at most 255 bytes and SKUs at most 100 bytes. All errors extend `SyncException` and expose a stable `errorCode()`.

## Security

See [docs/SECURITY.md](docs/SECURITY.md) for the threat model.

## License

MIT.
