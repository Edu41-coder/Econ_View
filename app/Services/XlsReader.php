<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Lee la estructura de un Excel antiguo (.xls, Excel 97 o posterior): hojas, filas, columnas y títulos.
 * No ejecuta fórmulas ni macros.
 */
final class XlsReader
{
    public const SIGNATURE = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";

    private const BOF = 0x809;
    private const END = 0x0A;
    private const CONTINUE = 0x3C;
    private const LAST_SECTOR = 0xFFFFFFFA;

    private string $file;
    private string $book;
    private int $sectorSize;
    /** @var list<int> */
    private array $fat = [];

    private function __construct(string $path)
    {
        $file = file_get_contents($path);
        if ($file === false) {
            throw FileInspector::error('unreadable');
        }
        $this->file = $file;
        if (!str_starts_with($file, self::SIGNATURE)) {
            throw FileInspector::error('content');
        }
        $this->openContainer();
        $this->file = '';
    }

    /** @return list<array{name: string, rows: int, columns: int, headers: list<string>}> */
    public static function sheets(string $path, int $maxSheets): array
    {
        return (new self($path))->readSheets($maxSheets);
    }

    // --- Contenedor del archivo

    private function openContainer(): void
    {
        $shift = self::u16($this->file, 30);
        if ($shift !== 9 && $shift !== 12) {
            throw FileInspector::error('content');
        }
        $this->sectorSize = 1 << $shift;

        foreach ($this->fatSectors() as $sector) {
            array_push($this->fat, ...array_values(unpack('V*', $this->sector($sector))));
        }
        $directory = $this->chain(self::u32($this->file, 48));
        $root = null;
        $book = null;
        for ($at = 0; $at + 128 <= strlen($directory); $at += 128) {
            $length = self::u16($directory, $at + 64);
            $type = ord($directory[$at + 66]);
            if ($length < 2 || $length > 64 || $type === 0) {
                continue;
            }
            $name = strtolower(mb_convert_encoding(substr($directory, $at, $length - 2), 'UTF-8', 'UTF-16LE'));
            $entry = [self::u32($directory, $at + 116), self::u32($directory, $at + 120)];
            if (str_starts_with($name, '_vba_project')) {
                throw FileInspector::error('macros');
            }
            if ($type === 5) {
                $root = $entry;
            } elseif ($type === 2 && $name === 'workbook') {
                $book = $entry;
            } elseif ($type === 2 && $name === 'book') {
                throw FileInspector::error('xls_old');
            } elseif ($type === 2 && $name === 'encryptedpackage') {
                throw FileInspector::error('password');
            }
        }
        if ($root === null || $book === null) {
            throw FileInspector::error('content');
        }
        [$start, $size] = $book;
        $this->book = $size < self::u32($this->file, 56)
            ? $this->smallStream($start, $size, $root[0])
            : substr($this->chain($start), 0, $size);
        if (strlen($this->book) < $size) {
            throw FileInspector::error('content');
        }
    }

    /** @return list<int> */
    private function fatSectors(): array
    {
        $count = self::u32($this->file, 44);
        if ($count > intdiv(strlen($this->file), $this->sectorSize)) {
            throw FileInspector::error('content');
        }
        $sectors = array_values(unpack('V109', substr($this->file, 76, 436)) ?: []);
        $next = self::u32($this->file, 68);
        while (count($sectors) < $count && $next < self::LAST_SECTOR) {
            $values = array_values(unpack('V*', $this->sector($next)));
            $next = array_pop($values);
            array_push($sectors, ...$values);
        }
        if (count($sectors) < $count) {
            throw FileInspector::error('content');
        }

        return array_slice($sectors, 0, $count);
    }

    private function sector(int $number): string
    {
        $data = substr($this->file, ($number + 1) * $this->sectorSize, $this->sectorSize);
        if (strlen($data) === 0) {
            throw FileInspector::error('content');
        }

        return str_pad($data, $this->sectorSize, "\0");
    }

    private function chain(int $sector): string
    {
        $parts = [];
        $seen = [];
        while ($sector < self::LAST_SECTOR) {
            if (isset($seen[$sector]) || !isset($this->fat[$sector])) {
                throw FileInspector::error('content');
            }
            $seen[$sector] = true;
            $parts[] = $this->sector($sector);
            $sector = $this->fat[$sector];
        }

        return implode('', $parts);
    }

    private function smallStream(int $sector, int $size, int $rootStart): string
    {
        $container = $this->chain($rootStart);
        $table = $this->chain(self::u32($this->file, 60));
        $data = '';
        $seen = [];
        while (strlen($data) < $size && $sector < self::LAST_SECTOR) {
            if (isset($seen[$sector])) {
                throw FileInspector::error('content');
            }
            $seen[$sector] = true;
            $data .= substr($container, $sector * 64, 64);
            $sector = self::u32($table, $sector * 4);
        }

        return substr($data, 0, $size);
    }

