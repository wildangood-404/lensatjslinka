<?php

namespace App\Services\Monitoring;

use DOMDocument;
use DOMElement;
use DOMXPath;
use PharData;
use RecursiveIteratorIterator;
use RuntimeException;
use XMLReader;

class MonitoringXlsxReader
{
    private const MAX_FILE_BYTES = 10 * 1024 * 1024;

    private const MAX_ARCHIVE_ENTRIES = 3000;

    private const MAX_UNCOMPRESSED_BYTES = 100 * 1024 * 1024;

    private const MAX_CELLS_PER_SHEET = 200_000;

    /**
     * @param  list<string>  $wantedSheets
     * @return array<string, array{headers:list<string>, header_labels:array<string, string>, rows:list<array{row:int, values:array<string, ?string>, date_columns?:list<string>}>}>
     */
    public function read(string $path, array $wantedSheets, bool $includeDateFormats = false): array
    {
        $this->assertReadableWorkbook($path);

        try {
            $archive = new PharData($path);
        } catch (\Throwable $exception) {
            throw new RuntimeException('File bukan workbook XLSX yang dapat dibaca.', 0, $exception);
        }

        $this->assertArchiveIsReasonable($archive);
        $workbook = $this->loadXml(
            $this->entryContents($archive, 'xl/workbook.xml'),
            'Metadata workbook tidak dapat dibaca.',
        );
        $relationships = $this->worksheetRelationships($archive);
        $sharedStrings = $this->readSharedStrings($archive);
        $dateStyles = $includeDateFormats ? $this->readDateStyles($archive) : [];
        $wanted = array_fill_keys($wantedSheets, true);
        $xpath = new DOMXPath($workbook);
        $xpath->registerNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $xpath->registerNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
        $result = [];

        foreach ($xpath->query('//m:sheets/m:sheet') ?: [] as $sheet) {
            if (! $sheet instanceof DOMElement) {
                continue;
            }

            $name = trim($sheet->getAttribute('name'));
            if (! isset($wanted[$name])) {
                continue;
            }

            $relationshipId = $sheet->getAttributeNS(
                'http://schemas.openxmlformats.org/officeDocument/2006/relationships',
                'id',
            );
            $target = $relationships[$relationshipId] ?? null;
            if ($target === null) {
                throw new RuntimeException("Worksheet {$name} tidak dapat ditemukan di dalam workbook.");
            }

            $result[$name] = $this->readWorksheet(
                $this->entryContents($archive, $target),
                $sharedStrings,
                $includeDateFormats,
                $dateStyles,
            );
        }

        return $result;
    }

    /** @return array<int, true> */
    private function readDateStyles(PharData $archive): array
    {
        if (! isset($archive['xl/styles.xml'])) {
            return [];
        }

        $document = $this->loadXml(
            $this->entryContents($archive, 'xl/styles.xml'),
            'Format sel XLSX tidak dapat dibaca.',
        );
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $customFormats = [];
        foreach ($xpath->query('//m:numFmts/m:numFmt') ?: [] as $format) {
            if ($format instanceof DOMElement) {
                $customFormats[(int) $format->getAttribute('numFmtId')] = $format->getAttribute('formatCode');
            }
        }

        $builtInDateFormats = array_fill_keys([
            14, 15, 16, 17, 18, 19, 20, 21, 22, 27, 28, 29, 30, 31, 32, 33,
            34, 35, 36, 45, 46, 47, 50, 51, 52, 53, 54, 55, 56, 57, 58,
        ], true);
        $dateStyles = [];
        foreach ($xpath->query('//m:cellXfs/m:xf') ?: [] as $styleIndex => $style) {
            if (! $style instanceof DOMElement) {
                continue;
            }

            $formatId = (int) $style->getAttribute('numFmtId');
            $formatCode = preg_replace(
                '/"[^"]*"|\\\\.|\\[[^]]*\\]/',
                '',
                mb_strtolower($customFormats[$formatId] ?? ''),
            ) ?? '';
            if (isset($builtInDateFormats[$formatId]) || preg_match('/[ymd]/', $formatCode) === 1) {
                $dateStyles[(int) $styleIndex] = true;
            }
        }

        return $dateStyles;
    }

