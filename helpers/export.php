<?php
declare(strict_types=1);

/**
 * Generator ekspor PDF & Excel (.xlsx) murni PHP tanpa dependensi eksternal maupun ext-zip.
 * Mendukung laporan multi-halaman PDF 1.4 dan workbook OpenXML .xlsx asli.
 */

final class SimplePdfWriter
{
    private const PAGE_WIDTH = 841.89;  // A4 Landscape width (pt)
    private const PAGE_HEIGHT = 595.28; // A4 Landscape height (pt)
    private const MARGIN_X = 34.0;
    private const MARGIN_TOP = 36.0;
    private const MARGIN_BOTTOM = 36.0;

    /**
     * Menghasilkan dan mengunduh file PDF laporan.
     *
     * @param array<int, array{label: string, width: float, align?: string}> $columns
     * @param array<int, array<int, string>> $rows
     * @param array<string, string> $meta
     */
    public static function downloadTableReport(
        string $filename,
        string $title,
        string $subtitle,
        array $columns,
        array $rows,
        array $meta = []
    ): never {
        $binary = self::buildPdfBinary($title, $subtitle, $columns, $rows, $meta);
        if (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $filename) . '"');
        header('Content-Length: ' . strlen($binary));
        header('Cache-Control: private, max-age=0, must-revalidate');
        echo $binary;
        exit;
    }

    /**
     * @param array<int, array{label: string, width: float, align?: string}> $columns
     * @param array<int, array<int, string>> $rows
     * @param array<string, string> $meta
     */
    public static function buildPdfBinary(
        string $title,
        string $subtitle,
        array $columns,
        array $rows,
        array $meta = []
    ): string {
        $usableWidth = self::PAGE_WIDTH - (2 * self::MARGIN_X);

        // Normalisasi lebar kolom agar tepat selebar area konten
        $sumWidth = 0.0;
        foreach ($columns as $col) {
            $sumWidth += (float) $col['width'];
        }
        $scale = $sumWidth > 0 ? ($usableWidth / $sumWidth) : 1.0;
        $normCols = [];
        foreach ($columns as $col) {
            $normCols[] = [
                'label' => $col['label'],
                'width' => (float) $col['width'] * $scale,
                'align' => $col['align'] ?? 'L',
            ];
        }

        $pages = [];
        $currentStream = '';
        $y = self::PAGE_HEIGHT - self::MARGIN_TOP;

        $startHeader = static function (bool $isFirstPage) use (&$currentStream, &$y, $title, $subtitle, $meta, $usableWidth, $normCols): void {
            $currentStream = '';
            $y = self::PAGE_HEIGHT - self::MARGIN_TOP;

            // Banner atas Navy (#0f172a -> 0.059 0.090 0.165)
            $bannerH = $isFirstPage ? 52.0 : 34.0;
            $currentStream .= sprintf("0.059 0.090 0.165 rg %.2F %.2F %.2F %.2F re f\n", self::MARGIN_X, $y - $bannerH, $usableWidth, $bannerH);
            $currentStream .= sprintf("1 1 1 rg BT /F2 13 Tf %.2F %.2F Td (%s) Tj ET\n", self::MARGIN_X + 12, $y - 21, self::escapeText($title));
            if ($isFirstPage) {
                $currentStream .= sprintf("0.82 0.87 0.96 rg BT /F1 8.5 Tf %.2F %.2F Td (%s) Tj ET\n", self::MARGIN_X + 12, $y - 36, self::escapeText($subtitle));
            }
            $y -= ($bannerH + 10.0);

            if ($isFirstPage && $meta !== []) {
                $metaParts = [];
                foreach ($meta as $k => $v) {
                    $metaParts[] = $k . ': ' . $v;
                }
                $metaLine = implode('   |   ', $metaParts);
                $lines = self::wrapText($metaLine, $usableWidth - 16, 8.0);
                $boxH = max(20.0, count($lines) * 11.0 + 8.0);
                $currentStream .= sprintf("0.945 0.961 0.980 rg %.2F %.2F %.2F %.2F re f\n", self::MARGIN_X, $y - $boxH, $usableWidth, $boxH);
                $currentStream .= "0.20 0.25 0.33 rg\n";
                $ty = $y - 13.0;
                foreach ($lines as $ml) {
                    $currentStream .= sprintf("BT /F1 8 Tf %.2F %.2F Td (%s) Tj ET\n", self::MARGIN_X + 8, $ty, self::escapeText($ml));
                    $ty -= 11.0;
                }
                $y -= ($boxH + 10.0);
            }

            // Header Tabel (#1e3a8a)
            $hdrH = 22.0;
            $currentStream .= sprintf("0.118 0.227 0.541 rg %.2F %.2F %.2F %.2F re f\n", self::MARGIN_X, $y - $hdrH, $usableWidth, $hdrH);
            $x = self::MARGIN_X;
            $currentStream .= "1 1 1 rg\n";
            foreach ($normCols as $col) {
                $label = self::truncateText($col['label'], $col['width'] - 8, 8.5);
                $tx = $col['align'] === 'R'
                    ? ($x + $col['width'] - 5 - self::estimateTextWidth($label, 8.5))
                    : ($x + 5);
                $currentStream .= sprintf("BT /F2 8.5 Tf %.2F %.2F Td (%s) Tj ET\n", max($x + 4, $tx), $y - 14.5, self::escapeText($label));
                $x += $col['width'];
            }
            $y -= $hdrH;
        };

        $startHeader(true);

        if ($rows === []) {
            $rowH = 26.0;
            $currentStream .= sprintf("0.98 0.98 0.99 rg %.2F %.2F %.2F %.2F re f\n", self::MARGIN_X, $y - $rowH, $usableWidth, $rowH);
            $currentStream .= sprintf("0.40 0.45 0.52 rg BT /F1 9 Tf %.2F %.2F Td (%s) Tj ET\n", self::MARGIN_X + 12, $y - 16, self::escapeText('Tidak ada data untuk filter laporan yang dipilih.'));
            $pages[] = $currentStream;
        } else {
            foreach ($rows as $rowIndex => $row) {
                $wrappedCols = [];
                $maxLines = 1;
                foreach ($normCols as $ci => $col) {
                    $val = (string) ($row[$ci] ?? '-');
                    $lines = self::wrapText($val, $col['width'] - 10, 8.0);
                    $wrappedCols[$ci] = $lines;
                    $maxLines = max($maxLines, count($lines));
                }

                $rowH = max(19.0, ($maxLines * 10.5) + 7.0);
                if (($y - $rowH) < (self::MARGIN_BOTTOM + 18.0)) {
                    $pages[] = $currentStream;
                    $startHeader(false);
                }

                // Zebra striping
                if ($rowIndex % 2 === 1) {
                    $currentStream .= sprintf("0.969 0.976 0.988 rg %.2F %.2F %.2F %.2F re f\n", self::MARGIN_X, $y - $rowH, $usableWidth, $rowH);
                } else {
                    $currentStream .= sprintf("1 1 1 rg %.2F %.2F %.2F %.2F re f\n", self::MARGIN_X, $y - $rowH, $usableWidth, $rowH);
                }
                // Garis pemisah tipis
                $currentStream .= sprintf("0.88 0.90 0.94 RG 0.5 w %.2F %.2F m %.2F %.2F l S\n", self::MARGIN_X, $y - $rowH, self::MARGIN_X + $usableWidth, $y - $rowH);

                $x = self::MARGIN_X;
                $currentStream .= "0.09 0.12 0.18 rg\n";
                foreach ($normCols as $ci => $col) {
                    $lines = $wrappedCols[$ci];
                    $ty = $y - 12.5;
                    foreach ($lines as $lineText) {
                        $tx = $col['align'] === 'R'
                            ? ($x + $col['width'] - 5 - self::estimateTextWidth($lineText, 8.0))
                            : ($x + 5);
                        $currentStream .= sprintf("BT /F1 8 Tf %.2F %.2F Td (%s) Tj ET\n", max($x + 4, $tx), $ty, self::escapeText($lineText));
                        $ty -= 10.5;
                    }
                    $x += $col['width'];
                }
                $y -= $rowH;
            }
            $pages[] = $currentStream;
        }

        // Tambahkan footer halaman
        $totalPages = count($pages);
        $printedAt = date('d/m/Y H:i') . ' WIB';
        foreach ($pages as $idx => &$pageStream) {
            $pageNum = $idx + 1;
            $footerY = 18.0;
            $pageStream .= sprintf("0.82 0.85 0.90 RG 0.5 w %.2F %.2F m %.2F %.2F l S\n", self::MARGIN_X, $footerY + 10, self::MARGIN_X + $usableWidth, $footerY + 10);
            $pageStream .= sprintf("0.42 0.47 0.55 rg BT /F1 7.5 Tf %.2F %.2F Td (%s) Tj ET\n", self::MARGIN_X, $footerY, self::escapeText(APP_SHORT_NAME . ' - Dicetak: ' . $printedAt));
            $pageLabel = 'Halaman ' . $pageNum . ' dari ' . $totalPages;
            $px = self::MARGIN_X + $usableWidth - self::estimateTextWidth($pageLabel, 7.5);
            $pageStream .= sprintf("BT /F1 7.5 Tf %.2F %.2F Td (%s) Tj ET\n", $px, $footerY, self::escapeText($pageLabel));
        }
        unset($pageStream);

        // Rakit objek PDF 1.4
        $objects = [];
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";

        $pageObjIds = [];
        $nextId = 5;
        foreach ($pages as $stream) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $len = strlen($stream);
            $objects[$contentId] = "<< /Length {$len} >>\nstream\n{$stream}endstream";
            $objects[$pageId] = sprintf(
                "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>",
                self::PAGE_WIDTH,
                self::PAGE_HEIGHT,
                $contentId
            );
            $pageObjIds[] = $pageId;
        }

        $kids = implode(' ', array_map(static fn(int $id): string => $id . ' 0 R', $pageObjIds));
        $objects[2] = "<< /Type /Pages /Kids [{$kids}] /Count " . count($pageObjIds) . " >>";
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $maxId = max(array_keys($objects));
        $pdf .= "xref\n0 " . ($maxId + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $maxId; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }
        $pdf .= "trailer\n<< /Size " . ($maxId + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }

    private static function escapeText(string $text): string
    {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($converted === false) {
            $converted = preg_replace('/[^\x20-\x7E]/', '?', $text) ?? '';
        }
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $converted);
    }

    private static function estimateTextWidth(string $text, float $fontSize): float
    {
        return mb_strlen($text, 'UTF-8') * ($fontSize * 0.49);
    }

    private static function truncateText(string $text, float $maxWidth, float $fontSize): string
    {
        if (self::estimateTextWidth($text, $fontSize) <= $maxWidth) {
            return $text;
        }
        $maxChars = max(3, (int) floor($maxWidth / ($fontSize * 0.50)) - 2);
        return mb_substr($text, 0, $maxChars, 'UTF-8') . '..';
    }

    /**
     * @return array<int, string>
     */
    private static function wrapText(string $text, float $maxWidth, float $fontSize): array
    {
        $clean = trim(preg_replace('/\s+/', ' ', $text) ?? '');
        if ($clean === '') {
            return ['-'];
        }
        $maxChars = max(6, (int) floor($maxWidth / ($fontSize * 0.49)));
        $words = explode(' ', $clean);
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            if (mb_strlen($word, 'UTF-8') > $maxChars) {
                if ($current !== '') {
                    $lines[] = $current;
                    $current = '';
                }
                while (mb_strlen($word, 'UTF-8') > $maxChars) {
                    $lines[] = mb_substr($word, 0, $maxChars, 'UTF-8');
                    $word = mb_substr($word, $maxChars, null, 'UTF-8');
                }
                $current = $word;
                continue;
            }
            $candidate = $current === '' ? $word : ($current . ' ' . $word);
            if (mb_strlen($candidate, 'UTF-8') <= $maxChars) {
                $current = $candidate;
            } else {
                $lines[] = $current;
                $current = $word;
            }
        }
        if ($current !== '') {
            $lines[] = $current;
        }
        return $lines;
    }
}

