<?php

declare(strict_types=1);

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\Importer;

/**
 * A column of the sheet: the field it fills, its type, and what an empty cell gives.
 */
final readonly class Column
{
    /**
     * @param mixed $default Read as the text of the cell, so it goes through the type too
     */
    public function __construct(
        public string $field,
        public ColumnType $type = ColumnType::String,
        public mixed $default = '',
    ) {}

    /**
     * A Column as it is, or an object `{field, type?, default?}` (its type a ColumnType or its
     * name).
     *
     * @throws \ValueError when the type is not one of ColumnType's, or the field is missing
     */
    public static function from(object $column): self
    {
        if ($column instanceof self) {
            return $column;
        }

        $field = $column->field ?? null;

        if (!is_string($field) && !is_int($field)) {
            throw new \ValueError('A column needs a field name');
        }

        $type = $column->type ?? ColumnType::String;

        if (!$type instanceof ColumnType) {
            $type = ColumnType::tryFrom(is_string($type) ? $type : '')
                ?? throw new \ValueError('Unknown type ' . json_encode($type) . ' for the column "' . $field . '", expected one of ' . implode(', ', array_column(ColumnType::cases(), 'value')));
        }

        return new self((string) $field, $type, $column->default ?? '');
    }
}
