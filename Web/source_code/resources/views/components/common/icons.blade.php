@props([
    'name' => 'lock',
    'size' => '24',
    'width' => null,
    'height' => null,
    'class' => '',
    'stroke' => 'currentColor',
    'strokeWidth' => '1.5',
    'fill' => 'none',
    'title' => '',
])

@php
    $iconWidth = $width ?? $size;
    $iconHeight = $height ?? $size;

    // Define icon paths
    $icons = [
        'lock' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M17 22H7c-4 0-5-1-5-5v-2c0-4 1-5 5-5h10c4 0 5 1 5 5v2c0 4-1 5-5 5ZM6 10V8c0-3.31 1-6 6-6 4.5 0 6 2 6 5"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
                '<path d="M12 18.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],
        'trash' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M21 5.98c-3.33-.33-6.68-.5-10.02-.5-1.98 0-3.96.1-5.94.3L3 5.98M8.5 4.97l.22-1.31C8.88 2.71 9 2 10.69 2h2.62c1.69 0 1.82.75 1.97 1.67l.22 1.3M18.85 9.14l-.65 10.07C18.09 20.78 18 22 15.21 22H8.79C6 22 5.91 20.78 5.8 19.21L5.15 9.14M10.33 16.5h3.33M9.5 12.5h5"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],
        'hamburger' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '
<path d="M15 12H3" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round" />',
                '
<path d="M17 18H3" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round" />',
                '
<path d="M21 6H3" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round" />',
            ],
        ],

        'grid' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M22 8.52V3.98C22 2.57 21.36 2 19.77 2h-4.04c-1.59 0-2.23.57-2.23 1.98v4.53c0 1.42.64 1.98 2.23 1.98h4.04c1.59.01 2.23-.56 2.23-1.97ZM22 19.77v-4.04c0-1.59-.64-2.23-2.23-2.23h-4.04c-1.59 0-2.23.64-2.23 2.23v4.04c0 1.59.64 2.23 2.23 2.23h4.04c1.59 0 2.23-.64 2.23-2.23ZM10.5 8.52V3.98C10.5 2.57 9.86 2 8.27 2H4.23C2.64 2 2 2.57 2 3.98v4.53c0 1.42.64 1.98 2.23 1.98h4.04c1.59.01 2.23-.56 2.23-1.97ZM10.5 19.77v-4.04c0-1.59-.64-2.23-2.23-2.23H4.23c-1.59 0-2.23.64-2.23 2.23v4.04C2 21.36 2.64 22 4.23 22h4.04c1.59 0 2.23-.64 2.23-2.23Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'clock' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path stroke="' .
                $stroke .
                '" stroke-linecap="round" stroke-linejoin="round" stroke-miterlimit="10" stroke-width="' .
                $strokeWidth .
                '" d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10"></path>',
                '<path stroke="' .
                $stroke .
                '" stroke-linecap="round" stroke-linejoin="round" stroke-width="' .
                $strokeWidth .
                '" d="M22 2l-8.2 8.2M13 6.17V11h4.83"></path>',
            ],
        ],

        'users' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M9.16 10.87c-.1-.01-.22-.01-.33 0a4.42 4.42 0 0 1-4.27-4.43C4.56 3.99 6.54 2 9 2a4.435 4.435 0 0 1 .16 8.87ZM16.41 4c1.94 0 3.5 1.57 3.5 3.5 0 1.89-1.5 3.43-3.37 3.5a1.13 1.13 0 0 0-.26 0M4.16 14.56c-2.42 1.62-2.42 4.26 0 5.87 2.75 1.84 7.26 1.84 10.01 0 2.42-1.62 2.42-4.26 0-5.87-2.74-1.83-7.25-1.83-10.01 0ZM18.34 20c.72-.15 1.4-.44 1.96-.87 1.56-1.17 1.56-3.1 0-4.27-.55-.42-1.22-.7-1.93-.86"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'text' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="m8 16 4-9 4 9M8 12h4" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10"></path>',
            ],
        ],

        'crown' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M16.7 18.98H7.3c-.42 0-.89-.33-1.03-.73L2.13 6.67c-.59-1.66.1-2.17 1.52-1.15l3.9 2.79c.65.45 1.39.22 1.67-.51l1.76-4.69c.56-1.5 1.49-1.5 2.05 0l1.76 4.69c.28.73 1.02.96 1.66.51l3.66-2.61c1.56-1.12 2.31-.55 1.67 1.26l-4.04 11.31c-.15.38-.62.71-1.04.71ZM6.5 22h11M9.5 14h5"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'shield' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M23 15.37v2.19c0 2.44-1.78 4.74-4.2 5.41-.17.04-.35.04-.51 0A5.681 5.681 0 0 1 15.34 21c-.79-.98-1.25-2.19-1.25-3.44v-2.19c0-.42.31-.88.69-1.04l2.78-1.14c.63-.25 1.33-.25 1.96 0l1 .41 1.79.73c.38.16.69.62.69 1.04Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
                '<path
    d="m20.95 11.01-.43 2.59-1-.41c-.63-.25-1.33-.25-1.96 0l-2.78 1.14c-.38.16-.69.62-.69 1.04v2.19c0 1.25.46 2.46 1.25 3.44H6.18c-1.37 0-2.66-1.09-2.89-2.44l-1.26-7.55c-.16-.93.31-2.18 1.05-2.77l6.58-5.26c1.01-.81 2.65-.81 3.66.01l6.58 5.25c.73.59 1.21 1.84 1.05 2.77Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'chart' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M2 22h20" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path
    d="M9.75 4v18h4.5V4c0-1.1-.45-2-1.8-2h-.9c-1.35 0-1.8.9-1.8 2ZM3 10v12h4V10c0-1.1-.4-2-1.6-2h-.8C3.4 8 3 8.9 3 10ZM17 15v7h4v-7c0-1.1-.4-2-1.6-2h-.8c-1.2 0-1.6.9-1.6 2Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'heart' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M12.62 20.81c-.34.12-.9.12-1.24 0C8.48 19.82 2 15.69 2 8.69 2 5.6 4.49 3.1 7.56 3.1c1.82 0 3.43.88 4.44 2.24a5.53 5.53 0 0 1 4.44-2.24C19.51 3.1 22 5.6 22 8.69c0 7-6.48 11.13-9.38 12.12Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'bookmark' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 15c3.728 0 6.75-2.91 6.75-6.5S15.728 2 12 2 5.25 4.91 5.25 8.5 8.272 15 12 15Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path
    d="m7.52 13.52-.01 7.38c0 .9.63 1.34 1.41.97l2.68-1.27c.22-.11.59-.11.81 0l2.69 1.27c.77.36 1.41-.07 1.41-.97v-7.56"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'moon' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M2.03 12.42c.36 5.15 4.73 9.34 9.96 9.57 3.69.16 6.99-1.56 8.97-4.27.82-1.11.38-1.85-.99-1.6-.67.12-1.36.17-2.08.14C13 16.06 9 11.97 8.98 7.14c-.01-1.3.26-2.53.75-3.65.54-1.24-.11-1.83-1.36-1.3C4.41 3.86 1.7 7.85 2.03 12.42Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'sun' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 18.5a6.5 6.5 0 1 0 0-13 6.5 6.5 0 0 0 0 13Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path
    d="m19.14 19.14-.13-.13m0-14.02.13-.13-.13.13ZM4.86 19.14l.13-.13-.13.13ZM12 2.08V2v.08ZM12 22v-.08.08ZM2.08 12H2h.08ZM22 12h-.08.08ZM4.99 4.99l-.13-.13.13.13Z"
    stroke="' .
                $stroke .
                '" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'refresh' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path stroke="' .
                $stroke .
                '" stroke-linecap="round" stroke-linejoin="round" stroke-width="' .
                $strokeWidth .
                '"
    d="M9.11 5.08c.87-.26 1.83-.43 2.89-.43 4.79 0 8.67 3.88 8.67 8.67s-3.88 8.67-8.67 8.67-8.67-3.88-8.67-8.67c0-1.78.54-3.44 1.46-4.82M7.87 5.32L10.76 2M7.87 5.32l3.37 2.46">
</path>',
            ],
        ],

        'bag' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path stroke="' .
                $stroke .
                '" stroke-linecap="round" stroke-linejoin="round" stroke-width="' .
                $strokeWidth .
                '"
    d="M9.5 19.5V18h-5c-.55 0-1.05-.22-1.41-.59-.37-.36-.59-.86-.59-1.41 0-1.03.8-1.89 1.81-1.99.06-.01.12-.01.19-.01h15c.07 0 .13 0 .19.01.48.04.9.25 1.22.58.41.4.63.97.58 1.59-.09 1.05-1.04 1.82-2.1 1.82H14.5v1.5a2.5 2.5 0 01-5 0z">
</path>',
                '<path stroke="' .
                $stroke .
                '" stroke-linecap="round" stroke-linejoin="round" stroke-width="' .
                $strokeWidth .
                '"
    d="M20.17 5.3l-.48 8.71c-.06-.01-.12-.01-.19-.01h-15c-.07 0-.13 0-.19.01L3.83 5.3A2.996 2.996 0 016.81 2h10.38c1.77 0 3.16 1.53 2.98 3.3zM7.99 2v5M12 2v2">
</path>',
            ],
        ],

        'coffee' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path stroke="' .
                $stroke .
                '" stroke-linecap="round" stroke-linejoin="round" stroke-width="' .
                $strokeWidth .
                '"
    d="M10 16c0-1.66 0-3 3-3h4c3 0 3-1 3-3V8c0-2 0-3-3-3h-1M12 2H8a9.475 9.475 0 000 6h4c.65-1.95.65-4.05 0-6z"></path>
',
                '<path stroke="' .
                $stroke .
                '" stroke-linecap="round" stroke-linejoin="round" stroke-width="' .
                $strokeWidth .
                '"
    d="M8 2H7C5 2 4 3 4 5s1 3 3 3h1C7 6 7 4 8 2zM13 2h-1c1 2 1 4 0 6h1c2 0 3-1 3-3s-1-3-3-3zM9.5 22h1c1.5 0 1.5-1 1.5-1.5v-3c0-.5 0-1.5-1.5-1.5h-1C8 16 8 17 8 17.5v3C8 21 8 22 9.5 22z">