    // --- Libro de Excel

    private function readSheets(int $maxSheets): array
    {
        $found = [];
        $strings = [];
        foreach ($this->records(0) as [$type, $at, $length]) {
            if ($type === self::BOF && self::u16($this->book, $at) !== 0x600) {
                throw FileInspector::error('xls_old');
            }
            if ($type === 0x2F) {
                throw FileInspector::error('password');
            }
            if ($type === 0xFC || ($type === self::CONTINUE && $strings !== [] && end($strings)[2])) {
                $strings[] = [$at, $length, true];
            } elseif ($strings !== []) {
                $strings[array_key_last($strings)][2] = false;
            }
            if ($type === 0x85 && ord($this->book[$at + 5]) === 0) {
                $wide = (ord($this->book[$at + 7]) & 1) === 1;
                $size = ord($this->book[$at + 6]) * ($wide ? 2 : 1);
                $found[] = [self::decode(substr($this->book, $at + 8, $size), $wide), self::u32($this->book, $at)];
            }
        }
        if ($found === []) {
            throw FileInspector::error('content');
        }
        if (count($found) > $maxSheets) {
            throw FileInspector::error('sheets', ['max' => $maxSheets]);
        }

        $total = 0;
        $sheets = [];
        foreach ($found as [$name, $offset]) {
            [$rows, $columns, $first] = $this->readSheet($offset, $total);
            $sheets[] = ['name' => $name, 'rows' => $rows, 'columns' => $columns, 'first' => $first];
        }

        $wanted = [];
        foreach ($sheets as $sheet) {
            foreach ($sheet['first'] as $value) {
                if (is_int($value)) {
                    $wanted[$value] = '';
                }
            }
        }
        $texts = $wanted === [] ? [] : $this->sharedStrings($strings, $wanted);

        return array_map(static function (array $sheet) use ($texts): array {
            $headers = [];
            foreach (range(1, max([1, ...array_keys($sheet['first'])])) as $column) {
                $value = $sheet['first'][$column] ?? '';
                $headers[] = is_int($value) ? ($texts[$value] ?? '') : $value;
            }

            return ['name' => $sheet['name'], 'rows' => $sheet['rows'], 'columns' => $sheet['columns'], 'headers' => $headers];
        }, $sheets);
    }

    /** Filas con contenido, columnas y celdas de la primera fila (un entero es un texto compartido). */
    private function readSheet(int $offset, int &$total): array
    {
        $rows = [];
        $columns = 0;
        $first = [];
        $firstRow = null;
        $pending = null;
        foreach ($this->records($offset) as [$type, $at, $length, $depth]) {
            if ($depth !== 1) {
                continue;
            }
            if ($type === 0x207 && $pending !== null) {
                [$row, $column] = $pending;
                $pending = null;
                $value = $this->label($at);
                $cells = $value === '' ? [] : [$column => $value];
            } elseif (in_array($type, [0x203, 0x27E, 0xFD, 0x204, 0xD6, 0x06, 0x205], true)) {
                $row = self::u16($this->book, $at);
                $column = self::u16($this->book, $at + 2) + 1;
                $value = match ($type) {
                    0xFD => self::u32($this->book, $at + 6),
                    0x204, 0xD6 => $this->label($at + 6),
                    0x203 => self::number(substr($this->book, $at + 6, 8)),
                    0x27E => self::compact(self::u32($this->book, $at + 6)),
                    0x205 => (string) ord($this->book[$at + 6]),
                    0x06 => $this->formula($at + 6),
                };
                $pending = $value === null ? [$row, $column] : null;
                $cells = $value === null || $value === '' ? [] : [$column => $value];
            } elseif ($type === 0xBD) {
                $row = self::u16($this->book, $at);
                $column = self::u16($this->book, $at + 2) + 1;
                $cells = [];
                for ($i = 0; $i < intdiv($length - 6, 6); $i++) {
                    $cells[$column + $i] = self::compact(self::u32($this->book, $at + 6 + $i * 6));
                }
            } else {
                continue;
            }
            if ($cells === []) {
                continue;
            }
            if (!isset($rows[$row])) {
                $rows[$row] = true;
                FileInspector::assertRows(++$total);
            }
            $columns = max($columns, max(array_keys($cells)));
            FileInspector::assertColumns($columns);
            if ($firstRow === null || $row < $firstRow) {
                $firstRow = $row;
                $first = [];
            }
            if ($row === $firstRow) {
                $first = $cells + $first;
            }
        }

        return [count($rows), $columns, $first];
    }

