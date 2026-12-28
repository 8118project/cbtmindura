<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use RuntimeException;

/**
 * Lightweight pure-PHP .xlsx & .csv reader/writer (uses built-in zlib + DOM, no ext-zip required).
 */
class SimpleExcelService
{
    /**
     * Read rows from an .xlsx or .csv file.
     *
     * @return array<int, array<int, string>>
     */
    public function readRows(string $filePath, string $extension): array
    {
        $ext = strtolower($extension);

        if ($ext === 'csv' || $ext === 'txt') {
            return $this->readCsv($filePath);
        }

        if ($ext === 'xlsx') {
            return $this->readXlsx($filePath);
        }

        throw new RuntimeException('Format file tidak didukung. Gunakan file .xlsx atau .csv.');
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function readCsv(string $filePath): array
    {
        $content = file_get_contents($filePath);
        if ($content === false) {
            return [];
        }

        // Remove UTF-8 BOM if present
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $lines = preg_split('/\r\n|\r|\n/', $content);
        if (empty($lines)) {
            return [];
        }

        // Auto-detect delimiter (comma vs semicolon) from first non-empty line
        $firstLine = '';
        foreach ($lines as $l) {
            if (trim($l) !== '') {
                $firstLine = $l;
                break;
            }
        }
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $rows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $parsed = str_getcsv($line, $delimiter);
            $rows[] = array_map(fn ($v) => trim((string) $v), $parsed);
        }

        return $rows;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function readXlsx(string $filePath): array
    {
        $entries = $this->extractZipEntries($filePath);

        $sharedStrings = [];
        if (isset($entries['xl/sharedStrings.xml'])) {
            $dom = new DOMDocument;
            @$dom->loadXML($entries['xl/sharedStrings.xml']);
            $xpath = new DOMXPath($dom);
            $xpath->registerNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            foreach ($xpath->query('//s:si') as $si) {
                $sharedStrings[] = trim($si->textContent);
            }
        }

        $sheetXml = $entries['xl/worksheets/sheet1.xml'] ?? null;
        if ($sheetXml === null) {
            foreach ($entries as $name => $xml) {
                if (preg_match('#^xl/worksheets/sheet\d+\.xml$#i', $name)) {
                    $sheetXml = $xml;
                    break;
                }
            }
        }

        if ($sheetXml === null) {
            throw new RuntimeException('Worksheet tidak ditemukan di dalam file Excel.');
        }

        $dom = new DOMDocument;
        @$dom->loadXML($sheetXml);
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

        $rows = [];
        foreach ($xpath->query('//s:sheetData/s:row') as $rowNode) {
            $rowValues = [];
            $maxCol = -1;

            foreach ($xpath->query('./s:c', $rowNode) as $cell) {
                $ref = $cell->getAttribute('r');
                $colIdx = $this->colRefToIndex($ref);
                if ($colIdx < 0) {
                    $colIdx = $maxCol + 1;
                }
                $maxCol = max($maxCol, $colIdx);

                $type = $cell->getAttribute('t');
                $val = '';

                if ($type === 's') {
                    $vNode = $xpath->query('./s:v', $cell)->item(0);
                    $idx = $vNode ? (int) $vNode->nodeValue : -1;
                    $val = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $isNode = $xpath->query('./s:is', $cell)->item(0);
                    $val = $isNode ? $isNode->textContent : '';
                } else {
                    $vNode = $xpath->query('./s:v', $cell)->item(0);
                    $val = $vNode ? (string) $vNode->nodeValue : '';
                }

                $rowValues[$colIdx] = trim($val);
            }

            if ($maxCol >= 0) {
                $normalized = [];
                for ($c = 0; $c <= $maxCol; $c++) {
                    $normalized[] = $rowValues[$c] ?? '';
                }
                if (implode('', $normalized) !== '') {
                    $rows[] = $normalized;
                }
            }
        }

        return $rows;
    }

    /**
     * Build a genuine .xlsx binary string from a 2D array of rows (no ext-zip required).
     *
     * @param  array<int, array<int, string|int|float>>  $rows
     */
    public function buildXlsx(array $rows): string
    {
        $sheetRowsXml = '';
        foreach ($rows as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $sheetRowsXml .= "<row r=\"{$rowNum}\">";
            foreach ($row as $cIdx => $value) {
                $colLetter = $this->indexToColLetter($cIdx);
                $escaped = htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $sheetRowsXml .= "<c r=\"{$colLetter}{$rowNum}\" t=\"inlineStr\"><is><t>{$escaped}</t></is></c>";
            }
            $sheetRowsXml .= '</row>';
        }

        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                .'<Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                .'</Types>',

            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                .'</Relationships>',

            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                .'<sheets><sheet name="Pengguna" sheetId="1" r:id="rId1"/></sheets>'
                .'</workbook>',

            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                .'</Relationships>',

            'xl/worksheets/sheet1.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<sheetData>'.$sheetRowsXml.'</sheetData>'
                .'</worksheet>',
        ];

        return $this->createZipBinary($files);
    }