    private function assertReadableWorkbook(string $path): void
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('File XLSX tidak ditemukan atau tidak dapat dibaca.');
        }

        $size = filesize($path);
        if ($size === false || $size <= 0 || $size > self::MAX_FILE_BYTES) {
            throw new RuntimeException('Ukuran file XLSX tidak valid atau melebihi 10 MB.');
        }
    }

    private function assertArchiveIsReasonable(PharData $archive): void
    {
        $entries = 0;
        $uncompressedBytes = 0;

        foreach (new RecursiveIteratorIterator($archive) as $file) {
            $entries++;
            $uncompressedBytes += max(0, (int) $file->getSize());

            if ($entries > self::MAX_ARCHIVE_ENTRIES || $uncompressedBytes > self::MAX_UNCOMPRESSED_BYTES) {
                throw new RuntimeException('Struktur XLSX terlalu besar untuk diproses dengan aman.');
            }
        }
    }

    /** @return array<string, string> */
    private function worksheetRelationships(PharData $archive): array
    {
        $document = $this->loadXml(
            $this->entryContents($archive, 'xl/_rels/workbook.xml.rels'),
            'Relasi worksheet tidak dapat dibaca.',
        );
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('p', 'http://schemas.openxmlformats.org/package/2006/relationships');
        $relationships = [];

        foreach ($xpath->query('//p:Relationship') ?: [] as $relationship) {
            if (! $relationship instanceof DOMElement) {
                continue;
            }

            $target = ltrim(str_replace('\\', '/', $relationship->getAttribute('Target')), '/');
            if (! str_starts_with($target, 'xl/')) {
                $target = 'xl/'.$target;
            }

            $relationships[$relationship->getAttribute('Id')] = $this->normalizeArchivePath($target);
        }

        return $relationships;
    }

    /** @return list<string> */
    private function readSharedStrings(PharData $archive): array
    {
        if (! isset($archive['xl/sharedStrings.xml'])) {
            return [];
        }

        $reader = new XMLReader;
        if (! $reader->XML($this->entryContents($archive, 'xl/sharedStrings.xml'), null, LIBXML_NONET | LIBXML_COMPACT)) {
            throw new RuntimeException('Shared strings XLSX tidak dapat dibaca.');
        }

        $values = [];
        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'si') {
                $values[] = $this->textNodes($reader->readOuterXml());
            }
        }
        $reader->close();

        return $values;
    }

    /**
     * @param  list<string>  $sharedStrings
     * @param  array<int, true>  $dateStyles
     * @return array{headers:list<string>, header_labels:array<string, string>, rows:list<array{row:int, values:array<string, ?string>, date_columns?:list<string>}>}
     */
    private function readWorksheet(string $xml, array $sharedStrings, bool $includeDateFormats, array $dateStyles): array
    {
        $reader = new XMLReader;
        if (! $reader->XML($xml, null, LIBXML_NONET | LIBXML_COMPACT)) {
            throw new RuntimeException('Worksheet XLSX tidak dapat dibaca.');
        }

        $cellsByRow = [];
        $stylesByRow = [];
        $cellCount = 0;
        while ($reader->read()) {
            if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'c') {
                continue;
            }

            if (++$cellCount > self::MAX_CELLS_PER_SHEET) {
                throw new RuntimeException('Worksheet melebihi batas 200.000 sel.');
            }

            $reference = strtoupper((string) $reader->getAttribute('r'));
            if (! preg_match('/^([A-Z]+)(\d+)$/', $reference, $matches)) {
                continue;
            }

            $type = (string) $reader->getAttribute('t');
            $style = (int) ($reader->getAttribute('s') ?? 0);
            $cellsByRow[(int) $matches[2]][$matches[1]] = $this->cellValue(
                $reader->readOuterXml(),
                $type,
                $sharedStrings,
            );
            $stylesByRow[(int) $matches[2]][$matches[1]] = $style;
        }
        $reader->close();

        $headerCells = $cellsByRow[1] ?? [];
        ksort($headerCells);
        $headersByColumn = [];
        $headerLabels = [];
        foreach ($headerCells as $column => $header) {
            $normalized = $this->normalizeHeader($header);
            if ($normalized !== '') {
                $headersByColumn[$column] = $normalized;
                $headerLabels[$normalized] = trim((string) $header);
            }
        }

        if (count(array_unique($headersByColumn)) !== count($headersByColumn)) {
            throw new RuntimeException('Worksheet memiliki nama header yang duplikat.');
        }

        $rows = [];
        foreach ($cellsByRow as $rowNumber => $cells) {
            if ($rowNumber === 1) {
                continue;
            }

            $values = [];
            $dateColumns = [];
            foreach ($headersByColumn as $column => $header) {
                $values[$header] = $cells[$column] ?? null;
                if ($includeDateFormats && isset($dateStyles[$stylesByRow[$rowNumber][$column] ?? 0])) {
                    $dateColumns[] = $header;
                }
            }

            $hasValue = false;
            foreach ($values as $value) {
                if (trim((string) $value) !== '') {
                    $hasValue = true;
                    break;
                }
            }

            if ($hasValue) {
                $row = ['row' => $rowNumber, 'values' => $values];
                if ($includeDateFormats) {
                    $row['date_columns'] = $dateColumns;
                }
                $rows[] = $row;
            }
        }

        return [
            'headers' => array_values($headersByColumn),
            'header_labels' => $headerLabels,
            'rows' => $rows,
        ];
    }

    /** @param list<string> $sharedStrings */
    private function cellValue(string $cellXml, string $type, array $sharedStrings): ?string
    {
        if ($type === 'inlineStr') {
            $value = $this->textNodes($cellXml);

            return $value === '' ? null : $value;
        }

        $document = $this->loadXml($cellXml, 'Sel worksheet tidak dapat dibaca.');
        $valueNode = $document->getElementsByTagName('v')->item(0);
        if ($valueNode === null) {
            return null;
        }

        $raw = $valueNode->textContent;
        if ($type === 's') {
            return $sharedStrings[(int) $raw] ?? null;
        }

        if ($type === 'b') {
            return $raw === '1' ? '1' : '0';
        }

        return $raw === '' ? null : $raw;
    }

    private function entryContents(PharData $archive, string $path): string
    {
        if (! isset($archive[$path])) {
            throw new RuntimeException("Komponen XLSX wajib tidak ditemukan: {$path}");
        }

        $contents = $archive[$path]->getContent();
        if (! is_string($contents)) {
            throw new RuntimeException("Komponen XLSX tidak dapat dibaca: {$path}");
        }

        return $contents;
    }

    private function textNodes(string $xml): string
    {
        $document = $this->loadXml($xml, 'Teks XLSX tidak dapat dibaca.');
        $text = '';
        foreach ($document->getElementsByTagName('t') as $node) {
            $text .= $node->textContent;
        }

        return $text;
    }

    private function loadXml(string $xml, string $error): DOMDocument
    {
        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument;
        $loaded = $document->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            throw new RuntimeException($error);
        }

        return $document;
    }

    private function normalizeHeader(mixed $value): string
    {
        $value = preg_replace('/^\xEF\xBB\xBF/', '', trim((string) $value)) ?? '';

        return strtolower(preg_replace('/\s+/u', '_', $value) ?? $value);
    }

    private function normalizeArchivePath(string $path): string
    {
        $parts = [];
        foreach (explode('/', str_replace('\\', '/', ltrim($path, '/'))) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                array_pop($parts);
            } else {
                $parts[] = $part;
            }
        }

        return implode('/', $parts);
    }
}