    /** @return \Generator<array{int, int, int, int}> Tipo, posición, longitud y nivel de cada registro. */
    private function records(int $at): \Generator
    {
        if (self::u16($this->book, $at) !== self::BOF) {
            throw FileInspector::error('content');
        }
        $depth = 0;
        do {
            $type = self::u16($this->book, $at);
            $length = self::u16($this->book, $at + 2);
            if ($at + 4 + $length > strlen($this->book)) {
                throw FileInspector::error('content');
            }
            $depth += $type === self::BOF ? 1 : 0;
            yield [$type, $at + 4, $length, $depth];
            $depth -= $type === self::END ? 1 : 0;
            $at += 4 + $length;
        } while ($depth > 0);
    }

    /**
     * Textos compartidos; un texto puede continuar en el bloque siguiente.
     *
     * @param list<array{int, int, bool}> $blocks
     * @param array<int, string> $wanted
     * @return array<int, string>
     */
    private function sharedStrings(array $blocks, array $wanted): array
    {
        if ($blocks === []) {
            throw FileInspector::error('content');
        }
        $count = self::u32($this->book, $blocks[0][0] + 4);
        $block = 0;
        $at = $blocks[0][0] + 8;
        $left = $blocks[0][1] - 8;
        $advance = static function () use (&$block, &$at, &$left, $blocks): void {
            if (!isset($blocks[++$block])) {
                throw FileInspector::error('content');
            }
            [$at, $left] = $blocks[$block];
        };
        $take = function (int $bytes) use (&$at, &$left, $advance): int {
            if ($left === 0) {
                $advance();
            }
            $value = $bytes === 2 ? self::u16($this->book, $at) : ($bytes === 1
                ? ord($this->book[$at]) : self::u32($this->book, $at));
            $at += $bytes;
            $left -= $bytes;
            if ($left < 0) {
                throw FileInspector::error('content');
            }

            return $value;
        };

        $last = max(array_keys($wanted));
        for ($index = 0; $index <= $last && $index < $count; $index++) {
            $characters = $take(2);
            $flags = $take(1);
            $runs = ($flags & 8) ? $take(2) : 0;
            $extra = ($flags & 4) ? $take(4) : 0;
            $wide = ($flags & 1) === 1;
            while ($characters > 0) {
                if ($left === 0) {
                    $wide = ($take(1) & 1) === 1;
                }
                $size = $wide ? 2 : 1;
                $now = min($characters, intdiv($left, $size));
                if ($now === 0) {
                    throw FileInspector::error('content');
                }
                if (isset($wanted[$index])) {
                    $wanted[$index] .= self::decode(substr($this->book, $at, $now * $size), $wide);
                }
                $at += $now * $size;
                $left -= $now * $size;
                $characters -= $now;
            }
            $skip = $runs * 4 + $extra;
            while ($skip > 0) {
                if ($left === 0) {
                    $advance();
                }
                $now = min($skip, $left);
                if ($now <= 0) {
                    throw FileInspector::error('content');
                }
                $at += $now;
                $left -= $now;
                $skip -= $now;
            }
        }

        return $wanted;
    }

    private function label(int $at): string
    {
        $wide = (self::u16($this->book, $at + 1) >> 8 & 1) === 1;
        return self::decode(substr($this->book, $at + 3, self::u16($this->book, $at) * ($wide ? 2 : 1)), $wide);
    }

    /** Resultado guardado de una fórmula; null si es un texto que viene en el registro siguiente. */
    private function formula(int $at): ?string
    {
        $result = substr($this->book, $at, 8);
        if (strlen($result) < 8) {
            throw FileInspector::error('content');
        }
        if (substr($result, 6) !== "\xFF\xFF") {
            return self::number($result);
        }

        return match (ord($result[0])) {
            0 => null,
            3 => '',
            default => (string) ord($result[2]),
        };
    }

    private static function compact(int $value): string
    {
        $number = $value >> 2;
        if ($value & 2) {
            $result = $number >= 0x20000000 ? $number - 0x40000000 : $number;
        } else {
            $result = unpack('e', "\0\0\0\0" . pack('V', $value & 0xFFFFFFFC))[1];
        }

        return (string) ($value & 1 ? $result / 100 : $result);
    }

    private static function number(string $bytes): string
    {
        return strlen($bytes) === 8 ? (string) unpack('e', $bytes)[1] : throw FileInspector::error('content');
    }

    private static function decode(string $bytes, bool $wide): string
    {
        return mb_convert_encoding($bytes, 'UTF-8', $wide ? 'UTF-16LE' : 'ISO-8859-1');
    }

    private static function u16(string $data, int $at): int
    {
        return $at >= 0 && $at + 2 <= strlen($data)
            ? ord($data[$at]) | ord($data[$at + 1]) << 8 : throw FileInspector::error('content');
    }

    private static function u32(string $data, int $at): int
    {
        return self::u16($data, $at) | self::u16($data, $at + 2) << 16;
    }
}
