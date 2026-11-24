<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Pure-PHP PDF 1.4 document generator using built-in Type1 Helvetica fonts.
 * Supports multi-page layouts, automatic page breaks, wrapped table cells,
 * repeating table headers, KPI summary boxes, and AIWise branding.
 */
class PdfBuilder
{
    private float $pageWidth;
    private float $pageHeight;
    private float $marginLeft = 36.0;
    private float $marginRight = 36.0;
    private float $marginTop = 36.0;
    private float $marginBottom = 42.0;

    /** @var string[] */
    private array $pages = [];
    private string $currentStream = '';
    private float $cursorY = 0.0;

    private string $title;
    private string $subtitle;
    private string $institution;
    private string $generatedMeta;

    public function __construct(
        string $title,
        string $subtitle = '',
        string $institution = 'CARD MRI Development Institute (CMDI), Bay 2 Campus',
        string $generatedMeta = '',
        bool $landscape = true
    ) {
        $this->pageWidth = $landscape ? 841.89 : 595.28;
        $this->pageHeight = $landscape ? 595.28 : 841.89;
        $this->title = $title;
        $this->subtitle = $subtitle;
        $this->institution = $institution;
        $this->generatedMeta = $generatedMeta !== '' ? $generatedMeta : ('Generated: ' . date('Y-m-d H:i'));

        $this->startNewPage(true);
    }

    private function contentWidth(): float
    {
        return $this->pageWidth - $this->marginLeft - $this->marginRight;
    }

    private function startNewPage(bool $isFirstPage = false): void
    {
        if ($this->currentStream !== '') {
            $this->pages[] = $this->currentStream;
        }
        $this->currentStream = '';
        $this->cursorY = $this->pageHeight - $this->marginTop;

        if ($isFirstPage) {
            $this->drawBrandHeader();
        } else {
            $this->drawContinuationHeader();
        }
    }

    private function drawBrandHeader(): void
    {
        $w = $this->contentWidth();
        $x = $this->marginLeft;
        $topY = $this->cursorY;
        $bannerH = 56.0;

        // Primary blue banner (#2563EB)
        $this->fillRect($x, $topY - $bannerH, $w, $bannerH, 0.145, 0.388, 0.922);
        // Orange accent bar (#F97316)
        $this->fillRect($x, $topY - $bannerH - 4.0, $w, 4.0, 0.976, 0.451, 0.086);

        $this->text($x + 14, $topY - 22, 'AIWise — ' . $this->title, 15, true, 1.0, 1.0, 1.0);
        $this->text($x + 14, $topY - 38, $this->institution, 9.5, false, 0.859, 0.918, 0.996);

        $metaWidth = $this->measureText($this->generatedMeta, 8.5, false);
        $this->text($x + $w - $metaWidth - 12, $topY - 22, $this->generatedMeta, 8.5, false, 1.0, 1.0, 1.0);
        if ($this->subtitle !== '') {
            $subWidth = $this->measureText($this->subtitle, 8.5, false);
            $this->text($x + $w - $subWidth - 12, $topY - 38, $this->subtitle, 8.5, false, 0.996, 0.843, 0.667);
        }

        $this->cursorY = $topY - $bannerH - 18.0;
    }

    private function drawContinuationHeader(): void
    {
        $x = $this->marginLeft;
        $w = $this->contentWidth();
        $y = $this->cursorY;

        $this->text($x, $y - 10, 'AIWise — ' . $this->title, 9.5, true, 0.114, 0.306, 0.847);
        $metaW = $this->measureText($this->generatedMeta, 8.5, false);
        $this->text($x + $w - $metaW, $y - 10, $this->generatedMeta, 8.5, false, 0.392, 0.455, 0.545);
        $this->drawLine($x, $y - 16, $x + $w, $y - 16, 0.886, 0.910, 0.941, 0.75);
        $this->cursorY = $y - 28.0;
    }