</path>',
            ],
        ],

        'cup' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path stroke="' .
                $stroke .
                '" stroke-linecap="round" stroke-linejoin="round" stroke-width="' .
                $strokeWidth .
                '"
    d="M6 2h12c1.1 0 2 .9 2 2v4.32H4V4c0-1.1.9-2 2-2zM4 8.32v3.56c0 1.08.58 2.08 1.53 2.61l2.96 1.67c.63.35 1.02 1.02 1.02 1.74V20c0 1.1.9 2 2 2h1c1.1 0 2-.9 2-2v-2.1c0-.72.39-1.39 1.02-1.74l2.96-1.67c.94-.53 1.53-1.53 1.53-2.61V8.32H4z">
</path>',
            ],
        ],

        'eye-slash' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="m14.53 9.47-5.06 5.06a3.576 3.576 0 1 1 5.06-5.06Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path
    d="M17.82 5.77C16.07 4.45 14.07 3.73 12 3.73c-3.53 0-6.82 2.08-9.11 5.68-.9 1.41-.9 3.78 0 5.19.79 1.24 1.71 2.31 2.71 3.17M8.42 19.53c1.14.48 2.35.74 3.58.74 3.53 0 6.82-2.08 9.11-5.68.9-1.41.9-3.78 0-5.19-.33-.52-.69-1.01-1.06-1.47"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
                '<path d="M15.51 12.7a3.565 3.565 0 0 1-2.82 2.82M9.47 14.53 2 22M22 2l-7.47 7.47" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'eye' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M15.58 12c0 1.98-1.6 3.58-3.58 3.58S8.42 13.98 8.42 12s1.6-3.58 3.58-3.58 3.58 1.6 3.58 3.58Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
                '<path
    d="M12 20.27c3.53 0 6.82-2.08 9.11-5.68.9-1.41.9-3.78 0-5.19-2.29-3.6-5.58-5.68-9.11-5.68-3.53 0-6.82 2.08-9.11 5.68-.9 1.41-.9 3.78 0 5.19 2.29 3.6 5.58 5.68 9.11 5.68Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],
        'login' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path stroke="' .
                $stroke .
                '" stroke-linecap="round" stroke-linejoin="round" stroke-miterlimit="10" stroke-width="' .
                $strokeWidth .
                '" d="M17.44 14.62L20 12.06 17.44 9.5M9.76 12.06h10.17M11.76 20c-4.42 0-8-3-8-8s3.58-8 8-8"></path>',
            ],
        ],

        'login2' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path stroke="' .
                $stroke .
                '" stroke-linecap="round" stroke-linejoin="round" stroke-miterlimit="10" stroke-width="' .
                $strokeWidth .
                '" d="M11.68 14.62l2.56-2.56-2.56-2.56M4 12.06h10.17 M12 4c4.42 0 8 3 8 8s-3.58 8-8 8"></path>',
            ],
        ],

        'settings' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path
    d="M2 12.88v-1.76c0-1.04.85-1.9 1.9-1.9 1.81 0 2.55-1.28 1.64-2.85-.52-.9-.21-2.07.7-2.59l1.73-.99c.79-.47 1.81-.19 2.28.6l.11.19c.9 1.57 2.38 1.57 3.29 0l.11-.19c.47-.79 1.49-1.07 2.28-.6l1.73.99c.91.52 1.22 1.69.7 2.59-.91 1.57-.17 2.85 1.64 2.85 1.04 0 1.9.85 1.9 1.9v1.76c0 1.04-.85 1.9-1.9 1.9-1.81 0-2.55 1.28-1.64 2.85.52.91.21 2.07-.7 2.59l-1.73.99c-.79.47-1.81.19-2.28-.6l-.11-.19c-.9-1.57-2.38-1.57-3.29 0l-.11.19c-.47.79-1.49 1.07-2.28.6l-1.73-.99a1.899 1.899 0 0 1-.7-2.59c.91-1.57.17-2.85-1.64-2.85-1.05 0-1.9-.86-1.9-1.9Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'credit-card' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M2 12.61h17" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path
    d="M19 10.28v7.15c-.03 2.85-.81 3.57-3.78 3.57H5.78C2.76 21 2 20.25 2 17.27v-6.99c0-2.7.63-3.57 3-3.71.24-.01.5-.02.78-.02h9.44c3.02 0 3.78.75 3.78 3.73Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
                '<path
    d="M22 6.73v6.99c0 2.7-.63 3.57-3 3.71v-7.15c0-2.98-.76-3.73-3.78-3.73H5.78c-.28 0-.54.01-.78.02C5.03 3.72 5.81 3 8.78 3h9.44C21.24 3 22 3.75 22 6.73Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
                '<path d="M5.25 17.81h1.72M9.11 17.81h3.44" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'export' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M7 14h5M7 5.96 3.25 2.21M6.96 2.25 3.21 6M7 10h8M10 2h6c3.33.18 5 1.41 5 5.99V16M3 9.01v6.97C3 19.99 4 22 9 22h6"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="m21 16-6 6v-3c0-2 1-3 3-3h3Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'add-circle' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M12 2C6.49 2 2 6.49 2 12s4.49 10 10 10 10-4.49 10-10S17.51 2 12 2Zm4 10.75h-3.25V16c0 .41-.34.75-.75.75s-.75-.34-.75-.75v-3.25H8c-.41 0-.75-.34-.75-.75s.34-.75.75-.75h3.25V8c0-.41.34-.75.75-.75s.75.34.75.75v3.25H16c.41 0 .75.34.75.75s-.34.75-.75.75Z"
    fill="' .
                $stroke .
                '"></path>',
            ],
        ],

        'search' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M11.5 21a9.5 9.5 0 1 0 0-19 9.5 9.5 0 0 0 0 19ZM22 22l-2-2" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'filter' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path stroke="' .
                $stroke .
                '" stroke-linecap="round" stroke-linejoin="round" stroke-width="' .
                $strokeWidth .
                '"
    d="M6 2h12c1.1 0 2 .9 2 2v4.32H4V4c0-1.1.9-2 2-2zM4 8.32v3.56c0 1.08.58 2.08 1.53 2.61l2.96 1.67c.63.35 1.02 1.02 1.02 1.74V20c0 1.1.9 2 2 2h1c1.1 0 2-.9 2-2v-2.1c0-.72.39-1.39 1.02-1.74l2.96-1.67c.94-.53 1.53-1.53 1.53-2.61V8.32H4z">
</path>',
            ],
        ],

        'edit' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="m13.26 3.6-8.21 8.69c-.31.33-.61.98-.67 1.43l-.37 3.24c-.13 1.17.71 1.97 1.87 1.77l3.22-.55c.45-.08 1.08-.41 1.39-.75l8.21-8.69c1.42-1.5 2.06-3.21-.15-5.3-2.2-2.07-3.87-1.34-5.29.16Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M11.89 5.05a6.126 6.126 0 0 0 5.45 5.15M3 22h18" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'task-check' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M2 8.5h11.5M6 16.5h2M10.5 16.5h4" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M22 11.03v5.08c0 3.51-.89 4.39-4.44 4.39H6.44C2.89 20.5 2 19.62 2 16.11V7.89c0-3.51.89-4.39 4.44-4.39h7.06"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
                '<path d="M16.5 6 18 7.5l4-4" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'clock' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M22 12c0 5.52-4.48 10-10 10S2 17.52 2 12 6.48 2 12 2s10 4.48 10 10Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="m15.71 15.18-3.1-1.85c-.54-.32-.98-1.09-.98-1.72v-4.1" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'chart-analytics' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M6.88 18.15v-2.07M12 18.15v-4.14M17.12 18.15v-6.22M17.12 5.85l-.46.54a18.882 18.882 0 0 1-9.78 6.04" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round"></path>',
                '<path d="M14.19 5.85h2.93v2.92" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M9 22h6c5 0 7-2 7-7V9c0-5-2-7-7-7H9C4 2 2 4 2 9v6c0 5 2 7 7 7Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'user-profile' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M21.08 8.58v6.84c0 1.12-.6 2.16-1.57 2.73l-5.94 3.43c-.97.56-2.17.56-3.15 0l-5.94-3.43a3.15 3.15 0 0 1-1.57-2.73V8.58c0-1.12.6-2.16 1.57-2.73l5.94-3.43c.97-.56 2.17-.56 3.15 0l5.94 3.43c.97.57 1.57 1.6 1.57 2.73Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
                '<path d="M12 11a2.33 2.33 0 1 0 0-4.66A2.33 2.33 0 0 0 12 11ZM16 16.66c0-1.8-1.79-3.26-4-3.26s-4 1.46-4 3.26" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'time' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M22 12c0 5.52-4.48 10-10 10S2 17.52 2 12 6.48 2 12 2s10 4.48 10 10Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="m15.71 15.18-3.1-1.85c-.54-.32-.98-1.09-.98-1.72v-4.1" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'calendar' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M8 2v3M16 2v3M3.5 9.09h17M21 8.5V17c0 3-1.5 5-5 5H8c-3.5 0-5-2-5-5V8.5c0-3 1.5-5 5-5h8c3.5 0 5 2 5 5Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M15.695 13.7h.009M15.695 16.7h.009M11.995 13.7h.01M11.995 16.7h.01M8.294 13.7h.01M8.294 16.7h.01" stroke="' .
                $stroke .
                '" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'arrows-vertical' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path " stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap=" round" stroke-linejoin="round" stroke-miterlimit="10"
    d="M9.01 20.5l-5.02-5.01M9.01 3.5v17M14.99 3.5l5.02 5.01M14.99 20.5v-17"></path>
