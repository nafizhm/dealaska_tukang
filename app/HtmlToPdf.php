<?php

namespace App;

use DOMDocument;
use DOMElement;
use DOMXPath;
use FPDF;
use RuntimeException;

class HtmlToPdf
{
    /** @param list<int> $widths */
    public function render(string $html, array $widths, string $orientation = 'L'): string
    {
        $document = new DOMDocument;
        $document->loadHTML(str_replace('<br>', "\n", $html), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $pdf = new FPDF($orientation, 'mm', 'A4');
        $pdf->SetMargins(10, 10, 10);
        $pdf->SetAutoPageBreak(false);
        $pdf->SetCompression(! app()->runningUnitTests());
        $pdf->SetDrawColor(195, 210, 207);
        $pdf->SetLineWidth(0.15);
        $pdf->SetTitle($xpath->evaluate('string(//h1)'), true);
        $header = $xpath->query('//thead/tr')->item(0);
        $newPage = function () use ($pdf, $xpath, $header, $widths): void {
            $pdf->AddPage();
            $pdf->SetTextColor(22, 62, 63);
            foreach ($xpath->query('//h1 | //header/p | //body/p[1] | //div[@class="project-heading"]/*') as $line) {
                $title = $line->nodeName === 'h1';
                $pdf->SetFont('Helvetica', $title ? 'B' : '', $title ? 15 : 10);
                $pdf->MultiCell(0, $title ? 8 : 5, $this->encode($line->textContent));
            }
            $pdf->Ln(3);
            $this->row($pdf, $header, $widths, true, true);
        };
        $newPage();
        foreach ($xpath->query('//table') as $table) {
            $summary = $table->getAttribute('class') === 'recap-totals';
            $columns = $summary ? [135, 55] : $widths;
            if ($summary) {
                $pdf->Ln(4);
            }
            foreach ($xpath->query('./tbody/tr | ./tfoot/tr', $table) as $index => $row) {
                $total = $summary || $row->parentNode->nodeName === 'tfoot' || $row->getAttribute('class') === 'total';
                if (! $this->row($pdf, $row, $columns, $total, $index % 2 === 1)) {
                    $newPage();
                    if (! $this->row($pdf, $row, $columns, $total, false)) {
                        throw new RuntimeException('Baris laporan melebihi tinggi halaman.');
                    }
                }
            }
        }
        foreach ($xpath->query('//body/p[position()>1]') as $note) {
            if ($pdf->GetY() > $pdf->GetPageHeight() - 23) {
                $newPage();
            }
            $pdf->SetFont('Helvetica', 'I', 9);
            $pdf->Ln(3);
            $pdf->MultiCell(0, 5, $this->encode($note->textContent));
        }

        return $pdf->Output('S');
    }

    private function encode(string $text): string
    {
        return mb_convert_encoding(trim($text), 'Windows-1252', 'UTF-8');
    }

    /** @param list<int> $widths */
    private function row(FPDF $pdf, DOMElement $row, array $widths, bool $bold, bool $stripe): bool
    {
        $header = $row->parentNode->nodeName === 'thead';
        $pdf->SetFont('Helvetica', $bold ? 'B' : '', count($widths) > 7 ? 8 : 9);
        $pdf->SetFillColor(...($header ? [24, 62, 65] : ($bold ? [218, 237, 229] : ($stripe ? [243, 248, 246] : [255, 255, 255]))));
        $pdf->SetTextColor(...($header ? [255, 255, 255] : [28, 49, 54]));
        $cells = [];
        $column = 0;
        $height = 9;
        foreach ($row->childNodes as $cell) {
            if (! $cell instanceof DOMElement) {
                continue;
            }
            $span = max(1, (int) $cell->getAttribute('colspan'));
            $width = array_sum(array_slice($widths, $column, $span));
            $text = $this->encode($cell->textContent);
            $lines = [];
            foreach (explode("\n", $text) as $paragraph) {
                $line = '';
                foreach (str_split(trim($paragraph)) as $char) {
                    if ($pdf->GetStringWidth($line.$char) > $width - 5) {
                        $split = strrpos($line, ' ') ?: strlen($line);
                        $lines[] = substr($line, 0, $split);
                        $line = ltrim(substr($line, $split));
                    }
                    $line .= $char;
                }
                $lines[] = $line;
            }
            $height = max($height, count($lines) * 4 + 4);
            $money = $cell->getAttribute('class') === 'money' || (count($widths) === 7 && $column >= 2);
            $align = $money ? 'R' : (count($widths) === 12 && $column > 0 ? 'C' : 'L');
            $cells[] = [$width, $lines, $align];
            $column += $span;
        }
        $y = $pdf->GetY();
        if ($y + $height > $pdf->GetPageHeight() - 10) {
            return false;
        }
        $x = 10;
        foreach ($cells as [$width, $lines, $align]) {
            $pdf->Rect($x, $y, $width, $height, 'DF');
            $top = $y + ($height - count($lines) * 4) / 2;
            foreach ($lines as $index => $line) {
                $pdf->SetXY($x + 1, $top + $index * 4);
                $pdf->Cell($width - 2, 4, $line, 0, 0, $align);
            }
            $x += $width;
        }
        $pdf->SetY($y + $height);

        return true;
    }
}
