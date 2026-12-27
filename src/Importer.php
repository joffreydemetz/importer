<?php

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
     * Parse a spreadsheet file: xlsx, ods or csv (see getReaders()), the format sniffed by
     * PhpSpreadsheet.
     *
     * The first row is the header; columns come from getColumns() when the
     * subclass declares them, otherwise from the header labels themselves (a blank
     * label is the field `''`; two equal labels share one field, the last column wins).
     *
     * @param string $tmpfile  A path on the server (an upload's tmp_name), never a name sent
     *                         by the client
     * @return list<array<string, mixed>>  one row per sheet row after the header
     * @throws \ValueError  when the path holds a NUL byte
     * @throws \PhpOffice\PhpSpreadsheet\Reader\Exception  when the file cannot be read as
     *                                                     one of the formats
     */
    public function parse(string $tmpfile): array
    {
        $spreadsheet = $this->load($tmpfile);
        $sheet = $spreadsheet->getActiveSheet();
        $data = $sheet->toArray(null, true, true, true);

        $rows = [];

        if (empty($data)) {
            return $rows;
        }

        // rows stay keyed by their sheet row number (array_shift() would renumber them)
        $_columns = reset($data);
        unset($data[key($data)]);

        if (!($columns = $this->getColumns())) {
            $columns = [];
            foreach ($_columns as $column) {
                // a blank header cell is null: the field '' on every PHP version (null as an
                // array key is deprecated on 8.5)
                $columns[] = (object) ['field' => (string) $column];
            }
        }

        foreach ($columns as $column) {
            if (!isset($column->default)) {
                $column->default = '';
            }
            if (!isset($column->type)) {
                $column->type = 'string';
            }
        }

        foreach ($data as $rowNumber => $dataRow) {
            $row = [];

            for ($c = 0, $cn = count($columns); $c < $cn; $c++) {
                $letter = Coordinate::stringFromColumnIndex($c + 1);

                $value = $dataRow[$letter] ?? $columns[$c]->default;
                // the form feed trimmed on every PHP version (8.6's trim() strips it, 8.2-8.5 did not)
                $value = trim((string) $value, " \n\r\t\v\0\f");

                // a date cell is read from its serial: its formatted value follows the cell's
                // number format (Excel's built-in date format renders 03-05-24, month first)
                if ('date' === $columns[$c]->type && isset($dataRow[$letter])) {
                    $cell = $sheet->getCell($letter . $rowNumber);
                    if (is_numeric($cell->getValue()) && Date::isDateTime($cell)) {
                        $value = Date::excelToDateTimeObject((float) $cell->getValue())->format('Y-m-d');
                    }
                }

                switch ($columns[$c]->type) {
                    case 'int':
                        $value = (int) $value;
                        break;

                    case 'bool':
                        $value = 1 === intval($value) || 'X' === strtoupper($value);
                        break;

                    case 'url':
                    case 'string':
                    case 'date':
                    default:
                        $value = (string) $value;
                        break;
                }

                $row[$columns[$c]->field] = $this->cleanValue($value, $columns[$c]);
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
        // refused on every PHP version (8.6 threw a ValueError from inside PhpSpreadsheet,
        // 8.2-8.5 a reader exception)
        if (\str_contains($path, "\0")) {
            throw new \ValueError('The spreadsheet path holds a NUL byte');
        }

        return IOFactory::load($path, 0, $this->getReaders());
    }

    /**
     * The formats read: xlsx, ods, csv (every PhpSpreadsheet reader was tried, Html and
     * Xml included). Override to widen the list, e.g. with IOFactory::READER_XLS.
     *
     * @return list<string>  IOFactory::READER_* names
     */
    protected function getReaders(): array
    {
        return [IOFactory::READER_XLSX, IOFactory::READER_ODS, IOFactory::READER_CSV];
    }

    /**
     * Declared columns, in sheet order — \stdClass{field, type?, default?}.
     *
     * type: `string` (default), `int`, `bool` (1 for 1 or X, else 0), `url`, `date`.
     *
     * @return list<\stdClass>
     */
    protected function getColumns(): array
    {
        return [];
    }

    /**
     * The last step of a value, by column type: `url` gets `https://` (added when there is
     * no scheme, replacing `http://`), `bool` is 1 or 0, `date` is `Y-m-d` from dd/mm/yyyy,
     * dd-mm-yyyy or yyyy-mm-dd (anything else, or an impossible day, is `''`).
     */
    protected function cleanValue(mixed $value, \stdClass $column): mixed
    {
        if ('url' === $column->type) {
            // the scheme in any case (HTTP://x became https://HTTP://x)
            if ('' !== $value && !preg_match("/^https?:\/\//i", $value)) {
                $value = 'https://' . $value;
            }

            // the scheme only (every http:// in the URL was rewritten, query included)
            return preg_replace('#^http://#i', 'https://', $value);
        }

        if ('bool' === $column->type) {
            return 1 === intval($value) ? 1 : 0;
        }

        if ('date' === $column->type) {
            if ('' !== $value) {
                if (preg_match("/^(\d{2})\/(\d{2})\/(\d{4}).*$/", $value, $m)) {
                    $value = $m[3] . '-' . $m[2] . '-' . $m[1];
                } elseif (preg_match("/^(\d{2})-(\d{2})-(\d{4}).*$/", $value, $m)) {
                    $value = $m[3] . '-' . $m[2] . '-' . $m[1];
                } elseif (preg_match("/^(\d{4})-(\d{2})-(\d{2}).*$/", $value, $m)) {
                    $value = $m[1] . '-' . $m[2] . '-' . $m[3];
                } else {
                    $value = '';
                }

                // a real day (99/99/2024 gave 2024-99-99)
                if ('' !== $value) {
                    [$year, $month, $day] = explode('-', $value);
                    if (!checkdate((int) $month, (int) $day, (int) $year)) {
                        $value = '';
                    }
                }
            }
        }

        return $value;
    }
}