',
            ],
        ],

        'arrow-left' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round" stroke-miterlimit="10"
    d="M9.57 5.93L3.5 12l6.07 6.07M20.5 12H3.67"></path>',
            ],
        ],

        'sun' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 18.5a6.5 6.5 0 1 0 0-13 6.5 6.5 0 0 0 0 13Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path
    d="m19.14 19.14-.13-.13m0-14.02.13-.13-.13.13ZM4.86 19.14l.13-.13-.13.13ZM12 2.08V2v.08ZM12 22v-.08.08ZM2.08 12H2h.08ZM22 12h-.08.08ZM4.99 4.99l-.13-.13.13.13Z"
    stroke="' .
                $stroke .
                '" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],
        'call' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M21.97 18.33c0 .36-.08.73-.25 1.09-.17.36-.39.7-.68 1.02-.49.54-1.03.93-1.64 1.18-.6.25-1.25.38-1.95.38-1.02 0-2.11-.24-3.26-.73s-2.3-1.15-3.44-1.98a28.75 28.75 0 0 1-3.28-2.8 28.414 28.414 0 0 1-2.79-3.27c-.82-1.14-1.48-2.28-1.96-3.41C2.24 8.67 2 7.58 2 6.54c0-.68.12-1.33.36-1.93.24-.61.62-1.17 1.15-1.67C4.15 2.31 4.85 2 5.59 2c.28 0 .56.06.81.18.26.12.49.3.67.56l2.32 3.27c.18.25.31.48.4.7.09.21.14.42.14.61 0 .24-.07.48-.21.71-.13.23-.32.47-.56.71l-.76.79c-.11.11-.16.24-.16.4 0 .08.01.15.03.23.03.08.06.14.08.2.18.33.49.76.93 1.28.45.52.93 1.05 1.45 1.58.54.53 1.06 1.02 1.59 1.47.52.44.95.74 1.29.92.05.02.11.05.18.08.08.03.16.04.25.04.17 0 .3-.06.41-.17l.76-.75c.25-.25.49-.44.72-.56.23-.14.46-.21.71-.21.19 0 .39.04.61.13.22.09.45.22.7.39l3.31 2.35c.26.18.44.39.55.64.1.25.16.5.16.78Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10"></path>',
            ],
        ],

        'location' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 13.43a3.12 3.12 0 1 0 0-6.24 3.12 3.12 0 0 0 0 6.24Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '"></path>',
                '<path
    d="M3.62 8.49c1.97-8.66 14.8-8.65 16.76.01 1.15 5.08-2.01 9.38-4.78 12.04a5.193 5.193 0 0 1-7.21 0c-2.76-2.66-5.92-6.97-4.77-12.05Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '"></path>',
            ],
        ],

        'location-slash' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M10.42 13a3.113 3.113 0 0 1-1.54-2.69 3.118 3.118 0 0 1 5.81-1.57" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path
    d="M5.99 17.81c-1.84-2.51-3.18-5.72-2.36-9.32C5.28 1.23 14.57.06 18.68 4.98M20.38 8.5c1.15 5.08-2.01 9.38-4.78 12.04a5.193 5.193 0 0 1-7.21 0M22 2 2 22"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'eye' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M15.58 12c0 1.98-1.6 3.58-3.58 3.58S8.42 13.98 8.42 12s1.6-3.58 3.58-3.58 3.58 1.6 3.58 3.58Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
                '<path
    d="M12 20.27c3.53 0 6.82-2.08 9.11-5.68.9-1.41.9-3.78 0-5.19-2.29-3.6-5.58-5.68-9.11-5.68-3.53 0-6.82 2.08-9.11 5.68-.9 1.41-.9 3.78 0 5.19 2.29 3.6 5.58 5.68 9.11 5.68Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'dollar-circle' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M8.672 14.33c0 1.29.99 2.33 2.22 2.33h2.51c1.07 0 1.94-.91 1.94-2.03 0-1.22-.53-1.65-1.32-1.93l-4.03-1.4c-.79-.28-1.32-.71-1.32-1.93 0-1.12.87-2.03 1.94-2.03h2.51c1.23 0 2.22 1.04 2.22 2.33M12 6v12"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
                '<path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'card' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M11.02 19.5H7.5c-.62 0-1.17-.02-1.66-.09-2.63-.29-3.34-1.53-3.34-4.91v-5c0-3.38.71-4.62 3.34-4.91.49-.07 1.04-.09 1.66-.09h3.46M15.02 4.5h1.48c.62 0 1.17.02 1.66.09 2.63.29 3.34 1.53 3.34 4.91v5c0 3.38-.71 4.62-3.34 4.91-.49.07-1.04.09-1.66.09h-1.48M15 2v20"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
                '<path d="M11.095 12h.008M7.094 12h.01" stroke="' .
                $stroke .
                '" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'money-square' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M8.672 14.33c0 1.29.99 2.33 2.22 2.33h2.51c1.07 0 1.94-.91 1.94-2.03 0-1.22-.53-1.65-1.32-1.93l-4.03-1.4c-.79-.28-1.32-.71-1.32-1.93 0-1.12.87-2.03 1.94-2.03h2.51c1.23 0 2.22 1.04 2.22 2.33M12 6v12"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
                '<path d="M15 22H9c-5 0-7-2-7-7V9c0-5 2-7 7-7h6c5 0 7 2 7 7v6c0 5-2 7-7 7Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'hierarchy' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M5 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM19 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM5 22a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
                '<path d="M16 12H9c-2.2 0-4-1-4-4v8" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'notification' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M12.02 2.91c-3.31 0-6 2.69-6 6v2.89c0 .61-.26 1.54-.57 2.06L4.3 15.77c-.71 1.18-.22 2.49 1.08 2.93 4.31 1.44 8.96 1.44 13.27 0 1.21-.4 1.74-1.83 1.08-2.93l-1.15-1.91c-.3-.52-.56-1.45-.56-2.06V8.91c0-3.3-2.7-6-6-6Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round"></path>',
                '<path d="M13.87 3.2a6.754 6.754 0 0 0-3.7 0c.29-.74 1.01-1.26 1.85-1.26.84 0 1.56.52 1.85 1.26Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M15.02 19.06c0 1.65-1.35 3-3 3-.82 0-1.58-.34-2.12-.88a3.01 3.01 0 0 1-.88-2.12" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10"></path>',
            ],
        ],

        'profile-edit' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path
    d="m19.21 15.74-3.54 3.54c-.14.14-.27.4-.3.59l-.19 1.35c-.07.49.27.83.76.76l1.35-.19c.19-.03.46-.16.59-.3l3.54-3.54c.61-.61.9-1.32 0-2.22-.89-.89-1.6-.6-2.21.01Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M18.7 16.25c.3 1.08 1.14 1.92 2.22 2.22" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M3.41 22c0-3.87 3.85-7 8.59-7 1.04 0 2.04.15 2.97.43" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'profile-2user' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M18 7.16a.605.605 0 0 0-.19 0 2.573 2.573 0 0 1-2.48-2.58c0-1.43 1.15-2.58 2.58-2.58a2.58 2.58 0 0 1 2.58 2.58A2.589 2.589 0 0 1 18 7.16ZM16.97 14.44c1.37.23 2.88-.01 3.94-.72 1.41-.94 1.41-2.48 0-3.42-1.07-.71-2.6-.95-3.97-.71M5.97 7.16c.06-.01.13-.01.19 0a2.573 2.573 0 0 0 2.48-2.58C8.64 3.15 7.49 2 6.06 2a2.58 2.58 0 0 0-2.58 2.58c.01 1.4 1.11 2.53 2.49 2.58ZM7 14.44c-1.37.23-2.88-.01-3.94-.72-1.41-.94-1.41-2.48 0-3.42 1.07-.71 2.6-.95 3.97-.71M12 14.63a.605.605 0 0 0-.19 0 2.573 2.573 0 0 1-2.48-2.58c0-1.43 1.15-2.58 2.58-2.58a2.58 2.58 0 0 1 2.58 2.58c-.01 1.4-1.11 2.54-2.49 2.58ZM9.09 17.78c-1.41.94-1.41 2.48 0 3.42 1.6 1.07 4.22 1.07 5.82 0 1.41-.94 1.41-2.48 0-3.42-1.59-1.06-4.22-1.06-5.82 0Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'personalcard' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M9.5 3.2h5c3.8 0 7 3.1 7 7 0 3.8-3.1 7-7 7h-11" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M3.2 6.8h10.6c2 0 3.7 1.7 3.7 3.7s-1.7 3.7-3.7 3.7H8M8.5 10.8h-3M6.5 20.8h-4" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'eye-slash' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="m14.53 9.47-5.06 5.06a3.576 3.576 0 1 1 5.06-5.06Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path
    d="M17.82 5.77C16.07 4.45 14.07 3.73 12 3.73c-3.53 0-6.82 2.08-9.11 5.68-.9 1.41-.9 3.78 0 5.19.79 1.24 1.71 2.31 2.71 3.17M8.42 19.53c1.14.48 2.35.74 3.58.74 3.53 0 6.82-2.08 9.11-5.68.9-1.41.9-3.78 0-5.19-.33-.52-.69-1.01-1.06-1.47"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
                '<path d="M15.51 12.7a3.565 3.565 0 0 1-2.82 2.82M9.47 14.53 2 22M22 2l-7.47 7.47" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'bookmark' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M14.5 10.65h-5" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path
    d="M16.82 2H7.18C5.05 2 3.32 3.74 3.32 5.86v14.09c0 1.8 1.29 2.56 2.87 1.69l4.88-2.71c.52-.29 1.36-.29 1.87 0l4.88 2.71c1.58.88 2.87.12 2.87-1.69V5.86C20.68 3.74 18.95 2 16.82 2Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],
        'external-link' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M2 9.98V9c0-5 2-7 7-7h6c5 0 7 2 7 7v6c0 5-2 7-7 7h-1" ' .
                ' stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path
    d="m13 11 5.01-5.02H14M18.01 5.98v4.01M11 16.15v2.7C11 21.1 10.1 22 7.85 22h-2.7C2.9 22 2 21.1 2 18.85v-2.7C2 13.9 2.9 13 5.15 13h2.7c2.25 0 3.15.9 3.15 3.15Z" ' .
                ' stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'arrow-right' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path stroke="' .
                $stroke .
                '" stroke-linecap="round" stroke-linejoin="round" stroke-miterlimit="10" ' .
                ' stroke-width="' .
                $strokeWidth .
                '" ' .
                ' d="M17.44 14.62L20 12.06 17.44 9.5M9.76 12.06h10.17M11.76 20c-4.42 0-8-3-8-8s3.58-8 8-8"></path>',
            ],
        ],

        'search' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M9 11.7h5M11.5 21a9.5 9.5 0 1 0 0-19 9.5 9.5 0 0 0 0 19ZM22 22l-2-2" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'login' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path stroke="' .
                $stroke .
                '" stroke-linecap="round" stroke-linejoin="round" stroke-width="' .
                $strokeWidth .
                '"
    d="M8.9 7.56c.31-3.6 2.16-5.07 6.21-5.07h.13c4.47 0 6.26 1.79 6.26 6.26v6.52c0 4.47-1.79 6.26-6.26 6.26h-.13c-4.02 0-5.87-1.45-6.2-4.99M15 12H3.62M5.85 8.65L2.5 12l3.35 3.35">