final class SimpleXlsxWriter
{
    /**
     * Menghasilkan dan mengunduh workbook Excel (.xlsx) asli tanpa memerlukan ext-zip.
     *
     * @param array<int, string> $headers
     * @param array<int, array<int, string|int|float>> $rows
     */
    public static function download(string $filename, string $sheetTitle, array $headers, array $rows): never
    {
        $binary = self::buildXlsxBinary($sheetTitle, $headers, $rows);
        if (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $filename) . '"');
        header('Content-Length: ' . strlen($binary));
        header('Cache-Control: private, max-age=0, must-revalidate');
        echo $binary;
        exit;
    }

    /**
     * @param array<int, string> $headers
     * @param array<int, array<int, string|int|float>> $rows
     */
    public static function buildXlsxBinary(string $sheetTitle, array $headers, array $rows): string
    {
        $safeTitle = preg_replace('/[\\\\\/\?\*\[\]:]/', '', mb_substr($sheetTitle, 0, 31, 'UTF-8')) ?: 'Laporan';

        // Hitung lebar kolom otomatis
        $widths = [];
        foreach ($headers as $ci => $h) {
            $widths[$ci] = max(12, mb_strlen((string) $h, 'UTF-8') + 4);
        }
        foreach ($rows as $r) {
            foreach ($r as $ci => $val) {
                $len = mb_strlen((string) $val, 'UTF-8') + 3;
                $widths[$ci] = min(48, max($widths[$ci] ?? 12, $len));
            }
        }

        $colsXml = '<cols>';
        foreach ($widths as $ci => $w) {
            $idx = $ci + 1;
            $colsXml .= '<col min="' . $idx . '" max="' . $idx . '" width="' . number_format((float) $w, 2, '.', '') . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $sheetRows = [];
        $rowNum = 1;

        // Baris Judul
        $sheetRows[] = '<row r="1" ht="24" customHeight="1"><c r="A1" t="inlineStr" s="2"><is><t>' . self::xmlEscape($sheetTitle) . '</t></is></c></row>';
        $rowNum = 2;
        $sheetRows[] = '<row r="2"><c r="A2" t="inlineStr" s="3"><is><t>' . self::xmlEscape('Diekspor: ' . date('d/m/Y H:i') . ' WIB') . '</t></is></c></row>';
        $rowNum = 4;

        // Header Tabel
        $hdrCells = '';
        foreach ($headers as $ci => $h) {
            $ref = self::colLetter($ci) . $rowNum;
            $hdrCells .= '<c r="' . $ref . '" t="inlineStr" s="1"><is><t>' . self::xmlEscape((string) $h) . '</t></is></c>';
        }
        $sheetRows[] = '<row r="' . $rowNum . '" ht="22" customHeight="1">' . $hdrCells . '</row>';
        $rowNum++;

        foreach ($rows as $r) {
            $cells = '';
            foreach ($headers as $ci => $_) {
                $val = $r[$ci] ?? '';
                $ref = self::colLetter($ci) . $rowNum;
                if (is_int($val) || is_float($val)) {
                    $cells .= '<c r="' . $ref . '" s="4"><v>' . $val . '</v></c>';
                } else {
                    $cells .= '<c r="' . $ref . '" t="inlineStr" s="4"><is><t>' . self::xmlEscape((string) $val) . '</t></is></c>';
                }
            }
            $sheetRows[] = '<row r="' . $rowNum . '">' . $cells . '</row>';
            $rowNum++;
        }

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $colsXml
            . '<sheetData>' . implode('', $sheetRows) . '</sheetData>'
            . '</worksheet>';

        $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="4">'
            . '<font><sz val="10"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="13"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '<font><i/><sz val="9"/><color rgb="FF64748B"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1E3A8A"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFE2E8F0"/></left><right style="thin"><color rgb="FFE2E8F0"/></right><top style="thin"><color rgb="FFE2E8F0"/></top><bottom style="thin"><color rgb="FFE2E8F0"/></bottom></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="5">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>'
            . '</cellXfs>'
            . '</styleSheet>';

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';

        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . self::xmlEscape($safeTitle) . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';

        $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';

        $files = [
            '[Content_Types].xml' => $contentTypes,
            '_rels/.rels' => $rels,
            'xl/workbook.xml' => $workbook,
            'xl/_rels/workbook.xml.rels' => $wbRels,
            'xl/styles.xml' => $stylesXml,
            'xl/worksheets/sheet1.xml' => $sheetXml,
        ];

        return self::buildZipArchive($files);
    }

    private static function colLetter(int $index): string
    {
        $letter = '';
        $i = $index;
        while ($i >= 0) {
            $letter = chr(65 + ($i % 26)) . $letter;
            $i = intdiv($i, 26) - 1;
        }
        return $letter;
    }

    private static function xmlEscape(string $value): string
    {
        $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? '';
        return htmlspecialchars($cleaned, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /**
     * Merakit arsip ZIP standar (DEFLATE bila tersedia via zlib, atau STORE) murni PHP.
     *
     * @param array<string, string> $files
     */
    private static function buildZipArchive(array $files): string
    {
        $data = '';
        $centralDir = '';
        $offset = 0;
        $count = 0;

        foreach ($files as $name => $content) {
            $uncompSize = strlen($content);
            $crc = crc32($content);
            if (function_exists('gzdeflate')) {
                $compData = gzdeflate($content, 6);
                $method = 8; // DEFLATE
            } else {
                $compData = $content;
                $method = 0; // STORE
            }
            $compSize = strlen($compData);
            $nameLen = strlen($name);

            // Local file header
            $localHeader = pack('VvvvvvVVVvv', 0x04034b50, 20, 0, $method, 0, 0, $crc, $compSize, $uncompSize, $nameLen, 0)
                . $name;
            $data .= $localHeader . $compData;

            // Central directory header
            $centralDir .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, $method, 0, 0, $crc, $compSize, $uncompSize, $nameLen, 0, 0, 0, 0, 0, $offset)
                . $name;

            $offset += strlen($localHeader) + $compSize;
            $count++;
        }

        $eocd = pack('VvvvvVVv', 0x06054b50, 0, 0, $count, $count, strlen($centralDir), $offset, 0);
        return $data . $centralDir . $eocd;
    }
}
