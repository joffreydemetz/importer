# JDZ Importer

Spreadsheet import (xlsx / csv / ods) built on [PhpSpreadsheet](https://github.com/PHPOffice/PhpSpreadsheet).

Reads the active worksheet of an uploaded file into an array of field-keyed rows. The first row is the header, and each value is coerced to its column type (string / int / bool / url / date).

## Requirements

- PHP 8.5 or higher (tested on 8.5 and 8.6); on PHP 8.2 to 8.4, use the 1.1 line (`^1.1`)
- `phpoffice/phpspreadsheet` ^5.10 (every earlier release has published advisories)

## Usage

```php
use JDZ\Importer\Importer;

$rows = (new Importer())->parse('/tmp/upload.xlsx');
// [ ['name' => 'Doe', 'email' => 'doe@example.com'], … ]
```

Pass a path on the server (an upload's `tmp_name`), never a file name sent by the client; a
path holding a NUL byte throws a `\ValueError`.

Only xlsx, ods and csv are read: any other file is refused with PhpSpreadsheet's reader
exception (a text file, HTML included, is read as csv). Override `getReaders()` to add a
format, and call `load()` when a subclass needs to open the file itself:

```php
protected function getReaders(): array
{
    return [...parent::getReaders(), \PhpOffice\PhpSpreadsheet\IOFactory::READER_XLS];
}
```

Header labels become the field names by default (a blank label is the field `''`; two equal
labels share one field, the last column wins). Override `getColumns()` to map the sheet onto
your own fields and types:

```php
use JDZ\Importer\Column;
use JDZ\Importer\ColumnType;

class MembersImporter extends Importer
{
    protected function getColumns(): array
    {
        return [
            new Column('name'),
            new Column('active', ColumnType::Bool),
            new Column('website', ColumnType::Url),
            new Column('joined', ColumnType::Date, default: '01/01/2026'),
        ];
    }
}
```

An object `{field, type?, default?}` with the name of the type (`string`, `int`, `bool`, `url`,
`date`) does as well. Any other type is refused.

Every value is trimmed (spaces, tabs, line breaks, NUL, vertical tab and form feed), then
coerced: `int` casts like PHP (`'12abc'` → `12`), `bool` is `true` for `1` or `X`, else `false`,
`url` gets `https://` (added when there is no scheme; an `http://` scheme, in any case,
becomes `https://`), `date` normalizes `dd/mm/yyyy`, `dd-mm-yyyy` and `yyyy-mm-dd` to `Y-m-d`
(an Excel date cell is read from its serial; anything unparseable, or an impossible day such
as `31/02/2024`, becomes an empty string). A missing cell takes the column's `default`, which
goes through the same steps.

## Install

```
composer require jdz/importer
```

## Tests

```
composer test
```

## Changelog

See [CHANGELOG.md](CHANGELOG.md); [UPGRADE.md](UPGRADE.md) shows how to move from 1.x to 2.0.0.