</path>',
            ],
        ],

        'bookmark' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M6.728 19.7c.82-.88 2.07-.81 2.79.15l1.01 1.35c.81 1.07 2.12 1.07 2.93 0l1.01-1.35c.72-.96 1.97-1.03 2.79-.15 1.78 1.9 3.23 1.27 3.23-1.39V7.04c0-4.03-.94-5.04-4.72-5.04h-7.56c-3.78 0-4.72 1.01-4.72 5.04V18.3c.01 2.67 1.47 3.29 3.24 1.4ZM9.25 10h5.5"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'qr-code' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M12 14.88c-.91 0-1.65-.74-1.65-1.65v-2.47c0-.91.74-1.65 1.65-1.65.91 0 1.65.74 1.65 1.65v2.47c0 .91-.74 1.65-1.65 1.65Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round"></path>',
                '<path d="M16.98 13.47c-.2 2.58-2.36 4.6-4.98 4.6-2.76 0-5-2.24-5-5v-2.14c0-2.76 2.24-5 5-5 2.59 0 4.72 1.97 4.97 4.49"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round"></path>',
                '<path d="M15 2h2c3 0 5 2 5 5v2M2 9V7c0-3 2-5 5-5h2M15 22h2c3 0 5-2 5-5v-2M2 15v2c0 3 2 5 5 5h2" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'document-copy' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M6.7 18H4.15C2.72 18 2 17.28 2 15.85V4.15C2 2.72 2.72 2 4.15 2h4.3c1.43 0 2.15.72 2.15 2.15V6" ' .
                ' stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',

                '<path
    d="M17.37 8.42v11.16c0 1.61-.8 2.42-2.41 2.42H9.12c-1.61 0-2.42-.81-2.42-2.42V8.42C6.7 6.81 7.51 6 9.12 6h5.84c1.61 0 2.41.81 2.41 2.42Z" ' .
                ' stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',

                '<path
    d="M13.4 6V4.15c0-1.43.72-2.15 2.15-2.15h4.3C21.28 2 22 2.72 22 4.15v11.7c0 1.43-.72 2.15-2.15 2.15h-2.48M10 11h4M10 14h4M12 22v-3" ' .
                ' stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'upload' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path stroke="' .
                $stroke .
                '" stroke-linecap="round" stroke-linejoin="round" stroke-width="' .
                $strokeWidth .
                '" ' .
                '
    d="M16.44 8.9c3.6.31 5.07 2.16 5.07 6.21v.13c0 4.47-1.79 6.26-6.26 6.26H8.74c-4.47 0-6.26-1.79-6.26-6.26v-.13c0-4.02 1.45-5.87 4.99-6.2M12 15V3.62M15.35 5.85L12 2.5 8.65 5.85">
</path>',
            ],
        ],

        'text-document' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M16 2H8C4 2 2 4 2 8v13c0 .55.45 1 1 1h13c4 0 6-2 6-6V8c0-4-2-6-6-6Z" ' .
                ' stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',

                '<path d="M7 9.5h10M7 14.5h7" ' .
                ' stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'chat' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M8.5 19H8c-4 0-6-1-6-6V8c0-4 2-6 6-6h8c4 0 6 2 6 6v5c0 4-2 6-6 6h-.5c-.31 0-.61.15-.8.4l-1.5 2c-.66.88-1.74.88-2.4 0l-1.5-2c-.16-.22-.53-.4-.8-.4Z" ' .
                ' stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',

                '<path d="M7 8h10M7 13h6" ' .
                ' stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'add' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 22c5.5 0 10-4.5 10-10S17.5 2 12 2 2 6.5 2 12s4.5 10 10 10ZM8 12h8M12 16V8" ' .
                ' stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'shopping-bag' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M7.5 7.67V6.7c0-2.25 1.81-4.46 4.06-4.67a4.5 4.5 0 0 1 4.94 4.48v1.38M9 22h6c4.02 0 4.74-1.61 4.95-3.57l.75-6C20.97 9.99 20.27 8 16 8H8c-4.27 0-4.97 1.99-4.7 4.43l.75 6C4.26 20.39 4.98 22 9 22Z" ' .
                ' stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',

                '<path d="M15.495 12h.01M8.495 12h.008" ' .
                ' stroke="' .
                $stroke .
                '" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],
        'edit' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round" ' .
                '
    d="m13.26 3.6-8.21 8.69c-.31.33-.61.98-.67 1.43l-.37 3.24c-.13 1.17.71 1.97 1.87 1.77l3.22-.55c.45-.08 1.08-.41 1.39-.75l8.21-8.69c1.42-1.5 2.06-3.21-.15-5.3-2.2-2.07-3.87-1.34-5.29.16Z">
