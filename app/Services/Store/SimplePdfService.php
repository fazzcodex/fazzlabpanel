<?php

namespace Pterodactyl\Services\Store;

use Pterodactyl\Models\StoreOrder;

/**
 * Generator PDF satu halaman tanpa dependensi tambahan.
 */
class SimplePdfService
{
    /**
     * Hasilkan PDF A4 berisi judul dan baris-baris teks.
     *
     * @param array<int, mixed> $lines
     */
    public function render(string $title, array $lines): string
    {
        $textLines = [];
        foreach ($lines as $line) {
            $textLines[] = $this->text((string) $line);
        }

        if (count($textLines) > 52) {
            $textLines = array_slice($textLines, 0, 51);
            $textLines[] = '+ ...';
        }

        $leading = count($textLines) > 38 ? 13 : 18;
        $content = "BT\n/F1 16 Tf\n48 794 Td\n(" . $this->escape($this->text($title)) . ") Tj\nET\n";
        $content .= "BT\n/F1 12 Tf\n48 760 Td\n" . $leading . " TL\n";

        foreach ($textLines as $line) {
            if (strlen($line) > 95) {
                $line = substr($line, 0, 92) . '...';
            }

            $content .= '(' . $this->escape($line) . ") Tj\nT*\n";
        }

        $content .= "ET\n";

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . 'endstream',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $size = count($objects) + 1;
        $pdf .= "xref\n0 " . $size . "\n";
        $pdf .= "0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        $pdf .= "trailer\n<< /Size " . $size . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xrefOffset . "\n%%EOF\n";

        return $pdf;
    }

    /**
     * Nama berkas invoice yang aman untuk diunduh pengguna.
     */
    public function filename(StoreOrder $order): string
    {
        $reference = preg_replace('/[^A-Za-z0-9]/', '', (string) $order->reference);
        $code = is_string($reference) && $reference !== '' ? $reference : (string) $order->id;

        return 'invoice-FAZ-' . strtoupper(substr($code, -8)) . '.pdf';
    }

    /**
     * Karakter pengganti yang sering dipakai pada teks Indonesia.
     */
    private function text(string $value): string
    {
        $value = str_replace(
            ["\u{2014}", "\u{2013}", "\u{2019}", "\u{2018}", "\u{201C}", "\u{201D}", "\u{00A0}", "\u{2212}"],
            ['-', '-', "'", "'", '"', '"', ' ', '-'],
            $value
        );

        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        if ($ascii === false || $ascii === '') {
            $ascii = preg_replace('/[^\x20-\x7E]/', '', $value) ?? '';
        }

        return trim($ascii);
    }

    /**
     * Escape karakter khusus di dalam string literal PDF.
     */
    private function escape(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }
}
