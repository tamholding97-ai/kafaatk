<?php

namespace App\Http\Middleware;

use Closure;
use HTMLPurifier;
use HTMLPurifier_Config;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class XSS
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array(strtolower($request->method()), ['put', 'post'])) {
            return $next($request);
        }

        $config = HTMLPurifier_Config::createDefault();

        // Allow safe HTML, images, and styling
        $config->set('HTML.Allowed', 'h1,h2,h3,h4,h5,h6,p,b,i,u,br,strong,em,a[href|title|target],ul,ol,li,img[src|alt|title|width|height|style|class],span[style|class],div[style|class],font[size|color|face]');

        // Allow data URIs in images
        $config->set('URI.AllowedSchemes', [
            'http' => true,
            'https' => true,
            'mailto' => true,
            'ftp' => true,
            'data' => true, // allow base64 images
        ]);

        // Allow inline CSS properties, including color and font-size
        $config->set('CSS.AllowedProperties', [
            'width', 'height', 'float', 'margin', 'padding',
            'color', 'background-color', 'text-align',
            'font-weight', 'font-style', 'text-decoration', 'font-size', 'font-family',
        ]);

        // Disable dangerous tags
        $config->set('HTML.SafeIframe', false);
        $config->set('HTML.SafeObject', false);
        $config->set('HTML.SafeEmbed', false);
        $config->set('Attr.EnableID', true);

        $purifier = new HTMLPurifier($config);

        $input = $request->all();

        array_walk_recursive($input, function (&$input) use ($purifier) {
            $input = $purifier->purify($input);
        });

        $request->merge($input);

        return $next($request);
    }
}