</path>',

                '<path stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round" ' .
                ' d="M11.89 5.05a6.126 6.126 0 0 0 5.45 5.15M3 22h18"></path>',
            ],
        ],
        'shapes' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M15.7 3H8.9c-.4 0-.7.4-.5.8L11.5 9H5.3c-.2 0-.4.1-.4.2l-3.7 5.5c-.1.2-.1.4 0 .6l3.4 5.1c.2.3.7.3.8 0l2.5-4.2c.2-.3.6-.3.8 0l3.1 4.7c.1.1.2.2.4.2h6.5c.2 0 .3-.1.4-.2l3.7-5.5c.1-.2.1-.4 0-.5L16.1 3.2c0-.1-.2-.2-.4-.2ZM8.5 15l3.2-5.6 2.8 4.8c.2.3 0 .8-.4.8H8.5Z" ' .
                ' stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round"></path>',
            ],
        ],

        'gift' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M5.9 17h12.19c1.9 0 2.9-1 2.9-2.9V2h-18v12.1C3 16 4 17 5.9 17ZM2 2h20M8 22l4-2v-3M16 22l-4-2" ' .
                ' stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" ' .
                ' stroke-linecap="round" stroke-linejoin="round"></path>',

                '<path d="m7.5 11 3.15-2.63c.25-.21.58-.15.75.13l1.2 2c.17.28.5.33.75.13L16.5 8" ' .
                ' stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" ' .
                ' stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'cpu' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M9.6 20h4.8c4 0 5.6-1.6 5.6-5.6V9.6c0-4-1.6-5.6-5.6-5.6H9.6C5.6 4 4 5.6 4 9.6v4.8c0 4 1.6 5.6 5.6 5.6Z" ' .
                ' stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',

                '<path d="M10.5 17h3c2.5 0 3.5-1 3.5-3.5v-3C17 8 16 7 13.5 7h-3C8 7 7 8 7 10.5v3C7 16 8 17 10.5 17Z
        M8.01 4V2 M12 4V2 M16 4V2 M20 8h2 M20 12h2 M20 16h2 M16 20v2 M12.01 20v2 M8.01 20v2 M2 8h2 M2 12h2 M2 16h2" ' .
                ' stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',

                '<path d="m12 9.7-.94 1.64c-.21.36-.04.66.38.66h1.12c.42 0 .59.3.38.66L12 14.3" ' .
                ' stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'file-upload' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M9 17v-6l-2 2M9 11l2 2" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',

                '<path d="M22 10v5c0 5-2 7-7 7H9c-5 0-7-2-7-7V9c0-5 2-7 7-7h5" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',

                '<path d="M22 10h-4c-3 0-4-1-4-4V2l8 8Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],
        '' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M9.16 10.87c-.1-.01-.22-.01-.33 0a4.42 4.42 0 0 1-4.27-4.43C4.56 3.99 6.54 2 9 2a4.435 4.435 0 0 1 .16 8.87ZM16.41 4c1.94 0 3.5 1.57 3.5 3.5 0 1.89-1.5 3.43-3.37 3.5a1.13 1.13 0 0 0-.26 0M4.16 14.56c-2.42 1.62-2.42 4.26 0 5.87 2.75 1.84 7.26 1.84 10.01 0 2.42-1.62 2.42-4.26 0-5.87-2.74-1.83-7.25-1.83-10.01 0ZM18.34 20c.72-.15 1.4-.44 1.96-.87 1.56-1.17 1.56-3.1 0-4.27-.55-.42-1.22-.7-1.93-.86" ' .
                ' stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],
        'arrow_right' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M14.43 5.93L20.5 12l-6.07 6.07M3.5 12h16.83" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '"
    stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],
        'arrow_up' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M18.07 9.57L12 3.5 5.93 9.57M12 20.5V3.67" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '"
    stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],
        'arrow_left' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M15 19.92L8.48 13.4c-.77-.77-.77-2.03 0-2.8L15 4.08" stroke="' .
                $stroke .
                '"
    stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],
        'arrow_down' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M18.07 14.43L12 20.5l-6.07-6.07M12 3.5v16.83" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '"
    stroke-linecap="round" stroke-linejoin="round" stroke-miterlimit="10"></path>',
            ],
        ],
        'arrow_right_alt' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M8.91 19.92l6.52-6.52c.77-.77.77-2.03 0-2.8L8.91 4.08" stroke="' .
                $stroke .
                '"
    stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],
        'chevron_down' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M19.92 15.05L13.4 8.53c-.77-.77-2.03-.77-2.8 0l-6.52 6.52" stroke="' .
                $stroke .
                '"
    stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],
        'chevron_up' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M19.92 8.95l-6.52 6.52c-.77.77-2.03.77-2.8 0L4.08 8.95" stroke="' .
                $stroke .
                '"
    stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],
        'circle_arrow_left' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10zM15.5 12h-6" stroke="' .
                $stroke .
                '"
    stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M11.5 9l-3 3 3 3" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round"
    stroke-linejoin="round"></path>',
            ],
        ],
        'circle_arrow_right' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10zM8.5 12h6" stroke="' .
                $stroke .
                '"
    stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M12.5 15l3-3-3-3" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round"
    stroke-linejoin="round"></path>',
            ],
        ],
        'circle_chevron_left' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10z" stroke="' .
                $stroke .
                '"
    stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M13.26 15.53L9.74 12l3.52-3.53" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '"
    stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],
        'circle_chevron_right' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10z" stroke="' .
                $stroke .
                '"
    stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M10.74 15.53L14.26 12l-3.52-3.53" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '"
    stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],
        'arrow_loop' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M16.87 18.31h-8c-2.76 0-5-2.24-5-5s2.24-5 5-5h11" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '"
    stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M17.57 10.81l2.56-2.56-2.56-2.56" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '"
    stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],
        'refresh_left' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M9.11 5.08c.87-.26 1.83-.43 2.89-.43 4.79 0 8.67 3.88 8.67 8.67s-3.88 8.67-8.67 8.67-8.67-3.88-8.67-8.67c0-1.78.54-3.44 1.46-4.82"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
                '<path d="M7.87 5.32L10.76 2M7.87 5.32l3.37 2.46" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '"
    stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],
        'refresh_right' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M14.89 5.08c-.87-.26-1.83-.43-2.89-.43-4.79 0-8.67 3.88-8.67 8.67C3.33 18.12 7.21 22 12 22s8.67-3.88 8.67-8.67c0-1.78-.54-3.44-1.46-4.82"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
                '<path d="M16.13 5.32L13.24 2M16.13 5.32l-3.37 2.46" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '"
    stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        // External Link Icon
        'external_link' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M13 11l8.2-8.2M22 6.8V2h-4.8M11 2H9C4 2 2 4 2 9v6c0 5 2 7 7 7h6c5 0 7-2 7-7v-2" stroke="' .
                $stroke .
                '"
    stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        // External Link Circle Icon
        'external_link_circle' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10" stroke="' .
                $stroke .
                '"
    stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round" stroke-miterlimit="10"></path>',
                '<path d="M13 11l8.2-8.2M22 6.83V2h-4.83" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '"
    stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        // Image Upload Icon
        'image_upload' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M9 10a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '"
    stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M13 2H9C4 2 2 4 2 9v6c0 5 2 7 7 7h6c5 0 7-2 7-7v-5" stroke="' .
                $stroke .
                '"
    stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path
    d="M18 8V2l2 2M18 2l-2 2M2.67 18.95l4.93-3.31c.79-.53 1.93-.47 2.64.14l.33.29c.78.67 2.04.67 2.82 0l4.16-3.57c.78-.67 2.04-.67 2.82 0L22 13.9"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // Upload Icon
        'upload' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M16.44 8.9c3.6.31 5.07 2.16 5.07 6.21v.13c0 4.47-1.79 6.26-6.26 6.26H8.74c-4.47 0-6.26-1.79-6.26-6.26v-.13c0-4.02 1.45-5.87 4.99-6.2M12 15V3.62M15.35 5.85L12 2.5 8.65 5.85"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // Clipboard Close Icon
        'clipboard_close' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M10 6h4c2 0 2-1 2-2 0-2-1-2-2-2h-4C9 2 8 2 8 4s1 2 2 2Z" stroke="' .
                $stroke .
                '"
    stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M14 22H9c-5 0-6-2-6-6v-6c0-4.56 1.67-5.8 5-5.98M16 4.02c3.33.18 5 1.41 5 5.98v5M15 19v-3h3M21 22l-5.96-5.96"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round"
    stroke-linejoin="round"></path>',
            ],
        ],

        // Timer Circle Icon
        'timer_circle' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10" stroke="' .
                $stroke .
                '"
    stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round" stroke-miterlimit="10"></path>',
                '<path d="M22 2l-8.2 8.2M13 6.17V11h4.83" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '"
    stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        // Timer Icon
        'timer' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M22 2l-8.2 8.2M13 6.17V11h4.83" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '"
    stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M11 2H9C4 2 2 4 2 9v6c0 5 2 7 7 7h6c5 0 7-2 7-7v-2" stroke="' .
                $stroke .
                '"
    stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        // Image Download Icon
        'image_download' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M9 10a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '"
    stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M13 2H9C4 2 2 4 2 9v6c0 5 2 7 7 7h6c5 0 7-2 7-7v-5" stroke="' .
                $stroke .
                '"
    stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path
    d="M18 2v6l2-2M18 8l-2-2M2.67 18.95l4.93-3.31c.79-.53 1.93-.47 2.64.14l.33.29c.78.67 2.04.67 2.82 0l4.16-3.57c.78-.67 2.04-.67 2.82 0L22 13.9"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // Upload Box Icon
        'upload_box' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M9 22h6c5 0 7-2 7-7V9c0-5-2-7-7-7H9C4 2 2 4 2 9v6c0 5 2 7 7 7z" stroke="' .
                $stroke .
                '"
    stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M9 9.51l3-3 3 3M12 6.51v8M6 16.51c3.89 1.3 8.11 1.3 12 0" stroke="' .
                $stroke .
                '"
    stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],
        // Send Icon
        'send' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="m7.4 6.32 8.49-2.83c3.81-1.27 5.88.81 4.62 4.62l-2.83 8.49c-1.9 5.71-5.02 5.71-6.92 0l-.84-2.52-2.52-.84c-5.71-1.9-5.71-5.01 0-6.92ZM10.11 13.65l3.58-3.59"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // Send Circle Icon
        'send_circle' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="m16.15 12.83-1.73.58c-.48.16-.85.53-1.01 1.01l-.58 1.73c-.49 1.49-2.59 1.46-3.05-.03L7.83 9.84c-.38-1.25.77-2.4 2-2.02l6.29 1.95c1.49.47 1.51 2.57.03 3.06Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
                '<path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10Z" stroke="' .
                $stroke .
                '"
    stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        // Plus Icon
        'plus' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M6 12h12M12 18V6" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round"
    stroke-linejoin="round"></path>',
            ],
        ],

        // Minus Icon
        'minus' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M6 12h12" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round"
    stroke-linejoin="round"></path>',
            ],
        ],

        // Play Circle Icon
        'play_circle' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M11.97 22c5.523 0 10-4.477 10-10s-4.477-10-10-10-10 4.477-10 10 4.477 10 10 10Z" stroke="' .
                $stroke .
                '"
    stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path
    d="M8.74 12.23v-1.67c0-2.08 1.47-2.93 3.27-1.89l1.45.84 1.45.84c1.8 1.04 1.8 2.74 0 3.78l-1.45.84-1.45.84c-1.8 1.04-3.27.19-3.27-1.89v-1.69Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round"
    stroke-linejoin="round"></path>',
            ],
        ],

        // Calendar Play Icon
        'calendar_play' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M22 15V9c0-5-2-7-7-7H9C4 2 2 4 2 9v6c0 5 2 7 7 7h6c5 0 7-2 7-7ZM2.52 7.11h18.96M8.52 2.11v4.86M15.48 2.11v4.41"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
                '<path
    d="M9.75 14.45v-1.2c0-1.54 1.09-2.17 2.42-1.4l1.04.6 1.04.6c1.33.77 1.33 2.03 0 2.8l-1.04.6-1.04.6c-1.33.77-2.42.14-2.42-1.4v-1.2 0Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round"
    stroke-linejoin="round"></path>',
            ],
        ],

        // Play Icon
        'play' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M4 12V8.44c0-4.42 3.13-6.23 6.96-4.02l3.09 1.78 3.09 1.78c3.83 2.21 3.83 5.83 0 8.04l-3.09 1.78-3.09 1.78C7.13 21.79 4 19.98 4 15.56V12Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round"
    stroke-linejoin="round"></path>',
            ],
        ],

        // User Minus Icon
        'user_minus' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10ZM3.41 22c0-3.87 3.85-7 8.59-7 .96 0 1.89.13 2.76.37"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
                '<path
    d="M22 18c0 .32-.04.63-.12.93-.09.4-.25.79-.46 1.13A3.97 3.97 0 0 1 18 22a3.92 3.92 0 0 1-2.66-1.03c-.3-.26-.56-.57-.76-.91A3.92 3.92 0 0 1 14 18a3.995 3.995 0 0 1 4-4c1.18 0 2.25.51 2.97 1.33.64.71 1.03 1.65 1.03 2.67ZM19.49 17.98h-2.98"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round"
    stroke-linejoin="round"></path>',
            ],
        ],

        // Crown Icon
        'crown2' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M2 15.29V5.71c0-1.33.77-1.65 1.71-.71L6.3 7.59c.39.39 1.03.39 1.41 0L11.29 4a.996.996 0 0 1 1.41 0l3.59 3.59c.39.39 1.03.39 1.41 0L20.29 5c.94-.94 1.71-.62 1.71.71v9.59c0 3-2 5-5 5H7c-2.76-.01-5-2.25-5-5.01Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // Warning Icon
        'warning' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M12 9v5M12 21.41H5.94c-3.47 0-4.92-2.48-3.24-5.51l3.12-5.62L8.76 5c1.78-3.21 4.7-3.21 6.48 0l2.94 5.29 3.12 5.62c1.68 3.03.22 5.51-3.24 5.51H12v-.01Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
                '<path d="M11.995 17h.009" stroke="' .
                $stroke .
                '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
