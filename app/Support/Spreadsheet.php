<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

/**
 * Penulis/pembaca spreadsheet sederhana berbasis XLSX (Office Open XML)
 * dan CSV. Tidak memerlukan dependency tambahan.
 */
class Spreadsheet
{
    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    public static function download(string $filename, array $headers, array $rows): StreamedResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'sim-bpt-xlsx-');

        if ($path === false) {
            throw new RuntimeException('Tidak dapat membuat berkas sementara.');
        }

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Tidak dapat membuat berkas Excel.');
        }

        $zip->addFromString('[Content_Types].xml', self::contentTypes());
        $zip->addFromString('_rels/.rels', self::rootRels());
        $zip->addFromString('xl/workbook.xml', self::workbook());
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRels());
        $zip->addFromString('xl/worksheets/sheet1.xml', self::sheet(array_merge([$headers], $rows)));
        $zip->close();

        return response()->streamDownload(function () use ($path) {
            readfile($path);
            @unlink($path);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Membaca XLSX/CSV menjadi baris asosiatif berdasarkan baris judul.
     *
     * @return array<int, array<string, string>>
     */
    public static function read(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        $matrix = match ($extension) {
            'csv', 'txt' => self::readCsv($file->getRealPath()),
            'xlsx' => self::readXlsx($file->getRealPath()),
            'xls' => self::readXls($file->getRealPath()),
            default => throw ValidationException::withMessages([
                'file' => 'Format berkas harus .xlsx, .xls, atau .csv.',
            ]),
        };

        if ($matrix === []) {
            return [];
        }

        $headers = collect(array_shift($matrix))
            ->map(fn ($header) => trim((string) $header))
            ->all();

        $rows = [];

        foreach ($matrix as $line) {
            if (collect($line)->filter(fn ($value) => trim((string) $value) !== '')->isEmpty()) {
                continue;
            }

            $row = [];

            foreach ($headers as $index => $header) {
                if ($header === '') {
                    continue;
                }

                $row[$header] = trim((string) ($line[$index] ?? ''));
            }

            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private static function readXls(string $path): array
    {
        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException('Berkas .xls tidak dapat dibuka.');
        }

        $signature = (string) fread($handle, 8);
        fclose($handle);

        if (str_starts_with($signature, "\xD0\xCF\x11\xE0")) {
            return XlsReader::read($path);
        }

        if (str_starts_with($signature, 'PK')) {
            return self::readXlsx($path);
        }

        $contents = (string) @file_get_contents($path);

        if (stripos($contents, '<table') !== false) {
            return self::readHtmlTable($contents);
        }

        return self::readCsv($path);
    }

    /**
     * @return array<int, array<int, string>>
     */
    private static function readHtmlTable(string $contents): array
    {
        $rows = [];

        if (preg_match_all('/<tr[^>]*>(.*?)<\/tr>/is', $contents, $matches) > 0) {
            foreach ($matches[1] as $rowHtml) {
                if (preg_match_all('/<t[dh][^>]*>(.*?)<\/t[dh]>/is', $rowHtml, $cells) === 0) {
                    continue;
                }

                $rows[] = array_map(
                    fn (string $cell) => trim(html_entity_decode(strip_tags($cell), ENT_QUOTES, 'UTF-8')),
                    $cells[1],
                );
            }
        }

        return $rows;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private static function readCsv(string $path): array
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            return [];
        }

        $firstLine = (string) fgets($handle);
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($handle);

        $rows = [];

        while (($line = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($rows === [] && isset($line[0])) {
                $line[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $line[0]);
            }

            $rows[] = array_map(fn ($value) => (string) $value, $line);
        }

        fclose($handle);

        return $rows;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private static function readXlsx(string $path): array
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw ValidationException::withMessages(['file' => 'Berkas Excel tidak dapat dibaca.']);
        }

        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');

        if ($sharedXml !== false) {
            $shared = simplexml_load_string($sharedXml);

            if ($shared !== false) {
                foreach ($shared->si as $item) {
                    $text = '';

                    foreach ($item->xpath('.//*[local-name()="t"]') ?: [] as $node) {
                        $text .= (string) $node;
                    }

                    $sharedStrings[] = $text;
                }
            }
        }

        $sheetPath = self::worksheetPath($zip);
        $sheetXml = $zip->getFromName($sheetPath);
        $zip->close();

        if ($sheetXml === false) {
            throw ValidationException::withMessages(['file' => 'Lembar kerja Excel tidak ditemukan.']);
        }

        $sheet = simplexml_load_string($sheetXml);

        if ($sheet === false) {
            return [];
        }

        $rows = [];

        foreach ($sheet->sheetData->row as $row) {
            $cells = [];

            foreach ($row->c as $cell) {
                $reference = (string) $cell['r'];
                $column = self::columnIndex($reference);
                $type = (string) $cell['t'];

                $value = match ($type) {
                    's' => $sharedStrings[(int) $cell->v] ?? '',
                    'inlineStr' => self::inlineText($cell),
                    default => (string) $cell->v,
                };

                $cells[$column] = $value;
            }

            if ($cells === []) {
                $rows[] = [];

                continue;
            }

            $max = max(array_keys($cells));
            $line = [];

            for ($index = 0; $index <= $max; $index++) {
                $line[] = $cells[$index] ?? '';
            }

            $rows[] = $line;
        }

        return $rows;
    }

    private static function worksheetPath(ZipArchive $zip): string
    {
        $workbook = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbook !== false && $rels !== false) {
            $book = simplexml_load_string($workbook);
            $relationXml = simplexml_load_string($rels);

            if ($book !== false && $relationXml !== false) {
                $sheet = $book->sheets->sheet[0] ?? null;

                if ($sheet !== null) {
                    $attributes = $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                    $relationId = (string) ($attributes['id'] ?? '');

                    foreach ($relationXml->Relationship as $relation) {
                        if ((string) $relation['Id'] === $relationId) {
                            $target = ltrim((string) $relation['Target'], '/');

                            return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
                        }
                    }
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    private static function inlineText(\SimpleXMLElement $cell): string
    {
        $text = '';

        foreach ($cell->xpath('.//*[local-name()="t"]') ?: [] as $node) {
            $text .= (string) $node;
        }

        return $text;
    }

    private static function columnIndex(string $reference): int
    {
        $letters = preg_replace('/[^A-Z]/', '', strtoupper($reference)) ?: 'A';
        $index = 0;

        foreach (str_split($letters) as $letter) {
            $index = ($index * 26) + (ord($letter) - 64);
        }

        return max(0, $index - 1);
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     */
    private static function sheet(array $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        foreach ($rows as $rowIndex => $row) {
            $xml .= '<row r="'.($rowIndex + 1).'">';

            foreach (array_values($row) as $columnIndex => $value) {
                $reference = self::columnName($columnIndex).($rowIndex + 1);
                $text = htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $xml .= '<c r="'.$reference.'" t="inlineStr"><is><t xml:space="preserve">'.$text.'</t></is></c>';
            }

            $xml .= '</row>';
        }

        return $xml.'</sheetData></worksheet>';
    }

    private static function columnName(int $index): string
    {
        $name = '';

        do {
            $name = chr(65 + ($index % 26)).$name;
            $index = intdiv($index, 26) - 1;
        } while ($index >= 0);

        return $name;
    }

    private static function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>';
    }

    private static function rootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private static function workbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Data" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private static function workbookRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'</Relationships>';
    }
}
