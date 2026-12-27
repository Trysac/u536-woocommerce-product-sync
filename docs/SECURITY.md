# Security notes

## Threat model

`trysac/u536-woocommerce-product-sync` is a pure library without I/O of its own beyond reading the file or text it is given. The main risks are:

- **Supply chain**: a compromised Composer package or CI action. Mitigation: standard library only at runtime, `composer.lock` committed, Composer plugins disabled (`allow-plugins: false`), `composer audit` run as a gate, Dependabot weekly updates, actions pinned by commit SHA, minimal workflow permissions.
- **Leaked secrets**: tokens committed by mistake. Mitigation: `gitleaks` runs in the local gates and in CI; `.env` and `auth.json` files are not committed.
- **Insecure code**: code evaluation, command injection, object injection through `unserialize()`. Mitigation: `declare(strict_types=1)` in every file, static analysis at PHPStan level max; the library never calls `unserialize()` and never builds a shell command.
- **Untrusted input**: callers may pass hostile strings. Mitigation: each field is validated (SKU and name length, decimal price pattern, integer stock), inputs are size- and row-limited, JSON depth is limited to 8, and failures raise `InputException` or become `RowError` entries.

## Limits of the defences

- The library does not authenticate the caller or the WooCommerce store; permissions are whatever the injected gateway and WordPress session provide.
- `WooGateway` was not run inside a WordPress site and WooCommerce was not loaded in tests; its behaviour against a real store is not verified.
- Size limits are checked on the input string or file size; CSV lines longer than 64 KB are cut by the reader and the record is handled as a row error or read error.

To report a vulnerability, see the repository security policy.
