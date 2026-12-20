# Changelog

All notable changes to `jdz/importer`. Versions follow [semantic versioning](https://semver.org/).

## 1.1.0 — 2026-12-20

PHP 8.2 to 8.6 compatibility; still `php >=8.2`. Read [UPGRADE.md](UPGRADE.md) for what 2.0.0 changes.

- **Security**: only xlsx, ods and csv are read (every PhpSpreadsheet reader was tried on an uploaded file, Html, Xml, Xls, Slk and Gnumeric included). Any other file throws PhpSpreadsheet's reader exception; a text file, HTML included, is read as csv. The list is the new protected `getReaders()`, to widen in a subclass; the new protected `load()` opens a file with it.
- **Security**: requires `phpoffice/phpspreadsheet` `^5.10`. Every release up to 5.9.0 (all of 4.x) has published advisories, among them XXE and denial of service in the readers.
- **Fixed**: a blank header cell is the field `''` on every PHP version (PHP 8.5 deprecates `null` as an array key).
- **Fixed**: a form feed around a value is trimmed on every PHP version (PHP 8.6's `trim()` strips it, 8.2–8.5 did not).
- **Fixed**: a path holding a NUL byte throws a `\ValueError` on every PHP version (8.6 threw it from inside PhpSpreadsheet, 8.2–8.5 a reader exception).
- **Fixed**: `url` columns: the scheme is matched in any case (`HTTP://x` became `https://HTTP://x`), and only the scheme is rewritten (an `http://` in the query was rewritten too).
- **Fixed**: `date` columns: an impossible day is empty, as the README says of anything unparseable (`99/99/2024` gave `2024-99-99`).
- Docblocks: `parse()` and `getColumns()` return shapes, `cleanValue()`. README: requirements, the formats, the server-side path, the `int` type, blank and repeated labels, the trimmed characters.
- Development: tests fail on any PHP deprecation; run on PHP 8.2 to 8.6.

## 1.0.1 — 2026-10-10

- **Fixed**: an Excel date cell is read from its serial (its formatted value followed the cell's number format), and an ISO date with a time keeps the day only.
- Tests: PHPUnit attributes instead of doc-comment metadata.

## 1.0.0 — 2026-08-06

- First release: `Importer::parse()`, columns from the header or from `getColumns()`, types `string`, `int`, `bool`, `url`, `date`.
