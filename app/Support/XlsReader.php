<?php

namespace App\Support;

use RuntimeException;

/**
 * Pembaca berkas Excel biner (.xls / BIFF8) minimal tanpa dependency tambahan.
 *
 * Mendukung Compound File Binary (OLE2), Shared String Table, serta sel
 * LABELSST, LABEL, NUMBER, RK, dan MULRK yang digunakan oleh sebagian besar
 * berkas .xls hasil Excel.
 */
class XlsReader
{
    private const OLE_SIGNATURE = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";

    private const RECORD_SST = 0x00FC;

    private const RECORD_LABELSST = 0x00FD;

    private const RECORD_LABEL = 0x0204;

    private const RECORD_NUMBER = 0x0203;

    private const RECORD_RK = 0x027E;

    private const RECORD_MULRK = 0x00BD;

    private const RECORD_EOF = 0x000A;

    /**
     * @return array<int, array<int, string>>
     */
    public static function read(string $path): array
    {
        $contents = @file_get_contents($path);

        if ($contents === false || strlen($contents) < 512) {
            throw new RuntimeException('Berkas .xls tidak dapat dibaca.');
        }

        if (substr($contents, 0, 8) !== self::OLE_SIGNATURE) {
            // Berkas .xls yang sebenarnya adalah XLSX/CSV/HTML.
            return [];
        }

        $sectorSize = 1 << self::u16($contents, 30);
        $miniSectorSize = 1 << self::u16($contents, 32);
        $fatSectorCount = self::u32($contents, 44);
        $directoryStart = self::u32($contents, 48);
        $miniCutoff = self::u32($contents, 56);
        $miniFatStart = self::u32($contents, 60);
        $miniFatCount = self::u32($contents, 64);
        $difatStart = self::u32($contents, 68);
        $difatCount = self::u32($contents, 72);

        $fatSectors = [];

        for ($index = 0; $index < 109; $index++) {
            $sector = self::u32($contents, 76 + ($index * 4));

            if ($sector < 0xFFFFFFFA) {
                $fatSectors[] = $sector;
            }
        }

        $difatSector = $difatStart;
        $difatPerSector = intdiv($sectorSize, 4) - 1;

        for ($index = 0; $index < $difatCount && $difatSector < 0xFFFFFFFA; $index++) {
            $offset = ($difatSector + 1) * $sectorSize;

            for ($position = 0; $position < $difatPerSector; $position++) {
                $sector = self::u32($contents, $offset + ($position * 4));

                if ($sector < 0xFFFFFFFA) {
                    $fatSectors[] = $sector;
                }
            }

            $difatSector = self::u32($contents, $offset + ($difatPerSector * 4));
        }

        $fat = [];

        foreach (array_slice($fatSectors, 0, max(1, $fatSectorCount)) as $fatSector) {
            $offset = ($fatSector + 1) * $sectorSize;

            for ($position = 0; $position < intdiv($sectorSize, 4); $position++) {
                $fat[] = self::u32($contents, $offset + ($position * 4));
            }
        }

        $directory = self::readChain($contents, $directoryStart, $sectorSize, $fat);
        $workbookStart = null;
        $workbookSize = 0;

        for ($offset = 0; $offset + 128 <= strlen($directory); $offset += 128) {
            $type = ord($directory[$offset + 66]);

            if ($type !== 2) {
                continue;
            }

            $nameLength = self::u16($directory, $offset + 64);
            $rawName = substr($directory, $offset, min($nameLength, 64));
            $name = rtrim(mb_convert_encoding($rawName, 'UTF-8', 'UTF-16LE'), "\0");

            if (strtoupper($name) === 'WORKBOOK') {
                $workbookStart = self::u32($directory, $offset + 116);
                $low = self::u32($directory, $offset + 120);
                $high = self::u32($directory, $offset + 124);
                $workbookSize = $low + ($high * 4294967296);

                break;
            }
        }

        if ($workbookStart === null) {
            throw new RuntimeException('Aliran Workbook tidak ditemukan pada berkas .xls.');
        }

        if ($workbookSize < $miniCutoff) {
            $miniFat = '';

            if ($miniFatCount > 0 && $miniFatStart < 0xFFFFFFFA) {
                $miniFat = self::readChain($contents, $miniFatStart, $sectorSize, $fat);
            }

            $miniStream = self::readChain($contents, self::u32($directory, 116), $sectorSize, $fat);
            $workbook = self::readMiniChain($miniStream, $workbookStart, $miniSectorSize, $miniFat);
        } else {
            $workbook = self::readChain($contents, $workbookStart, $sectorSize, $fat);
        }

        if ($workbook === '') {
            throw new RuntimeException('Isi berkas .xls kosong atau tidak dikenal.');
        }

        return self::parseRecords($workbook);
    }

