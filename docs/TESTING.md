# Testing

## Running

```sh
php vendor/bin/phpunit   # PHPUnit tests, including property-style tests
```

## Policy

- Tests exercise the public API and assert returned values, thrown exceptions and their messages.
- Property-style tests in `tests/TextPropertiesTest.php` check that CSV and JSON of the same generated data give equal plans, using seeded `mt_srand` values so every run checks the same cases.
- Tests use no network and do not depend on test order.

## Test files

- `tests/PlannerTest.php`: create, update, unchanged and missing classification; describing name and stock differences; rejected rows not reported as missing.
- `tests/ProductReaderTest.php`: valid rows, bad price, duplicate SKUs, byte order mark with semicolons and moved columns, row-level problems, missing column and empty input, row and size limits, reading a file, missing file, JSON reading and JSON errors.
- `tests/SyncTest.php`: a second run changes nothing, gateway failure recording, updates applied, full store refusing writes, updating an unknown product, CSV and JSON giving the same plan, and a 50000-row memory check below 64 MB.
- `tests/TextPropertiesTest.php`: CSV and JSON equivalence over 15 seeds.
- `tests/TextTest.php`: `Text::snippet` truncation and error codes of the exception classes.
- `tests/WooGatewayTest.php`: find, unknown SKU and unmanaged stock, create and update setter calls, unknown product, missing product class, factory product without setters, known SKUs.
- `tests/FakeProduct.php` and `tests/FakeWoo.php`: test doubles of a WooCommerce product and its registry.
- `tests/wc-stubs.php`: global function doubles for `wc_get_product_id_by_sku` and `wc_get_product`.

## Layout

Tests live in `tests/` in the namespace `Trysac\WoocommerceProductSync\Tests`, one `*Test.php` class per area.