    /**
     * @param array<int, array{label: string, value: string}> $cards
     */
    public function addSummaryCards(array $cards): void
    {
        if ($cards === []) {
            return;
        }
        $this->ensureSpace(52.0);
        $count = count($cards);
        $gap = 10.0;
        $cardW = ($this->contentWidth() - $gap * ($count - 1)) / $count;
        $cardH = 42.0;
        $y = $this->cursorY;

        foreach ($cards as $idx => $card) {
            $cx = $this->marginLeft + $idx * ($cardW + $gap);
            $this->fillRect($cx, $y - $cardH, $cardW, $cardH, 0.973, 0.980, 0.988);
            $this->strokeRect($cx, $y - $cardH, $cardW, $cardH, 0.886, 0.910, 0.941, 0.75);
            $this->text($cx + 10, $y - 14, strtoupper((string) $card['label']), 7.5, true, 0.392, 0.455, 0.545);
            $this->text($cx + 10, $y - 32, (string) $card['value'], 13, true, 0.059, 0.090, 0.165);
        }

        $this->cursorY = $y - $cardH - 14.0;
    }

    public function addSectionTitle(string $title): void
    {
        $this->ensureSpace(26.0);
        $this->text($this->marginLeft, $this->cursorY - 12, $title, 11.5, true, 0.114, 0.306, 0.847);
        $this->drawLine(
            $this->marginLeft,
            $this->cursorY - 17,
            $this->marginLeft + $this->contentWidth(),
            $this->cursorY - 17,
            0.886,
            0.910,
            0.941,
            0.75
        );
        $this->cursorY -= 26.0;
    }

    public function addParagraph(string $text): void
    {
        $lines = $this->wrapText($text, $this->contentWidth(), 9.5, false);
        foreach ($lines as $line) {
            $this->ensureSpace(14.0);
            $this->text($this->marginLeft, $this->cursorY - 10, $line, 9.5, false, 0.200, 0.255, 0.333);
            $this->cursorY -= 13.5;
        }
        $this->cursorY -= 4.0;
    }

    /**
     * Render a multi-column data table with automatic wrapping and header repetition on page breaks.
     *
     * @param string[] $headers
     * @param array<int, string[]> $rows
     * @param float[] $weightRatios Relative width weights summing to ~1.0
     */
    public function addTable(array $headers, array $rows, array $weightRatios = []): void
    {
        $colCount = count($headers);
        if ($colCount === 0) {
            return;
        }

        $totalW = $this->contentWidth();
        if (count($weightRatios) !== $colCount) {
            $weightRatios = array_fill(0, $colCount, 1.0 / $colCount);
        }
        $sumWeight = array_sum($weightRatios) ?: 1.0;
        $colWidths = array_map(static fn (float $r): float => ($r / $sumWeight) * $totalW, $weightRatios);

        $padX = 6.0;
        $lineHeight = 11.5;
        $headerH = 22.0;

        $drawHeader = function () use ($headers, $colWidths, $padX, $headerH, $totalW): void {
            $this->ensureSpace($headerH + 18.0);
            $y = $this->cursorY;
            $this->fillRect($this->marginLeft, $y - $headerH, $totalW, $headerH, 0.937, 0.965, 1.0);
            $this->strokeRect($this->marginLeft, $y - $headerH, $totalW, $headerH, 0.796, 0.835, 0.882, 0.65);

            $cx = $this->marginLeft;
            foreach ($headers as $i => $hText) {
                $this->text($cx + $padX, $y - 14.5, $hText, 8.5, true, 0.114, 0.306, 0.847);
                $cx += $colWidths[$i];
                if ($i < count($headers) - 1) {
                    $this->drawLine($cx, $y, $cx, $y - $headerH, 0.796, 0.835, 0.882, 0.5);
                }
            }
            $this->cursorY = $y - $headerH;
        };

        $drawHeader();

        if ($rows === []) {
            $this->ensureSpace(24.0);
            $y = $this->cursorY;
            $this->strokeRect($this->marginLeft, $y - 22.0, $totalW, 22.0, 0.886, 0.910, 0.941, 0.5);
            $this->text($this->marginLeft + $padX, $y - 14.5, 'No records found matching the selected report criteria.', 8.5, false, 0.392, 0.455, 0.545);
            $this->cursorY = $y - 28.0;
            return;
        }

        foreach ($rows as $rowIdx => $row) {
            $wrappedCells = [];
            $maxLines = 1;
            foreach ($colWidths as $i => $cw) {
                $cellText = (string) ($row[$i] ?? '');
                $lines = $this->wrapText($cellText, max(20.0, $cw - 2 * $padX), 8.5, false);
                if ($lines === []) {
                    $lines = [''];
                }
                $wrappedCells[$i] = $lines;
                $maxLines = max($maxLines, count($lines));
            }

            $rowH = max(19.0, $maxLines * $lineHeight + 8.0);
            if ($this->cursorY - $rowH < $this->marginBottom) {
                $this->startNewPage(false);
                $drawHeader();
            }

            $y = $this->cursorY;
            if ($rowIdx % 2 === 1) {
                $this->fillRect($this->marginLeft, $y - $rowH, $totalW, $rowH, 0.973, 0.980, 0.988);
            }
            $this->strokeRect($this->marginLeft, $y - $rowH, $totalW, $rowH, 0.886, 0.910, 0.941, 0.5);

            $cx = $this->marginLeft;
            foreach ($colWidths as $i => $cw) {
                $ty = $y - 12.5;
                foreach ($wrappedCells[$i] as $line) {
                    $this->text($cx + $padX, $ty, $line, 8.5, false, 0.059, 0.090, 0.165);
                    $ty -= $lineHeight;
                }
                $cx += $cw;
                if ($i < count($colWidths) - 1) {
                    $this->drawLine($cx, $y, $cx, $y - $rowH, 0.886, 0.910, 0.941, 0.45);
                }
            }

            $this->cursorY = $y - $rowH;
        }

        $this->cursorY -= 12.0;
    }