    /**
     * @param  array<int, int>  $fat
     */
    private static function readChain(string $contents, int $start, int $sectorSize, array $fat): string
    {
        $data = '';
        $sector = $start;
        $guard = 0;

        while ($sector < 0xFFFFFFFA && $guard++ < 100000) {
            $offset = ($sector + 1) * $sectorSize;

            if ($offset + $sectorSize > strlen($contents)) {
                break;
            }

            $data .= substr($contents, $offset, $sectorSize);
            $sector = $fat[$sector] ?? 0xFFFFFFFE;
        }

        return $data;
    }

    private static function readMiniChain(string $miniStream, int $start, int $miniSectorSize, string $miniFat): string
    {
        $data = '';
        $sector = $start;
        $guard = 0;

        while ($sector < 0xFFFFFFFA && $guard++ < 100000) {
            $offset = $sector * $miniSectorSize;

            if ($offset + $miniSectorSize > strlen($miniStream)) {
                break;
            }

            $data .= substr($miniStream, $offset, $miniSectorSize);
            $nextOffset = $sector * 4;
            $sector = $nextOffset + 4 <= strlen($miniFat) ? self::u32($miniFat, $nextOffset) : 0xFFFFFFFE;
        }

        return $data;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private static function parseRecords(string $workbook): array
    {
        $sharedStrings = [];
        $cells = [];
        $offset = 0;
        $length = strlen($workbook);

        while ($offset + 4 <= $length) {
            $id = self::u16($workbook, $offset);
            $size = self::u16($workbook, $offset + 2);
            $offset += 4;

            if ($offset + $size > $length) {
                break;
            }

            $data = substr($workbook, $offset, $size);
            $offset += $size;

            if ($id === self::RECORD_EOF) {
                break;
            }

            if ($id === self::RECORD_SST) {
                $sharedStrings = self::parseSst($data);
            } elseif ($id === self::RECORD_LABELSST && strlen($data) >= 10) {
                $row = self::u16($data, 0);
                $column = self::u16($data, 2);
                $index = self::u32($data, 6);
                $cells[$row][$column] = $sharedStrings[$index] ?? '';
            } elseif ($id === self::RECORD_LABEL && strlen($data) >= 6) {
                $row = self::u16($data, 0);
                $column = self::u16($data, 2);
                $cells[$row][$column] = self::parseUnicodeString($data, 6);
            } elseif ($id === self::RECORD_NUMBER && strlen($data) >= 14) {
                $row = self::u16($data, 0);
                $column = self::u16($data, 2);
                $value = unpack('E', substr($data, 6, 8));
                $cells[$row][$column] = self::formatNumber($value[1] ?? 0);
            } elseif ($id === self::RECORD_RK && strlen($data) >= 10) {
                $row = self::u16($data, 0);
                $column = self::u16($data, 2);
                $cells[$row][$column] = self::formatNumber(self::decodeRk(self::u32($data, 6)));
            } elseif ($id === self::RECORD_MULRK && strlen($data) >= 10) {
                $row = self::u16($data, 0);
                $firstColumn = self::u16($data, 2);
                $lastColumn = self::u16($data, strlen($data) - 2);

                for ($position = 4; $position + 6 <= strlen($data) - 2; $position += 6) {
                    $column = $firstColumn + intdiv($position - 4, 6);

                    if ($column > $lastColumn || $column > 255) {
                        break;
                    }

                    $cells[$row][$column] = self::formatNumber(self::decodeRk(self::u32($data, $position + 2)));
                }
            }
        }

        if ($cells === []) {
            return [];
        }

        $maxRow = max(array_keys($cells));
        $rows = [];

        for ($row = 0; $row <= $maxRow; $row++) {
            $columns = $cells[$row] ?? [];

            if ($columns === []) {
                $rows[] = [];

                continue;
            }

            $maxColumn = max(array_keys($columns));
            $line = [];

            for ($column = 0; $column <= $maxColumn; $column++) {
                $line[] = (string) ($columns[$column] ?? '');
            }

            $rows[] = $line;
        }

        return $rows;
    }

    /**
     * @return array<int, string>
     */
    private static function parseSst(string $data): array
    {
        if (strlen($data) < 8) {
            return [];
        }

        $count = min(self::u32($data, 4), 100000);
        $offset = 8;
        $strings = [];

        for ($index = 0; $index < $count && $offset < strlen($data); $index++) {
            [$text, $consumed] = self::parseUnicodeStringWithLength($data, $offset);
            $strings[] = $text;
            $offset += $consumed;
        }

        return $strings;
    }

    /**
     * @return array{0: string, 1: int}
     */
    private static function parseUnicodeStringWithLength(string $data, int $offset): array
    {
        if ($offset + 3 > strlen($data)) {
            return ['', 3];
        }

        $length = self::u16($data, $offset);
        $flags = ord($data[$offset + 2]);
        $position = $offset + 3;
        $richCount = 0;
        $phoneticLength = 0;

        if (($flags & 0x08) !== 0) {
            $richCount = self::u16($data, $position);
            $position += 2;
        }

        if (($flags & 0x04) !== 0) {
            $phoneticLength = self::u32($data, $position);
            $position += 4;
        }

        $wide = ($flags & 0x01) !== 0;
        $byteLength = $wide ? $length * 2 : $length;
        $raw = substr($data, $position, $byteLength);
        $position += $byteLength;

        $text = $wide
            ? mb_convert_encoding($raw, 'UTF-8', 'UTF-16LE')
            : mb_convert_encoding($raw, 'UTF-8', 'ISO-8859-1');

        $position += $richCount * 4;
        $position += ($flags & 0x04) !== 0 ? $phoneticLength : 0;

        return [$text, max(1, $position - $offset)];
    }

    private static function parseUnicodeString(string $data, int $offset): string
    {
        [$text] = self::parseUnicodeStringWithLength($data, $offset);

        return $text;
    }

    private static function decodeRk(int $rk): float
    {
        $isInteger = ($rk & 0x02) !== 0;
        $isScaled = ($rk & 0x01) !== 0;

        if ($isInteger) {
            $value = (float) ($rk >> 2);

            if (($rk >> 2) & 0x20000000) {
                $value -= 4294967296;
            }
        } else {
            $bytes = pack('NN', $rk & 0xFFFFFFFC, 0);
            $decoded = unpack('E', $bytes);
            $value = (float) ($decoded[1] ?? 0);
        }

        return $isScaled ? $value / 100 : $value;
    }

    private static function formatNumber(float $value): string
    {
        if (abs($value) < 0.00000001) {
            return '0';
        }

        return rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');
    }

    private static function u16(string $data, int $offset): int
    {
        $value = unpack('v', substr($data, $offset, 2));

        return (int) ($value[1] ?? 0);
    }

    private static function u32(string $data, int $offset): int
    {
        $value = unpack('V', substr($data, $offset, 4));

        return (int) ($value[1] ?? 0);
    }
}
