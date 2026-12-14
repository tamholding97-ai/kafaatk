<?php

namespace App\Services;

use Illuminate\Support\Facades\View;
use Mpdf\Mpdf;
use Mpdf\MpdfException;
use Symfony\Component\HttpFoundation\Response;

class PdfService
{
    protected Mpdf $mpdf;

    protected array $options = [];

    protected string $paper = 'a4';

    protected string $orientation = 'portrait';

    protected ?string $html = null;

    public function __construct()
    {
        $this->options = [
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => 'P',
            'margin_left' => 15,
            'margin_right' => 15,
            'margin_top' => 16,
            'margin_bottom' => 16,
            'margin_header' => 9,
            'margin_footer' => 9,
            'tempDir' => storage_path('app/temp/mpdf'),
            'default_font' => 'dejavusans', // DejaVu Sans supports Bengali and many other languages
            'default_font_size' => 10,
            'autoScriptToLang' => true, // Automatically detect script and set language
            'autoLangToFont' => true, // Automatically use appropriate font for language
        ];
    }

    /**
     * Set options for PDF generation
     */
    public function setOptions(array $options): self
    {
        $this->options = array_merge($this->options, $options);

        return $this;
    }

    /**
     * Set paper size
     */
    public function setPaper($paper, $orientation = 'portrait'): self
    {
        $this->paper = $paper;
        $this->orientation = $orientation;

        // Convert paper size to mPDF format
        if (is_array($paper)) {
            // Custom size: [width, height] in points
            $this->options['format'] = $paper;
        } else {
            // Standard size
            $this->options['format'] = strtoupper($paper);
        }

        // Convert orientation
        $this->options['orientation'] = strtoupper($orientation) === 'LANDSCAPE' ? 'L' : 'P';

        return $this;
    }

    /**
     * Load HTML from a view
     */
    public function loadView(string $view, array $data = []): self
    {
        $this->html = View::make($view, $data)->render();

        return $this;
    }

    /**
     * Load HTML string
     */
    public function loadHTML(string $html): self
    {
        $this->html = $html;

        return $this;
    }

    /**
     * Generate PDF instance
     */
    protected function generateMpdf(): Mpdf
    {
        // Ensure temp directory exists
        if (isset($this->options['tempDir']) && ! is_dir($this->options['tempDir'])) {
            mkdir($this->options['tempDir'], 0755, true);
        }

        // Remove isRemoteEnabled from options as it's not a valid mPDF option
        $mpdfOptions = $this->options;
        $isRemoteEnabled = $mpdfOptions['isRemoteEnabled'] ?? false;
        unset($mpdfOptions['isRemoteEnabled']);

        try {
            $mpdf = new Mpdf($mpdfOptions);

            // Enable remote images if specified
            if ($isRemoteEnabled) {
                $mpdf->setBasePath(public_path());
                // Allow remote images
                $mpdf->curlAllowUnsafeSslRequests = true;
            }

            if ($this->html) {
                // Process HTML to convert relative URLs to absolute for remote images
                $html = $this->processHtmlForRemoteImages($this->html, $isRemoteEnabled);

                // Ensure HTML is properly encoded for Bengali
                $html = mb_convert_encoding($html, 'UTF-8', 'UTF-8');

                // Add meta tag for proper UTF-8 handling if not present
                if (stripos($html, '<meta') === false || stripos($html, 'charset') === false) {
                    $html = '<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">'.$html;
                }

                // Write HTML with proper encoding
                $mpdf->WriteHTML($html);
            }

            return $mpdf;
        } catch (MpdfException $e) {
            throw new \Exception('PDF generation failed: '.$e->getMessage());
        }
    }

    /**
     * Process HTML to handle remote images
     */
    protected function processHtmlForRemoteImages(string $html, bool $isRemoteEnabled): string
    {
        if (! $isRemoteEnabled) {
            return $html;
        }

        // Convert relative image URLs to absolute
        $baseUrl = request()->getSchemeAndHttpHost();

        // Replace relative image src attributes
        $html = preg_replace_callback(
            '/<img([^>]*?)src=["\']([^"\']+)["\']([^>]*?)>/i',
            function ($matches) use ($baseUrl) {
                $src = $matches[2];

                // If it's already an absolute URL, leave it as is
                if (filter_var($src, FILTER_VALIDATE_URL)) {
                    return $matches[0];
                }

                // If it starts with /, make it absolute
                if (strpos($src, '/') === 0) {
                    $src = $baseUrl.$src;
                } else {
                    // Relative path, make it absolute
                    $src = $baseUrl.'/'.ltrim($src, '/');
                }

                return '<img'.$matches[1].'src="'.$src.'"'.$matches[3].'>';
            },
            $html
        );

        return $html;
    }

    /**
     * Download PDF
     */
    public function download(string $filename = 'document.pdf'): Response
    {
        $mpdf = $this->generateMpdf();

        return response()->streamDownload(function () use ($mpdf) {
            $mpdf->Output('', 'D');
        }, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * Stream PDF
     */
    public function stream(string $filename = 'document.pdf'): Response
    {
        $mpdf = $this->generateMpdf();

        return response()->stream(function () use ($mpdf) {
            $mpdf->Output('', 'I');
        }, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    /**
     * Save PDF to file
     */
    public function save(string $path): bool
    {
        $mpdf = $this->generateMpdf();
        $mpdf->Output($path, 'F');

        return file_exists($path);
    }

    /**
     * Get PDF as string
     */
    public function output(): string
    {
        $mpdf = $this->generateMpdf();

        return $mpdf->Output('', 'S');
    }

    /**
     * Get mPDF instance
     */
    public function getMpdf(): Mpdf
    {
        return $this->generateMpdf();
    }
}
