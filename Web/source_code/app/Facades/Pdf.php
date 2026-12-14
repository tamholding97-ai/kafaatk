<?php

namespace App\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \App\Services\PdfService setOptions(array $options)
 * @method static \App\Services\PdfService setPaper($paper, $orientation = 'portrait')
 * @method static \App\Services\PdfService loadView(string $view, array $data = [])
 * @method static \App\Services\PdfService loadHTML(string $html)
 * @method static \Symfony\Component\HttpFoundation\Response download(string $filename = 'document.pdf')
 * @method static \Symfony\Component\HttpFoundation\Response stream(string $filename = 'document.pdf')
 * @method static bool save(string $path)
 * @method static string output()
 * @method static \Mpdf\Mpdf getMpdf()
 */
class Pdf extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor()
    {
        return 'pdf';
    }
}