    private function ensureSpace(float $heightNeeded): void
    {
        if ($this->cursorY - $heightNeeded < $this->marginBottom) {
            $this->startNewPage(false);
        }
    }

    public function output(): string
    {
        if ($this->currentStream !== '') {
            $this->pages[] = $this->currentStream;
            $this->currentStream = '';
        }

        $totalPages = count($this->pages);
        foreach ($this->pages as $idx => &$stream) {
            $pageNum = $idx + 1;
            $footerLeft = 'AIWise: AI Literacy and Responsible Use Learning Hub  |  Learn. Verify. Think.';
            $footerRight = "Page $pageNum of $totalPages";
            $rightW = $this->measureText($footerRight, 8.0, false);

            $footerOps = sprintf(
                "0.886 0.910 0.941 RG 0.6 w %.2F %.2F m %.2F %.2F l S\n",
                $this->marginLeft,
                $this->marginBottom - 10.0,
                $this->pageWidth - $this->marginRight,
                $this->marginBottom - 10.0
            );
            $footerOps .= $this->buildTextOp($this->marginLeft, $this->marginBottom - 22.0, $footerLeft, 8.0, false, 0.392, 0.455, 0.545);
            $footerOps .= $this->buildTextOp($this->pageWidth - $this->marginRight - $rightW, $this->marginBottom - 22.0, $footerRight, 8.0, false, 0.392, 0.455, 0.545);
            $stream .= $footerOps;
        }
        unset($stream);

        return $this->compilePdf();
    }

    private function compilePdf(): string
    {
        $objects = [];
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";

        $pageRefs = [];
        $nextId = 5;

        foreach ($this->pages as $streamContent) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $compressed = gzcompress($streamContent, 6);
            if ($compressed !== false) {
                $objects[$contentId] = "<< /Length " . strlen($compressed) . " /Filter /FlateDecode >>\nstream\n" . $compressed . "\nendstream";
            } else {
                $objects[$contentId] = "<< /Length " . strlen($streamContent) . " >>\nstream\n" . $streamContent . "\nendstream";
            }
            $objects[$pageId] = sprintf(
                "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>",
                $this->pageWidth,
                $this->pageHeight,
                $contentId
            );
            $pageRefs[] = "$pageId 0 R";
        }