</path>',
            ],
        ],

        // Chart Icon
        'chart' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M2 2v17c0 1.66 1.34 3 3 3h17" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '"
    stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="m5 17 4.59-5.36c.76-.88 2.11-.94 2.93-.11l.95.95c.82.82 2.17.77 2.93-.11L21 7" stroke="' .
                $stroke .
                '"
    stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        // Server Icon
        'server' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M19.32 10H4.69c-1.48 0-2.68-1.21-2.68-2.68V4.69c0-1.48 1.21-2.68 2.68-2.68h14.63C20.8 2.01 22 3.22 22 4.69v2.63C22 8.79 20.79 10 19.32 10ZM19.32 22H4.69c-1.48 0-2.68-1.21-2.68-2.68v-2.63c0-1.48 1.21-2.68 2.68-2.68h14.63c1.48 0 2.68 1.21 2.68 2.68v2.63c0 1.47-1.21 2.68-2.68 2.68ZM6 5v2M10 5v2M6 17v2M10 17v2M14 6h4M14 18h4"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // Wallet Check Icon
        'wallet_check' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M18.04 13.55c-.42.41-.66 1-.6 1.63.09 1.08 1.08 1.87 2.16 1.87h1.9v1.19c0 2.07-1.69 3.76-3.76 3.76H7.63c.31-.26.58-.58.79-.94.37-.6.58-1.31.58-2.06a3.999 3.999 0 0 0-6.5-3.12v-4.37c0-2.07 1.69-3.76 3.76-3.76h11.48c2.07 0 3.76 1.69 3.76 3.76v1.44h-2.02c-.56 0-1.07.22-1.44.6Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
                '<path
    d="M2.5 12.41V7.84c0-1.19.73-2.25 1.84-2.67l7.94-3a1.9 1.9 0 0 1 2.57 1.78v3.8M22.559 13.97v2.06c0 .55-.44 1-1 1.02h-1.96c-1.08 0-2.07-.79-2.16-1.87-.06-.63.18-1.22.6-1.63.37-.38.88-.6 1.44-.6h2.08c.56.02 1 .47 1 1.02ZM7 12h7"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
                '<path
    d="M9 19c0 .75-.21 1.46-.58 2.06-.21.36-.48.68-.79.94-.7.63-1.62 1-2.63 1a3.97 3.97 0 0 1-3.42-1.94A3.92 3.92 0 0 1 1 19c0-1.26.58-2.39 1.5-3.12A3.999 3.999 0 0 1 9 19Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round"
    stroke-linejoin="round"></path>',
                '<path d="m3.441 19 .99.99 2.13-1.97" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '"
    stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        // Filter Icon
        'filter' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M5.4 2.1h13.2c1.1 0 2 .9 2 2v2.2c0 .8-.5 1.8-1 2.3l-4.3 3.8c-.6.5-1 1.5-1 2.3V19c0 .6-.4 1.4-.9 1.7l-1.4.9c-1.3.8-3.1-.1-3.1-1.7v-5.3c0-.7-.4-1.6-.8-2.1l-3.8-4c-.5-.5-.9-1.4-.9-2V4.2c0-1.2.9-2.1 2-2.1ZM10.93 2.1 6 10"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round"
    stroke-linejoin="round"></path>',
            ],
        ],

        // Filter Search Icon
        'filter_search' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M14.32 19.07c0 .61-.4 1.41-.91 1.72L12 21.7c-1.31.81-3.13-.1-3.13-1.72v-5.35c0-.71-.4-1.62-.81-2.12L4.22 8.47c-.51-.51-.91-1.41-.91-2.02V4.13c0-1.21.91-2.12 2.02-2.12h13.34c1.11 0 2.02.91 2.02 2.02v2.22c0 .81-.51 1.82-1.01 2.32"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round"
    stroke-linejoin="round"></path>',
                '<path d="M16.07 16.52a3.2 3.2 0 1 0 0-6.4 3.2 3.2 0 0 0 0 6.4ZM19.87 17.12l-1-1" stroke="' .
                $stroke .
                '"
    stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        // Filter Edit Icon
        'filter_edit' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M3.35 2h8.9c.74 0 1.35.61 1.35 1.35v1.48c0 .54-.34 1.21-.67 1.55l-2.9 2.56c-.4.34-.67 1.01-.67 1.55v2.9c0 .4-.27.94-.61 1.15l-.94.61c-.88.54-2.09-.07-2.09-1.15v-3.57c0-.47-.27-1.08-.54-1.42l-2.56-2.7c-.34-.34-.61-.94-.61-1.35V3.41C2 2.61 2.61 2 3.35 2Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round"
    stroke-linejoin="round"></path>',
                '<path d="M2 12v3c0 5 2 7 7 7h6c5 0 7-2 7-7V9c0-3.12-.78-5.08-2.59-6.1-.51-.29-1.53-.51-2.46-.66M13 13h5M11 17h7"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // Layout Grid Icon
        'layout_grid' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path clip-rule="evenodd" d="M22 2 12 4v7h10V2ZM22 22l-10-2v-7h10v9ZM10 4.3 2 6v5h8V4.3ZM10 19.7 2 18v-5h8v6.7Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round"
    stroke-linejoin="round"></path>',
            ],
        ],

        // List Layout Icon
        'list_layout' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path
    d="M14 4.5h7M14 9.5h7M3 14.5h18M3 19.5h18M9.5 8.43V5.57C9.5 4.45 9.05 4 7.92 4H5.07C3.95 4 3.5 4.45 3.5 5.57v2.85c0 1.13.45 1.58 1.57 1.58h2.85c1.13 0 1.58-.45 1.58-1.57Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // List Layout Icon ----
        'export' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10 M13 11l8.2-8.2M22 6.83V2h-4.83" stroke="' .
                $stroke .
                '"
    stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // closed Round Icon ----
        'closed-round' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 22c5.5 0 10-4.5 10-10S17.5 2 12 2 2 6.5 2 12s4.5 10 10 10ZM9.17 14.83l5.66-5.66M14.83 14.83 9.17 9.17"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        //closed square Icon ----
        'closed-square' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="m9.17 14.83 5.66-5.66M14.83 14.83 9.17 9.17M9 22h6c5 0 7-2 7-7V9c0-5-2-7-7-7H9C4 2 2 4 2 9v6c0 5 2 7 7 7Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],
        //closed square Icon ----
        'award' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M4.26 11.02v4.97c0 1.82 0 1.82 1.72 2.98l4.73 2.73c.71.41 1.87.41 2.58 0l4.73-2.73c1.72-1.16 1.72-1.16 1.72-2.98v-4.97c0-1.82 0-1.82-1.72-2.98l-4.73-2.73c-.71-.41-1.87-.41-2.58 0L5.98 8.04C4.26 9.2 4.26 9.2 4.26 11.02Z M17.5 7.63V5c0-2-1-3-3-3h-5c-2 0-3 1-3 3v2.56M12.63 10.99l.57.89c.09.14.29.28.44.32l1.02.26c.63.16.8.7.39 1.2l-.67.81c-.1.13-.18.36-.17.52l.06 1.05c.04.65-.42.98-1.02.74l-.98-.39a.863.863 0 0 0-.55 0l-.98.39c-.6.24-1.06-.1-1.02-.74l.06-1.05c.01-.16-.07-.4-.17-.52l-.67-.81c-.41-.5-.24-1.04.39-1.2l1.02-.26c.16-.04.36-.19.44-.32l.57-.89c.36-.54.92-.54 1.27 0Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        //closed square Icon ----
        'bank' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="m12.37 2.15 9 3.6c.35.14.63.56.63.93V10c0 .55-.45 1-1 1H3c-.55 0-1-.45-1-1V6.68c0-.37.28-.79.63-.93l9-3.6c.2-.08.54-.08.74 0ZM22 22H2v-3c0-.55.45-1 1-1h18c.55 0 1 .45 1 1v3ZM4 18v-7M8 18v-7M12 18v-7M16 18v-7M20 18v-7M1 22h22 M12 8.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        //Help Icon ----
        'help' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M17 18.43h-4l-4.45 2.96A.997.997 0 0 1 7 20.56v-2.13c-3 0-5-2-5-5v-6c0-3 2-5 5-5h10c3 0 5 2 5 5v6c0 3-2 5-5 5Z M12 11.36v-.21c0-.68.42-1.04.84-1.33.41-.28.82-.64.82-1.3 0-.92-.74-1.66-1.66-1.66-.92 0-1.66.74-1.66 1.66M11.995 13.75h.01"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        //Help Icon ----
        'help' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M17 18.43h-4l-4.45 2.96A.997.997 0 0 1 7 20.56v-2.13c-3 0-5-2-5-5v-6c0-3 2-5 5-5h10c3 0 5 2 5 5v6c0 3-2 5-5 5Z M12 11.36v-.21c0-.68.42-1.04.84-1.33.41-.28.82-.64.82-1.3 0-.92-.74-1.66-1.66-1.66-.92 0-1.66.74-1.66 1.66M11.995 13.75h.01"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        //Help Icon ----
        'location1' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M22 12c0-5.52-4.48-10-10-10S2 6.48 2 12s4.48 10 10 10 M8 3h1a28.424 28.424 0 0 0 0 18H8M15 3c.97 2.92 1.46 5.96 1.46 9 M3 16v-1c2.92.97 5.96 1.46 9 1.46M3 9a28.424 28.424 0 0 1 18 0 m19.21 15.74-3.54 3.54c-.14.14-.27.4-.3.59l-.19 1.35c-.07.49.27.83.76.76l1.35-.19c.19-.03.46-.16.59-.3l3.54-3.54c.61-.61.9-1.32 0-2.22-.89-.89-1.6-.6-2.21.01Z M18.7 16.25c.3 1.08 1.14 1.92 2.22 2.22"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        //Help Icon ----
        'location2' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 19.5a7.5 7.5 0 1 0 0-15 7.5 7.5 0 0 0 0 15Z M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM12 4V2M4 12H2M12 20v2M20 12h2"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        //Help Icon ----
        'location3' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M9 18.88c.92.4 1.93.62 3 .62 4.14 0 7.5-3.36 7.5-7.5 0-1.07-.22-2.08-.62-3M17.21 6.6A7.503 7.503 0 0 0 6.58 17.19M12 4V2M4 12H2M12 20v2M20 12h2 m14.12 9.88-4.24 4.24a2.996 2.996 0 1 1 4.24-4.24ZM22 2 2 22"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        //Help Icon ----
        'location4' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M9 18.88c.92.4 1.93.62 3 .62 4.14 0 7.5-3.36 7.5-7.5 0-1.07-.22-2.08-.62-3M17.21 6.6A7.503 7.503 0 0 0 6.58 17.19M12 4V2M4 12H2M12 20v2M20 12h2 m14.12 9.88-4.24 4.24a2.996 2.996 0 1 1 4.24-4.24ZM22 2 2 22"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        //Help Icon ----
        'location5' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M2.07 4.6c.8-3.46 6.01-3.46 6.8 0 .47 2.03-.82 3.75-1.94 4.82-.82.78-2.11.77-2.93 0C2.89 8.35 1.6 6.63 2.07 4.6ZM15.07 16.6c.8-3.46 6.04-3.46 6.84 0 .47 2.03-.82 3.75-1.95 4.82-.82.78-2.12.77-2.94 0-1.13-1.07-2.42-2.79-1.95-4.82Z M12 5h2.68c1.85 0 2.71 2.29 1.32 3.51L8.01 15.5C6.62 16.71 7.48 19 9.32 19H12 M12 5h2.68c1.85 0 2.71 2.29 1.32 3.51L8.01 15.5C6.62 16.71 7.48 19 9.32 19H12"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // Notes Icon
        'notes2' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M22 10v5c0 5-2 7-7 7H9c-5 0-7-2-7-7V9c0-5 2-7 7-7h5 M22 10h-4c-3 0-4-1-4-4V2l8 8Z M7 13h6M7 17h4"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // Notes Icon
        'notes3' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M21 7v10c0 3-1.5 5-5 5H8c-3.5 0-5-2-5-5V7c0-3 1.5-5 5-5h8c3.5 0 5 2 5 5Z M14.5 4.5v2c0 1.1.9 2 2 2h2M8 13h4M8 17h8"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // Notes Icon
        'cart3' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M9 22h6c5 0 7-2 7-7V9c0-5-2-7-7-7H9C4 2 2 4 2 9v6c0 5 2 7 7 7Z m7.33 14.49 2.38-3.09c.34-.44.97-.52 1.41-.18l1.83 1.44c.44.34 1.07.26 1.41-.17l2.31-2.98"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // crown Icon
        'crown3' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M17 22H7c-.41 0-.75-.34-.75-.75s.34-.75.75-.75h10c.41 0 .75.34.75.75s-.34.75-.75.75ZM20.35 5.52l-4 2.86c-.53.38-1.29.15-1.52-.46l-1.89-5.04c-.32-.87-1.55-.87-1.87 0l-1.9 5.03c-.23.62-.98.85-1.51.46l-4-2.86c-.8-.56-1.86.23-1.53 1.16l4.16 11.65c.14.4.52.66.94.66h9.53c.42 0 .8-.27.94-.66l4.16-11.65c.34-.93-.72-1.72-1.51-1.15Zm-5.85 9.23h-5c-.41 0-.75-.34-.75-.75s.34-.75.75-.75h5c.41 0 .75.34.75.75s-.34.75-.75.75Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // humberMenu Icon
        'humberMenu' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M15 12H3 M17 18H3 M21 6H3"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // humberMenu Icon
        'download' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M9 11v6l2-2M9 17l-2-2 M22 10v5c0 5-2 7-7 7H9c-5 0-7-2-7-7V9c0-5 2-7 7-7h5 M22 10v5c0 5-2 7-7 7H9c-5 0-7-2-7-7V9c0-5 2-7 7-7h5 M22 10h-4c-3 0-4-1-4-4V2l8 8Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // Device Message Icon
        'deviceMessage' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M20 12.2v1.7c0 3.15-1.8 4.5-4.5 4.5h-9c-2.7 0-4.5-1.35-4.5-4.5V8.5C2 5.35 3.8 4 6.5 4h2.7c-.13.38-.2.8-.2 1.25v3.9c0 .97.32 1.79.89 2.36.57.57 1.39.89 2.36.89v1.39c0 .51.58.82 1.01.54l2.89-1.93h2.6c.45 0 .87-.07 1.25-.2Z M22 5.25v3.9c0 1.49-.76 2.61-2 3.05-.38.13-.8.2-1.25.2h-2.6l-2.89 1.93c-.43.28-1.01-.03-1.01-.54V12.4c-.97 0-1.79-.32-2.36-.89-.57-.57-.89-1.39-.89-2.36v-3.9c0-.45.07-.87.2-1.25.44-1.24 1.56-2 3.05-2h6.5C20.7 2 22 3.3 22 5.25ZM7.4 22h7.2M11 18.4V22 M18.495 7.25h.01M15.696 7.25h.009M12.895 7.25h.01"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // Message Icon
        'message1' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M17.98 10.79v4c0 .26-.01.51-.04.75-.23 2.7-1.82 4.04-4.75 4.04h-.4c-.25 0-.49.12-.64.32l-1.2 1.6c-.53.71-1.39.71-1.92 0l-1.2-1.6a.924.924 0 0 0-.64-.32h-.4C3.6 19.58 2 18.79 2 14.79v-4c0-2.93 1.35-4.52 4.04-4.75.24-.03.49-.04.75-.04h6.4c3.19 0 4.79 1.6 4.79 4.79Z M21.98 6.79v4c0 2.94-1.35 4.52-4.04 4.75.03-.24.04-.49.04-.75v-4c0-3.19-1.6-4.79-4.79-4.79h-6.4c-.26 0-.51.01-.75.04C6.27 3.35 7.86 2 10.79 2h6.4c3.19 0 4.79 1.6 4.79 4.79Z M13.495 13.25h.01M9.995 13.25h.01M6.495 13.25h.01"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // Message Icon
        'message2' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="m18.47 16.83.39 3.16c.1.83-.79 1.41-1.5.98l-4.19-2.49c-.46 0-.91-.03-1.35-.09A4.86 4.86 0 0 0 13 15.23c0-2.84-2.46-5.14-5.5-5.14-1.16 0-2.23.33-3.12.91-.03-.25-.04-.5-.04-.76C4.34 5.69 8.29 2 13.17 2S22 5.69 22 10.24c0 2.7-1.39 5.09-3.53 6.59Z M13 15.23c0 1.19-.44 2.29-1.18 3.16-.99 1.2-2.56 1.97-4.32 1.97l-2.61 1.55c-.44.27-1-.1-.94-.61l.25-1.97C2.86 18.4 2 16.91 2 15.23c0-1.76.94-3.31 2.38-4.23.89-.58 1.96-.91 3.12-.91 3.04 0 5.5 2.3 5.5 5.14Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // Message Icon
        'message' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M8.5 19H8c-4 0-6-1-6-6V8c0-4 2-6 6-6h8c4 0 6 2 6 6v5c0 4-2 6-6 6h-.5c-.31 0-.61.15-.8.4l-1.5 2c-.66.88-1.74.88-2.4 0l-1.5-2c-.16-.22-.53-.4-.8-.4Z M15.996 11h.01M11.995 11h.01M7.995 11h.008"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // Message Icon
        'coffee' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M17.79 10.47v7.32A4.21 4.21 0 0 1 13.58 22H6.21C3.89 22 2 20.11 2 17.79v-7.32a4.21 4.21 0 0 1 4.21-4.21h7.37c2.32 0 4.21 1.89 4.21 4.21ZM5.5 4V2.25M9.5 4V2.25M13.5 4V2.25M22 13.16c0 2.32-1.89 4.21-4.21 4.21V8.95A4.21 4.21 0 0 1 22 13.16ZM2 12h15.51"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // Check Icon
        'check3' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12.4191 7.72252C12.0501 7.72252 11.7482 8.02443 11.7482 8.39344V9.29918C11.7482 10.6477 10.6479 11.748 9.29931 11.748H4.79072C3.44216 11.748 2.34184 10.6477 2.34184 9.29918V4.79062C2.34184 3.44206 3.44216 2.34174 4.79072 2.34174H5.68975C6.05876 2.34174 6.36067 2.03982 6.36067 1.67082C6.36067 1.30181 6.05876 0.999893 5.68975 0.999893H4.79072C2.69744 0.999893 1 2.70405 1 4.79062V9.29918C1 11.3925 2.70415 13.0899 4.79072 13.0899H9.29931C11.3926 13.0899 13.09 11.3858 13.09 9.29918V8.39344C13.09 8.02443 12.7881 7.72252 12.4191 7.72252Z M3.87203 5.91127C3.61037 6.17293 3.61037 6.59561 3.87203 6.85727L6.05923 9.04447C6.30076 9.286 6.62952 9.42012 6.97169 9.42012H7.0522C7.4212 9.39999 7.76337 9.21891 7.99149 8.9237L12.2518 3.4423C12.48 3.14709 12.4263 2.7311 12.1378 2.50299C11.8426 2.27488 11.4266 2.32858 11.1985 2.61708L6.97169 8.05822L4.82474 5.91127C4.56308 5.64959 4.1404 5.64959 3.87874 5.91127H3.87203Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // Help Icon
        'help1' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 13.75c-.41 0-.75-.34-.75-.75V8c0-.41.34-.75.75-.75s.75.34.75.75v5c0 .41-.34.75-.75.75ZM12 16.999c-.13 0-.26-.03-.38-.08s-.23-.12-.33-.21c-.09-.1-.16-.2-.21-.33a.995.995 0 0 1-.08-.38c0-.13.03-.26.08-.38s.12-.23.21-.33c.1-.09.21-.16.33-.21a1 1 0 0 1 .76 0c.12.05.23.12.33.21.09.1.16.21.21.33.05.12.08.25.08.38s-.03.26-.08.38c-.05.13-.12.23-.21.33-.1.09-.21.16-.33.21-.12.05-.25.08-.38.08Z M12 22.75C6.07 22.75 1.25 17.93 1.25 12S6.07 1.25 12 1.25 22.75 6.07 22.75 12 17.93 22.75 12 22.75Zm0-20C6.9 2.75 2.75 6.9 2.75 12S6.9 21.25 12 21.25s9.25-4.15 9.25-9.25S17.1 2.75 12 2.75Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // Help Icon
        'notification6' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 6.44v3.33M12.02 2C8.34 2 5.36 4.98 5.36 8.66v2.1c0 .68-.28 1.7-.63 2.28l-1.27 2.12c-.78 1.31-.24 2.77 1.2 3.25a23.34 23.34 0 0 0 14.73 0 2.22 2.22 0 0 0 1.2-3.25l-1.27-2.12c-.35-.58-.63-1.61-.63-2.28v-2.1C18.68 5 15.68 2 12.02 2Z M15.33 18.82c0 1.83-1.5 3.33-3.33 3.33-.91 0-1.75-.38-2.35-.98-.6-.6-.98-1.44-.98-2.35"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // search1 Icon
        'search1' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M11.5 21a9.5 9.5 0 1 0 0-19 9.5 9.5 0 0 0 0 19ZM22 22l-2-2"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // search1 Icon
        'plus3' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M8 12h8M12 16V8M9 22h6c5 0 7-2 7-7V9c0-5-2-7-7-7H9C4 2 2 4 2 9v6c0 5 2 7 7 7Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // Notes
        'notes6' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="m21 16-6 6v-3c0-2 1-3 3-3h3Z M8 2v3M16 2v3M7 11h8M7 15h5M15 22H9c-5 0-6-2.06-6-6.18V9.65c0-4.7 1.67-5.96 5-6.15h8c3.33.18 5 1.45 5 6.15V16"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],
        // Notes
        'chat6' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M8.5 10.5h7M7 18.43h4l4.45 2.96a.997.997 0 0 0 1.55-.83v-2.13c3 0 5-2 5-5v-6c0-3-2-5-5-5H7c-3 0-5 2-5 5v6c0 3 2 5 5 5Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // search1 Icon
        'branch-round' => [
            'viewBox' => '0 0 20 20',
            'paths' => [
                '<path d="M14.0531 8.24232L11.5198 5.70898V14.2923M5.95312 11.759L8.48646 14.2923V5.70898 M9.9974 18.3327C14.5999 18.3327 18.3307 14.6018 18.3307 9.99935C18.3307 5.39685 14.5999 1.66602 9.9974 1.66602C5.3949 1.66602 1.66406 5.39685 1.66406 9.99935C1.66406 14.6018 5.3949 18.3327 9.9974 18.3327Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        //Home 3
        'home3' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="m9.02 2.84-5.39 4.2C2.73 7.74 2 9.23 2 10.36v7.41c0 2.32 1.89 4.22 4.21 4.22h11.58c2.32 0 4.21-1.9 4.21-4.21V10.5c0-1.21-.81-2.76-1.8-3.45l-6.18-4.33c-1.4-.98-3.65-.93-5 .12ZM12 17.99v-3"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        //Copy
        'Copy' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M16 12.9v4.2c0 3.5-1.4 4.9-4.9 4.9H6.9C3.4 22 2 20.6 2 17.1v-4.2C2 9.4 3.4 8 6.9 8h4.2c3.5 0 4.9 1.4 4.9 4.9z M22 6.9v4.2c0 3.5-1.4 4.9-4.9 4.9H16v-3.1C16 9.4 14.6 8 11.1 8H8V6.9C8 3.4 9.4 2 12.9 2h4.2C20.6 2 22 3.4 22 6.9z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        //json file
        'json_file' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M6.89 9c.98.49 1.82 1.23 2.43 2.15.35.52.35 1.19 0 1.71-.61.91-1.45 1.65-2.43 2.14M13 15h4 M9 22h6c5 0 7-2 7-7V9c0-5-2-7-7-7H9C4 2 2 4 2 9v6c0 5 2 7 7 7Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // Language
        'language' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M16.99 8.96H7.01M12 7.28v1.68M14.5 8.94c0 4.3-3.36 7.78-7.5 7.78 M17 16.72c-1.8 0-3.4-.96-4.55-2.47 M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        // Language
        'language1' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M16.99 8.96H7.01M12 7.28v1.68M14.5 8.94c0 4.3-3.36 7.78-7.5 7.78 M17 16.72c-1.8 0-3.4-.96-4.55-2.47 M9 22h6c5 0 7-2 7-7V9c0-5-2-7-7-7H9C4 2 2 4 2 9v6c0 5 2 7 7 7Z"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        //export6
        'export6' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 8V2l-2 2M12 2l2 2 M7 12c-4 0-4 1.79-4 4v1c0 2.76 0 5 5 5h8c4 0 5-2.24 5-5v-1c0-2.21 0-4-4-4-1 0-1.28.21-1.8.6l-1.02 1.08a2.999 2.999 0 0 1-4.37 0L8.8 12.6C8.28 12.21 8 12 7 12ZM5 12v-2c0-2.01 0-3.67 3-3.96M19 12v-2c0-2.01 0-3.67-3-3.96"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        //ShieldTick
        'ShieldTick' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M10.49 2.23 5.5 4.11c-1.15.43-2.09 1.79-2.09 3.01v7.43c0 1.18.78 2.73 1.73 3.44l4.3 3.21c1.41 1.06 3.73 1.06 5.14 0l4.3-3.21c.95-.71 1.73-2.26 1.73-3.44V7.12c0-1.23-.94-2.59-2.09-3.02l-4.99-1.87c-.85-.31-2.21-.31-3.04 0Z m9.05 11.87 1.61 1.61 4.3-4.3"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        //ShieldSlash
        'ShieldSlash' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="m7.84 20.02 1.59 1.19c1.41 1.06 3.73 1.06 5.14 0l4.3-3.21c.95-.71 1.73-2.26 1.73-3.44V7.12M18.98 4.34c-.15-.09-.31-.17-.47-.24l-4.99-1.87c-.83-.31-2.19-.31-3.02 0l-5 1.88c-1.15.43-2.09 1.79-2.09 3.01v7.43c0 1.18.78 2.73 1.73 3.44l.2.15M22 2 2 22"
    stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>
',
            ],
        ],

        'layered-interface' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M17.01 12.73a1.07 1.07 0 1 0 0-2.14 1.07 1.07 0 0 0 0 2.14Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M20 6v1.79c-.25-.03-.54-.05-.85-.05h-4.28c-2.14 0-2.85.71-2.85 2.85v5.11H6c-3.2 0-4-.8-4-4V6c0-3.2.8-4 4-4h10c3.2 0 4 .8 4 4ZM9 15.7V20M2 11.9h10M5.95 20H12" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M17.01 12.73a1.07 1.07 0 1 0 0-2.14 1.07 1.07 0 0 0 0 2.14Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M20 7.79c-.25-.03-.54-.05-.85-.05h-4.28c-2.14 0-2.85.71-2.85 2.85v8.56c0 2.14.71 2.85 2.85 2.85h4.28c2.14 0 2.85-.71 2.85-2.85v-8.56c0-1.83-.52-2.61-2-2.8Zm-2.99 2.8a1.071 1.071 0 0 1 0 2.14 1.071 1.071 0 0 1 0-2.14Zm0 8.56c-1.18 0-2.14-.96-2.14-2.14a2.142 2.142 0 0 1 3.54-1.62c.45.4.74.98.74 1.62 0 1.18-.96 2.14-2.14 2.14Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M19.15 17.01c0 1.18-.96 2.14-2.14 2.14-1.18 0-2.14-.96-2.14-2.14a2.142 2.142 0 0 1 3.54-1.62c.45.4.74.98.74 1.62ZM17.01 12.73a1.07 1.07 0 1 0 0-2.14 1.07 1.07 0 0 0 0 2.14Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'check-circle' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 22c5.5 0 10-4.5 10-10S17.5 2 12 2 2 6.5 2 12s4.5 10 10 10Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="m9 12 2 2 4-4" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'close-circle' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 22c5.5 0 10-4.5 10-10S17.5 2 12 2 2 6.5 2 12s4.5 10 10 10Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="m15 9-6 6M9 9l6 6" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'loading' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'cancel' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 22c5.5 0 10-4.5 10-10S17.5 2 12 2 2 6.5 2 12s4.5 10 10 10Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M15 9l-6 6M9 9l6 6" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'info-circle' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 22c5.5 0 10-4.5 10-10S17.5 2 12 2 2 6.5 2 12s4.5 10 10 10Z" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M12 16v-4M12 8h.01" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
            ],
        ],

        'print' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></path>',
                '<rect x="6" y="14" width="12" height="8" rx="1" stroke="' .
                $stroke .
                '" stroke-width="' .
                $strokeWidth .
                '" stroke-linecap="round" stroke-linejoin="round"></rect>',
            ],
        ],

        'attachment' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="m16 6-8.414 8.586a2 2 0 0 0 2.829 2.829l8.414-8.586a4 4 0 1 0-5.657-5.657l-8.379 8.551a6 6 0 1 0 8.485 8.485l8.379-8.551"
            stroke="' .
                $stroke .
                '"
            stroke-width="' .
                $strokeWidth .
                '"
            stroke-linecap="round"
            stroke-linejoin="round"></path>',
            ],
        ],

        'mic' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 19v3"
            stroke="' .
                $stroke .
                '"
            stroke-width="' .
                $strokeWidth .
                '"
            stroke-linecap="round"
            stroke-linejoin="round"></path>',
                '<path d="M19 10v2a7 7 0 0 1-14 0v-2"
            stroke="' .
                $stroke .
                '"
            stroke-width="' .
                $strokeWidth .
                '"
            stroke-linecap="round"
            stroke-linejoin="round"></path>',
                '<rect x="9" y="2" width="6" height="13" rx="3"
            stroke="' .
                $stroke .
                '"
            stroke-width="' .
                $strokeWidth .
                '"
            stroke-linecap="round"
            stroke-linejoin="round"></rect>',
            ],
        ],

        'smile' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<circle cx="12" cy="12" r="10"
            stroke="' .
                $stroke .
                '"
            stroke-width="' .
                $strokeWidth .
                '"
            stroke-linecap="round"
            stroke-linejoin="round"></circle>',
                '<path d="M8 14s1.5 2 4 2 4-2 4-2"
            stroke="' .
                $stroke .
                '"
            stroke-width="' .
                $strokeWidth .
                '"
            stroke-linecap="round"
            stroke-linejoin="round"></path>',
                '<line x1="9" x2="9.01" y1="9" y2="9"
            stroke="' .
                $stroke .
                '"
            stroke-width="' .
                $strokeWidth .
                '"
            stroke-linecap="round"
            stroke-linejoin="round"></line>',
                '<line x1="15" x2="15.01" y1="9" y2="9"
            stroke="' .
                $stroke .
                '"
            stroke-width="' .
                $strokeWidth .
                '"
            stroke-linecap="round"
            stroke-linejoin="round"></line>',
            ],
        ],
    ];

@endphp
@if (isset($icons[$name]))

    @php
        $iconData = $icons[$name];
        $viewBox = $iconData['viewBox'];
        $iconPaths = $iconData['paths'];

        // Merge additional classes
        $classes = trim('type-icon ' . $class);
    @endphp

    <svg {{ $attributes->merge(['class' => $classes]) }} xmlns="http://www.w3.org/2000/svg" width="{{ $iconWidth }}"
        height="{{ $iconHeight }}" viewBox="{{ $viewBox }}" fill="{{ $fill }}">
        @foreach ($iconPaths as $path)
            {!! $path !!}
        @endforeach
    </svg>
@else
    NotFound
@endif
