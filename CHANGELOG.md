# Changelog

### 0.3.1 (2026-12-25)

- fix: `MathUtils::i18n_number_format()` also formats the value of an own class that implements `InterfaceValueObject` without extending `AbstractValueObject`, as documented (reported by PHPStan 2.4.1)
- fix: `i18n_number_format()` formats whole numbers outside of the integer range correctly, e.g. `ValueObjectNumeric::create('100000000000000000000')` was "9,223,372,036,854,776,000.00"
- fix: `i18n_number_format()` with the automatic precision (`-1`) returns exactly the needed decimal places, e.g. "1234.56" was "1,234.56000000000000" and "-1.5" was "-1.50"
- fix: `i18n_number_format()` keeps the digits of small numbers with the automatic precision and with `$showMore`, e.g. "0.00000123" was "0.00000" and "0.000001"
- fix: `ValueObjectNumeric::create()`, its calculations and `i18n_number_format()` keep all digits of a float with 15 digits, e.g. `1234567890123.45` was "1234567890123.4", because PHP writes a float with only 14 digits by default. A rounding error is still not shown, e.g. a sum of 100 x `0.1` is "10"

### 0.3.0 (2026-12-17)

- allow "voku/portable-utf8" `^7.0` next to `^6.x` (7.0 requires "voku/portable-ascii" `^3.0`); the tests pass with both
- allow "voku/stringy" `^8.0` next to `~7.0.0` (Stringy 8.0 uses "voku/portable-utf8" 7.0, "voku/portable-ascii" 3.0 and "voku/urlify" 6.0)
- fix: `ValueObjectNumeric::filterNumeric()` throws `InvalidValueObjectException` for a float that is not finite (`INF`, `-INF`, `NAN`, e.g. `1e400`) instead of returning the non-numeric string "INF" / "-INF" / "NAN" (its `@return numeric-string` was not true for them, which PHPStan 2.3.7 reports); `create()` already threw the same exception for them, and operations such as `add(INF)` now throw it too instead of a `ValueError` from bcmath
- fix: `ValueObjectVatPercentage` rejects `NAN` (it passed both range checks, because every comparison with `NAN` is false, and only failed later in `valueAsNumericValueObject()`), `INF` and `-INF`

### 0.2.0 (2026-04-24)

**Breaking changes:**
- moved source namespace from `voku\value_objects` to the root namespace (e.g. `use voku\ValueObjects`)
- added `InterfaceValueObject` interface that all value objects now implement
- renamed `ValueObjectCurrency` to `ValueObjectCurrencyCode`
- renamed `ValueObjectVat` to `ValueObjectVatPercentage`
- removed `ValueObjectAntiXss`; use `ValueObjectStringNonXss` instead

**New classes:**
- added `ValueObjectIntPositive` — integer value object that only accepts values > 0
- added `ValueObjectStringClass` — string value object restricted to valid class-name strings
- added `ValueObjectStringNonXss` — string value object with automatic XSS sanitisation (replaces `ValueObjectAntiXss`)

**Bug fixes:**
- restored `$value <= 0` guard in `ValueObjectIntPositive::validate()` (was accidentally dropped during PHPStan fixes)
- suppressed false-positive MathUtils warning in `ValueObjectNumeric::i18n_number_parse()`
- fixed all 20 PHPStan 2.x errors across `AbstractValueObject`, `ValueObjectBool`, `ValueObjectInt`, `ValueObjectIntPositive`, `ValueObjectNumeric`, `ValueObjectString`, and `MathUtils`

**Testing:**
- increased code coverage from ~79% to ~92% (+12%) by adding tests for `ValueObjectString`, `ValueObjectInt`, `ValueObjectNumeric`, `MathUtils` (comparisons, arithmetic operations, i18n helpers, anti-XSS, numberOfDecimals) and `AbstractValueObject` (equals, same, valueForDatabase)

**PHP version support:**
- added PHP 8.3, 8.4, and 8.5 to the supported version matrix in CI and `composer.json`

**Dependency updates:**
- updated `voku/portable-utf8` to `~6.1.0`
- updated `voku/stringy` to `~7.0.0` (resolves transitive conflict with `voku/anti-xss`)
- updated `voku/email-check` to its latest compatible version
- upgraded `phpstan/phpstan` to `2.1.*` (level 8) with full compatibility fixes
- updated `php-cs-fixer/shim` to `v3.95.*`

**CI / infrastructure:**
- updated GitHub Actions: `actions/checkout` → v4/v6, `actions/cache` → v5, `actions/upload-artifact` → v7, `codecov/codecov-action` → v6, `shivammathur/setup-php` → v2.37.0
- added `.deepsource.toml` for DeepSource static analysis
- migrated Renovate config to the new schema

### 0.1.0 (2023-08-09)

- init release