        $objects[2] = "<< /Type /Pages /Kids [" . implode(' ', $pageRefs) . "] /Count " . count($pageRefs) . " >>";
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "$id 0 obj\n$body\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $maxId = max(array_keys($objects));
        $pdf .= "xref\n0 " . ($maxId + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $maxId; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }

        $pdf .= "trailer\n<< /Size " . ($maxId + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n$xrefOffset\n%%EOF\n";
        return $pdf;
    }

    private function text(float $x, float $y, string $text, float $size, bool $bold, float $r, float $g, float $b): void
    {
        $this->currentStream .= $this->buildTextOp($x, $y, $text, $size, $bold, $r, $g, $b);
    }

    private function buildTextOp(float $x, float $y, string $text, float $size, bool $bold, float $r, float $g, float $b): string
    {
        $font = $bold ? '/F2' : '/F1';
        $encoded = $this->encodePdfText($text);
        return sprintf("BT %s %.2F Tf %.3F %.3F %.3F rg 1 0 0 1 %.2F %.2F Tm (%s) Tj ET\n", $font, $size, $r, $g, $b, $x, $y, $encoded);
    }

    private function fillRect(float $x, float $y, float $w, float $h, float $r, float $g, float $b): void
    {
        $this->currentStream .= sprintf("%.3F %.3F %.3F rg %.2F %.2F %.2F %.2F re f\n", $r, $g, $b, $x, $y, $w, $h);
    }

    private function strokeRect(float $x, float $y, float $w, float $h, float $r, float $g, float $b, float $lineW = 0.75): void
    {
        $this->currentStream .= sprintf("%.3F %.3F %.3F RG %.2F w %.2F %.2F %.2F %.2F re S\n", $r, $g, $b, $lineW, $x, $y, $w, $h);
    }

    private function drawLine(float $x1, float $y1, float $x2, float $y2, float $r, float $g, float $b, float $lineW = 0.75): void
    {
        $this->currentStream .= sprintf("%.3F %.3F %.3F RG %.2F w %.2F %.2F m %.2F %.2F l S\n", $r, $g, $b, $lineW, $x1, $y1, $x2, $y2);
    }

    private function encodePdfText(string $text): string
    {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($converted === false) {
            $converted = preg_replace('/[^\x20-\x7E]/', ' ', $text) ?? $text;
        }
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $converted);
    }

    private function measureText(string $text, float $size, bool $bold): float
    {
        $avgFactor = $bold ? 0.56 : 0.52;
        $narrow = preg_match_all('/[ilIjtfr.,:\';|! ]/', $text);
        $wide = preg_match_all('/[MWm@%&QGOD]/', $text);
        $len = mb_strlen($text);
        $effectiveChars = max(0.0, $len - 0.35 * $narrow + 0.30 * $wide);
        return $effectiveChars * $size * $avgFactor;
    }

    /**
     * @return string[]
     */
    private function wrapText(string $text, float $maxWidth, float $size, bool $bold): array
    {
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? $text);
        if ($text === '') {
            return [];
        }

        $words = explode(' ', $text);
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : ($current . ' ' . $word);
            if ($this->measureText($candidate, $size, $bold) <= $maxWidth) {
                $current = $candidate;
                continue;
            }
            if ($current !== '') {
                $lines[] = $current;
            }
            if ($this->measureText($word, $size, $bold) <= $maxWidth) {
                $current = $word;
            } else {
                // Hard wrap long unbroken tokens
                $chunk = '';
                $chars = preg_split('//u', $word, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                foreach ($chars as $ch) {
                    if ($this->measureText($chunk . $ch, $size, $bold) > $maxWidth && $chunk !== '') {
                        $lines[] = $chunk;
                        $chunk = $ch;
                    } else {
                        $chunk .= $ch;
                    }
                }
                $current = $chunk;
            }
        }
        if ($current !== '') {
            $lines[] = $current;
        }
        return $lines;
    }
}
