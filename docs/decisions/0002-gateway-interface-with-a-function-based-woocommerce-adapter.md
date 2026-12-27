# Gateway interface with a function-based WooCommerce adapter

Status: accepted (generated, pending human review)

## Context

The sync logic must be testable without WordPress, must never delete products and must stay repeatable. WooCommerce can only be reached through a few global functions, which cannot list the catalogue.

## Decision

A small ProductGateway interface (find, skus, create, update) separates planning from storage. WooGateway calls only wc_get_product_id_by_sku, wc_get_product and product methods through is_callable, and takes known SKUs and a product factory in its constructor. Tests use plain global function doubles instead of a mocking library. Prices stay strings and are compared by canonical decimal form.

## Consequences

The core runs and is tested without WordPress. Missing products can only be reported when the caller supplies known SKUs to WooGateway. The adapter was verified only against doubles, not inside a real WordPress site. InMemoryGateway rejects writes when full instead of evicting data.
