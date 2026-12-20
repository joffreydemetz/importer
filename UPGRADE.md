# Upgrade Guide

## From 1.x to 2.0.0

2.0.0 requires **PHP 8.5**. Until you move, stay on `^1.1`: 1.1.0 runs on PHP 8.2 to 8.6 without a
deprecation and keeps receiving fixes on the `1.1` branch.

### Requirements

- `"php": ">=8.5"`; the test suite moves to PHPUnit 13.

### Strict types

`src/Importer.php` declares `strict_types=1`. Your own calls are not affected: strict mode follows
the file that makes the call. An override of `cleanValue()` declared in a strict file must not pass
a non-string to a string function.

### Planned changes

- **Typed columns**: `getColumns()` returns readonly `Column` objects (`field`, `type`, `default`)
  instead of `\stdClass`, and `parse()` no longer fills the missing `type` / `default` on the
  objects you return. `cleanValue()` receives a `Column`.
- **`bool` columns** yield real booleans (`true` / `false`) instead of `1` / `0`.
- **Parameter name**: `parse(string $path)` (was `$tmpfile`): only named-argument calls change.
