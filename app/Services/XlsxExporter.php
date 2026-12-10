<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

class XlsxExporter
{
    /**
     * Build a styled .xlsx workbook binary from tabular rows.
     *
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, int|float|string|null>>  $rows
     * @param  array<int, array{label: string, value: string}>  $metaRows
     */
    public function build(string $title, array $metaRows, array $headers, array $rows, string $sheetName = 'Data'): string
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'xlsx_');
        if ($tempPath === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk ekspor Excel.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tempPath, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            @unlink($tempPath);
            throw new RuntimeException('Gagal membuka arsip XLSX.');
        }

        try {
            $safeSheetName = $this->sanitizeSheetName($sheetName);
            $colWidths = $this->calculateColumnWidths($headers, $rows);

            $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
            $zip->addFromString('_rels/.rels', $this->rootRelsXml());
            $zip->addFromString('xl/workbook.xml', $this->workbookXml($safeSheetName));
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
            $zip->addFromString('xl/styles.xml', $this->stylesXml());
            $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheetXml($title, $metaRows, $headers, $rows, $colWidths));
            $zip->close();

            $binary = file_get_contents($tempPath);
            if ($binary === false) {
                throw new RuntimeException('Gagal membaca hasil file XLSX.');
            }

            return $binary;
        } finally {
            if (is_file($tempPath)) {
                @unlink($tempPath);
            }
        }
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, int|float|string|null>>  $rows
     * @return array<int, float>
     */
    private function calculateColumnWidths(array $headers, array $rows): array
    {
        $widths = [];
        foreach ($headers as $colIndex => $header) {
            $widths[$colIndex] = mb_strlen($header) + 4;
        }

        foreach ($rows as $row) {
            foreach ($row as $colIndex => $value) {
                $length = mb_strlen((string) ($value ?? '')) + 3;
                $widths[$colIndex] = max($widths[$colIndex] ?? 10, $length);
            }
        }

        foreach ($widths as $colIndex => $width) {
            $widths[$colIndex] = min(max((float) $width, 8.0), 42.0);
        }

        return $widths;
    }

    /**
     * @param  array<int, array{label: string, value: string}>  $metaRows
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, int|float|string|null>>  $rows
     * @param  array<int, float>  $colWidths
     */
    private function sheetXml(string $title, array $metaRows, array $headers, array $rows, array $colWidths): string
    {
        $lastColLetter = $this->columnLetter(max(count($headers), 1));
        $rowNumber = 1;
        $sheetRowsXml = '';
        $merges = [];

        // Title row (style 1)
        $sheetRowsXml .= '<row r="' . $rowNumber . '" ht="24" customHeight="1">'
            . $this->stringCell($this->columnLetter(1) . $rowNumber, $title, 1)
            . '</row>';
        if (count($headers) > 1) {
            $merges[] = 'A' . $rowNumber . ':' . $lastColLetter . $rowNumber;
        }
        $rowNumber++;

        // Metadata rows (style 2)
        foreach ($metaRows as $meta) {
            $text = $meta['label'] . ': ' . $meta['value'];
            $sheetRowsXml .= '<row r="' . $rowNumber . '" ht="18" customHeight="1">'
                . $this->stringCell($this->columnLetter(1) . $rowNumber, $text, 2)
                . '</row>';
            if (count($headers) > 1) {
                $merges[] = 'A' . $rowNumber . ':' . $lastColLetter . $rowNumber;
            }
            $rowNumber++;
        }

        // Blank separator row
        $rowNumber++;

        // Table header row (style 3)
        $headerCells = '';
        foreach ($headers as $colIndex => $header) {
            $ref = $this->columnLetter($colIndex + 1) . $rowNumber;
            $headerCells .= $this->stringCell($ref, $header, 3);
        }
        $sheetRowsXml .= '<row r="' . $rowNumber . '" ht="22" customHeight="1">' . $headerCells . '</row>';
        $rowNumber++;

        // Data rows (style 4 for text, style 5 for numeric)
        foreach ($rows as $row) {
            $cells = '';
            foreach (array_values($row) as $colIndex => $value) {
                $ref = $this->columnLetter($colIndex + 1) . $rowNumber;
                if (is_int($value) || is_float($value)) {
                    $cells .= '<c r="' . $ref . '" s="5" t="n"><v>' . $value . '</v></c>';
                } else {
                    $cells .= $this->stringCell($ref, (string) ($value ?? ''), 4);
                }
            }
            $sheetRowsXml .= '<row r="' . $rowNumber . '" ht="19" customHeight="1">' . $cells . '</row>';
            $rowNumber++;
        }

        $colsXml = '<cols>';
        foreach ($colWidths as $colIndex => $width) {
            $idx = $colIndex + 1;
            $colsXml .= '<col min="' . $idx . '" max="' . $idx . '" width="' . number_format($width, 2, '.', '') . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $mergeXml = '';
        if (count($merges) > 0) {
            $mergeXml = '<mergeCells count="' . count($merges) . '">';
            foreach ($merges as $mergeRange) {
                $mergeXml .= '<mergeCell ref="' . $mergeRange . '"/>';
            }
            $mergeXml .= '</mergeCells>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $colsXml
            . '<sheetData>' . $sheetRowsXml . '</sheetData>'
            . $mergeXml
            . '</worksheet>';
    }

    private function stringCell(string $ref, string $value, int $styleIndex): string
    {
        $escaped = $this->escapeXml($this->stripInvalidXmlChars($value));

        return '<c r="' . $ref . '" s="' . $styleIndex . '" t="inlineStr"><is><t xml:space="preserve">'
            . $escaped
            . '</t></is></c>';
    }

    private function columnLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $modulo = ($index - 1) % 26;
            $letter = chr(65 + $modulo) . $letter;
            $index = intdiv($index - 1, 26);
        }

        return $letter;
    }

    private function sanitizeSheetName(string $name): string
    {
        $clean = preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/', '', $name) ?: 'Data';

        return mb_substr(trim($clean), 0, 31) ?: 'Data';
    }

    private function stripInvalidXmlChars(string $value): string
    {
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value) ?? '';
    }

    private function escapeXml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function workbookXml(string $sheetName): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>'
            . '<sheet name="' . $this->escapeXml($sheetName) . '" sheetId="1" r:id="rId1"/>'
            . '</sheets>'
            . '</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="4">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="14"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '<font><sz val="10"/><color rgb="FF475569"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1E293B"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFCBD5E1"/></left>'
            . '<right style="thin"><color rgb="FFCBD5E1"/></right>'
            . '<top style="thin"><color rgb="FFCBD5E1"/></top>'
            . '<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="6">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }
}
