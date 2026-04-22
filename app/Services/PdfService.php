<?php

namespace App\Services;

// app/Services/PdfService.php

use App\Models\Letter;
use App\Models\LetterTemplate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class PdfService
{
    /**
     * Generate PDF from HTML string and save to disk.
     * Returns the storage path.
     */
    public function generateFromHtml(
        string $html,
        string $storagePath,
        ?LetterTemplate $template = null
    ): string {
        $pageSize    = $template?->page_size ?? 'A4';
        $orientation = $template?->orientation ?? 'portrait';

        $wrappedHtml = $this->wrapHtmlForPdf($html, $template);

        $pdf = Pdf::loadHTML($wrappedHtml)
            ->setPaper(strtolower($pageSize), $orientation)
            ->setOptions([
                'defaultFont'        => $template?->font_family ?? 'DejaVu Sans',
                'isRemoteEnabled'    => false,
                'isPhpEnabled'       => false,
                'dpi'                => 150,
                'defaultMediaType'   => 'print',
                'isFontSubsettingEnabled' => true,
            ]);

        $content = $pdf->output();

        // Ensure directory exists
        $dir = dirname($storagePath);
        if (!Storage::disk('local')->exists($dir)) {
            Storage::disk('local')->makeDirectory($dir);
        }

        Storage::disk('local')->put($storagePath, $content);

        return $storagePath;
    }

    /**
     * Stream PDF directly to browser.
     */
    public function streamLetter(Letter $letter): \Illuminate\Http\Response
    {
        if ($letter->hasPdf()) {
            $content = Storage::disk($letter->pdf_disk)->get($letter->pdf_path);
            $filename = basename($letter->pdf_path);

            return response($content, 200, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => "inline; filename=\"{$filename}\"",
            ]);
        }

        // Generate on-the-fly if no stored PDF
        $html     = $letter->final_html ?? $letter->html_content;
        $wrapped  = $this->wrapHtmlForPdf($html, $letter->template);
        $pdf      = Pdf::loadHTML($wrapped)->setPaper('A4');
        $filename = "letter-{$letter->reference_number}.pdf";

        return $pdf->stream($filename);
    }

    /**
     * Download PDF.
     */
    public function downloadLetter(Letter $letter): \Symfony\Component\HttpFoundation\StreamedResponse|\Illuminate\Http\Response
    {
        if ($letter->hasPdf()) {
            return Storage::disk($letter->pdf_disk)->download(
                $letter->pdf_path,
                "ConfirmationLetter_{$letter->employee->full_name}_{$letter->reference_number}.pdf"
            );
        }

        $html    = $letter->final_html ?? $letter->html_content;
        $wrapped = $this->wrapHtmlForPdf($html, $letter->template);
        $pdf     = Pdf::loadHTML($wrapped)->setPaper('A4');

        return $pdf->download("ConfirmationLetter_{$letter->reference_number}.pdf");
    }

    // ──────────────────────────────────────────────────────────────
    // PRIVATE HELPERS
    // ──────────────────────────────────────────────────────────────

    protected function wrapHtmlForPdf(string $body, ?LetterTemplate $template = null): string
    {
        $fontFamily  = $template?->font_family ?? 'DejaVu Sans';
        $fontSize    = $template?->font_size ?? '12';
        $lineHeight  = $template?->line_height ?? '1.6';
        $margins     = $template?->margins ?? ['top' => 25, 'right' => 25, 'bottom' => 25, 'left' => 25];

        $mt = $margins['top']    ?? 25;
        $mr = $margins['right']  ?? 25;
        $mb = $margins['bottom'] ?? 25;
        $ml = $margins['left']   ?? 25;

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        @page {
            margin: {$mt}mm {$mr}mm {$mb}mm {$ml}mm;
        }
        * { box-sizing: border-box; }
        body {
            font-family: '{$fontFamily}', sans-serif;
            font-size: {$fontSize}pt;
            line-height: {$lineHeight};
            color: #1a1a1a;
            margin: 0;
            padding: 0;
        }
        h1 { font-size: 1.4em; }
        h2 { font-size: 1.2em; }
        h3 { font-size: 1.1em; }
        p  { margin: 0 0 0.75em 0; }
        table { width: 100%; border-collapse: collapse; }
        .signature-block img { max-width: 200px; max-height: 80px; }
        .letter-header { margin-bottom: 24pt; }
        .letter-body   { margin-bottom: 24pt; }
        .letter-footer { margin-top: 24pt; }
        .text-center   { text-align: center; }
        .text-right    { text-align: right; }
        .fw-bold       { font-weight: bold; }
        .underline     { text-decoration: underline; }
    </style>
</head>
<body>
{$body}
</body>
</html>
HTML;
    }
}