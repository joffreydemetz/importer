# Upgrade Guide

## From 1.x to 2.0.0

2.0.0 requires **PHP 8.5** and runs on 8.6. On PHP 8.2 to 8.4, stay on the 1.1 line (`^1.1`): it still gets
fixes. If you declare no `bool` column, `parse()` gives the same rows.

### `bool` columns

They give `true` or `false` instead of `1` or `0`. Code that compares with `=== 1` must change; a `(int)`
cast gives the old value.

### Column types

- `string`, `int`, `bool`, `url` and `date` exist. Any other name is a `\ValueError` when the file is parsed;
  1.x read it as text.
- `getColumns()` may return `Column` objects. The objects `{field, type?, default?}` still work.

```php
// 1.x, still fine
(object) ['field' => 'joined', 'type' => 'date'];
// 2.0.0
new Column('joined', ColumnType::Date);
```

### If you override `cleanValue()`

Its signature is `cleanValue(string $value, Column $column): mixed`. It receives the trimmed text of the cell
for every type (an int or a bool for those types in 1.x) and returns the value of the column. Compare
`$column->type` with a `ColumnType`.

### Also in 2.0.0

- `parse(string $path)`: the parameter was `$tmpfile`. Only a call that names it changes.
- `declare(strict_types=1)`. It applies to the package's own code: how your code calls it does not
  change.
- PHPUnit 13 for the package's own tests.
