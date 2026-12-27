<?php

declare(strict_types=1);

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\Importer;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Spreadsheet importer — reads the active worksheet into an array of
 * field-keyed rows, coercing each value to its declared column type.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Importer
{
    /**
     * Trimmed around a value: trim()'s default list plus the form feed, which PHP 8.6 strips
     * by default and 8.5 does not — the same text on every version.
     */
    private const string WHITESPACE = " \n\r\t\v\0\f";

    /**
     * Parse a spreadsheet file: xlsx, ods or csv (see getReaders()), the format sniffed by
     * PhpSpreadsheet.
     *
     * The first row is the header; columns come from getColumns() when the
     * subclass declares them, otherwise from the header labels themselves (a blank
     * label is the field `''`; two equal labels share one field, the last column wins).
     *
     * @param string $path  A path on the server (an upload's tmp_name), never a name sent by the
     *                      client
     * @return list<array<string, mixed>>  one row per sheet row after the header
     * @throws \ValueError  when the path holds a NUL byte, or a column has an unknown type
     * @throws \PhpOffice\PhpSpreadsheet\Reader\Exception  when the file cannot be read as
     *                                                     one of the formats
     */
    public function parse(string $path): array
    {
        $sheet = $this->load($path)->getActiveSheet();

        // keyed by sheet row number, then by column letter
        $data = $sheet->toArray(null, true, true, true);

        $firstRow = array_key_first($data);

        if (null === $firstRow) {
            return [];
        }

        $header = $data[$firstRow];
        unset($data[$firstRow]);

        // without declared columns, one per header cell (a blank one is null)
        $columns = array_map(Column::from(...), array_values($this->getColumns()))
            ?: array_map(fn(mixed $label): Column => new Column(self::text($label)), array_values($header));

        $rows = [];

        foreach ($data as $rowNumber => $dataRow) {
            $row = [];

            foreach ($columns as $index => $column) {
                $letter = Coordinate::stringFromColumnIndex($index + 1);

                $value = trim(self::text($dataRow[$letter] ?? $column->default), self::WHITESPACE);

                // a date cell is read from its serial: its formatted value follows the cell's
                // number format (Excel's built-in date format renders 03-05-24, month first)
                if (ColumnType::Date === $column->type && isset($dataRow[$letter])) {
                    $cell = $sheet->getCell($letter . $rowNumber);
                    $serial = $cell->getValue();
                    if (is_numeric($serial) && Date::isDateTime($cell)) {
                        $value = Date::excelToDateTimeObject((float) $serial)->format('Y-m-d');
                    }
                }

                $row[$column->field] = $this->cleanValue($value, $column);
            }

            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Loads the spreadsheet with the readers of getReaders() only. A subclass that reads
     * the file itself (its header first, say) should call this rather than IOFactory.
     *
     * @throws \ValueError  when the path holds a NUL byte
     * @throws \PhpOffice\PhpSpreadsheet\Reader\Exception
     */
    protected function load(string $path): Spreadsheet
    {
        // refused on every PHP version (8.6 throws it from inside PhpSpreadsheet, 8.5 a
        // reader exception)
        if (\str_contains($path, "\0")) {
            throw new \ValueError('The spreadsheet path holds a NUL byte');
        }

        return IOFactory::load($path, 0, $this->getReaders());
    }

    /**
     * The formats read: xlsx, ods, csv. Override to widen the list, e.g. with IOFactory::READER_XLS.
     *
     * @return list<string>  IOFactory::READER_* names
     */
    protected function getReaders(): array
    {
        return [IOFactory::READER_XLSX, IOFactory::READER_ODS, IOFactory::READER_CSV];
    }

    /**
     * Declared columns, in sheet order: Column objects, or objects `{field, type?, default?}`.
     * None: the header labels are the fields.
     *
     * @return array<object>
     */
    protected function getColumns(): array
    {
        return [];
    }

    /**
     * The value of a cell from its trimmed text, by column type (see ColumnType).
     */
    protected function cleanValue(string $value, Column $column): mixed
    {
        return match ($column->type) {
            ColumnType::String => $value,
            ColumnType::Int => (int) $value,
            ColumnType::Bool => 1 === (int) $value || 'X' === strtoupper($value),
            ColumnType::Url => self::url($value),
            ColumnType::Date => self::date($value),
        };
    }

    private static function url(string $value): string
    {
        if ('' === $value) {
            return '';
        }

        // the scheme in any case, and the scheme only (not an http:// in the query)
        return preg_match('#^https://#i', $value)
            ? $value
            : 'https://' . preg_replace('#^http://#i', '', $value);
    }

    private static function date(string $value): string
    {
        if (preg_match('#^(\d{2})([/-])(\d{2})\2(\d{4}).*$#', $value, $m)) {
            [, $day, , $month, $year] = $m;
        } elseif (preg_match('/^(\d{4})-(\d{2})-(\d{2}).*$/', $value, $m)) {
            [, $year, $month, $day] = $m;
        } else {
            return '';
        }

        return checkdate((int) $month, (int) $day, (int) $year) ? $year . '-' . $month . '-' . $day : '';
    }

    /** A cell or a default as text, '' for null and for what has no text. */
    private static function text(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
