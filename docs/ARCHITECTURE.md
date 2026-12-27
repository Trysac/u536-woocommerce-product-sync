# Architecture

The library has four steps: read, plan, apply, and a gateway behind them.

- `ProductReader` turns CSV or JSON into a `ReadResult` holding valid `ProductRow` objects and `RowError` objects. CSV is read with `fgetcsv`, one record at a time. Duplicate SKUs are rejected on every line that carries them.
- `Planner` asks a `ProductGateway` for each SKU and builds an immutable `Plan`. Prices are compared by value (`9.9` equals `9.90`) and kept as strings. Missing products are only listed.
- `Sync` applies a plan with one gateway call per change and records failures per SKU.
- `InMemoryGateway` is for tests and previews and refuses writes beyond its maximum size. `WooGateway` calls the WooCommerce functions only after checking them with `is_callable`, so the library loads without WordPress.

## Decisions

- Row numbers: the header of a CSV is row 1; the first element of a JSON list is row 1.
- The WooCommerce functions are replaced by plain global function doubles in `tests/wc-stubs.php`; no mocking library is used, so there are no runtime or development dependencies beyond PHPUnit.
- Limits: 100000 rows, 10 MB, JSON depth 8, 64 KB per CSV line; violations raise `InputException`.