    /**
     * Pure-PHP ZIP extractor using Central Directory + gzinflate().
     *
     * @return array<string, string>
     */
    public function extractZipEntries(string $filePath): array
    {
        $data = file_get_contents($filePath);
        if ($data === false || strlen($data) < 22) {
            throw new RuntimeException('File Excel tidak valid atau rusak.');
        }

        // Locate End of Central Directory (EOCD) signature: PK\x05\x06
        $eocdPos = strrpos($data, "\x50\x4b\x05\x06");
        if ($eocdPos === false) {
            throw new RuntimeException('File bukan format .xlsx (ZIP) yang valid.');
        }

        $eocd = unpack('vtotal/Vsize/Voffset', substr($data, $eocdPos + 10, 10));
        $cdOffset = $eocd['offset'];
        $cdCount = $eocd['total'];

        $entries = [];
        $pos = $cdOffset;
        for ($i = 0; $i < $cdCount; $i++) {
            if (substr($data, $pos, 4) !== "\x50\x4b\x01\x02") {
                break;
            }
            $hdr = unpack('vmethod/x4/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/x8/VlocalOffset', substr($data, $pos + 10, 36));
            $name = substr($data, $pos + 46, $hdr['nameLen']);
            $pos += 46 + $hdr['nameLen'] + $hdr['extraLen'] + $hdr['commentLen'];

            // Read local file header to find actual data start
            $localOffset = $hdr['localOffset'];
            if (substr($data, $localOffset, 4) !== "\x50\x4b\x03\x04") {
                continue;
            }
            $lh = unpack('vnameLen/vextraLen', substr($data, $localOffset + 26, 4));
            $dataStart = $localOffset + 30 + $lh['nameLen'] + $lh['extraLen'];
            $compressed = substr($data, $dataStart, $hdr['compSize']);

            if ($hdr['method'] === 0) {
                $entries[$name] = $compressed;
            } elseif ($hdr['method'] === 8) {
                $inflated = @gzinflate($compressed);
                if ($inflated !== false) {
                    $entries[$name] = $inflated;
                }
            }
        }

        return $entries;
    }

    /**
     * Pure-PHP ZIP archive creator using gzdeflate().
     *
     * @param  array<string, string>  $files
     */
    private function createZipBinary(array $files): string
    {
        $localData = '';
        $centralDir = '';
        $offset = 0;
        $count = 0;

        foreach ($files as $name => $content) {
            $crc = crc32($content);
            $uncompSize = strlen($content);
            $compContent = gzdeflate($content, 6);
            $compSize = strlen($compContent);
            $nameLen = strlen($name);

            $localHeader = "\x50\x4b\x03\x04"
                .pack('vvvvvVVVvv', 20, 0, 8, 0, 0, $crc, $compSize, $uncompSize, $nameLen, 0)
                .$name
                .$compContent;

            $centralHeader = "\x50\x4b\x01\x02"
                .pack('vvvvvvVVVvvvvvVV', 20, 20, 0, 8, 0, 0, $crc, $compSize, $uncompSize, $nameLen, 0, 0, 0, 0, 0, $offset)
                .$name;

            $localData .= $localHeader;
            $centralDir .= $centralHeader;
            $offset += strlen($localHeader);
            $count++;
        }

        $eocd = "\x50\x4b\x05\x06"
            .pack('vvvvVVv', 0, 0, $count, $count, strlen($centralDir), $offset, 0);

        return $localData.$centralDir.$eocd;
    }

    private function colRefToIndex(string $cellRef): int
    {
        if (! preg_match('/^([A-Z]+)/i', $cellRef, $m)) {
            return -1;
        }
        $letters = strtoupper($m[1]);
        $index = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return $index - 1;
    }

    private function indexToColLetter(int $index): string
    {
        $letter = '';
        $index++;
        while ($index > 0) {
            $rem = ($index - 1) % 26;
            $letter = chr(65 + $rem).$letter;
            $index = intdiv($index - 1, 26);
        }

        return $letter;
    }
}
