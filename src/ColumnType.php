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
 * How the text of a cell becomes a value.
 */
enum ColumnType: string
{
    /** The text. */
    case String = 'string';

    /** An int, cast as PHP does (`12abc` is 12, a text 0). */
    case Int = 'int';

    /** true for 1 or X, else false. */
    case Bool = 'bool';

    /** The text with `https://`, added when it has no scheme, in place of `http://`. */
    case Url = 'url';

    /** `Y-m-d` from dd/mm/yyyy, dd-mm-yyyy, yyyy-mm-dd or an Excel date; else empty. */
    case Date = 'date';
}
