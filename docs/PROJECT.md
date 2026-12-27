# Project record

## Objective

Plan and apply product changes for a WooCommerce store from CSV or JSON, with validation per row, a preview of the changes, and safe repeated runs. Importing a price list directly into a shop breaks products when a column moves or a price contains a comma; this library validates each row first and applies only what changed.

## Scope

- In scope: the public API documented in [README.md](../README.md): `ProductReader`, `ProductRow`, `Planner`, `Plan`, `Sync`, `ProductGateway`, `WooGateway`, `InMemoryGateway`.
- Out of scope: product images, variations, categories, a screen in the WordPress admin area, and network calls.

## Timeline

| Date | Event                                                 |
| ---- | ----------------------------------------------------- |
| 2026 | Repository created from the factory utility template. |

## Effort metrics

Measured values only; a value that has not been measured stays "pending measurement".

| Metric                  | Value               |
| ----------------------- | ------------------- |
| Tokens (input / output) | 340027 / 59327      |
| Hours (human)           | pending measurement |
| Cost (USD)              | 0.4634              |
