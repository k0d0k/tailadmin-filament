<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Supported languages
    |--------------------------------------------------------------------------
    |
    | Every locale offered by the panel language switcher. `dir` drives the
    | document direction so Arabic automatically renders right-to-left.
    |
    */

    'locales' => [
        'id' => ['label' => 'Indonesia', 'native' => 'Bahasa Indonesia', 'dir' => 'ltr'],
        'en' => ['label' => 'English', 'native' => 'English', 'dir' => 'ltr'],
        'ar' => ['label' => 'Arabic', 'native' => 'العربية', 'dir' => 'rtl'],
    ],

    'default_locale' => 'id',

    /*
    |--------------------------------------------------------------------------
    | Skins
    |--------------------------------------------------------------------------
    |
    | Colour themes applied at runtime through the `data-skin` attribute. The
    | `color` value is only used to paint the swatch in the picker, the actual
    | palette lives in resources/css/app.css.
    |
    */

    'skins' => [
        'indigo' => ['label' => 'Indigo & Cloud', 'color' => '#465fff'],
        'white' => ['label' => 'White', 'color' => '#334155'],
        'hijau' => ['label' => 'Emerald & Ivory', 'color' => '#10b981'],
        'baby-blue' => ['label' => 'Modern Navy & Slate', 'color' => '#2563eb'],
        'teal' => ['label' => 'Teal & Mist', 'color' => '#14b8a6'],
        'maroon' => ['label' => 'Merah Maroon', 'color' => '#9f1239'],
    ],

    'default_skin' => 'indigo',

    /*
    |--------------------------------------------------------------------------
    | Colour mode
    |--------------------------------------------------------------------------
    |
    | One of light, dark or system. `system` follows the operating system
    | preference and updates live when it changes.
    |
    */

    'modes' => ['light', 'dark', 'system'],

    'default_mode' => 'system',

    /*
    |--------------------------------------------------------------------------
    | Fonts
    |--------------------------------------------------------------------------
    |
    | Font choices offered in the appearance settings. `stack` becomes the CSS
    | font-family applied through the `--app-font-sans` variable while `google`
    | is the Google Fonts family query used to load the font on demand.
    |
    */

    'fonts' => [
        'inter' => ['label' => 'Inter', 'stack' => "'Inter', ui-sans-serif, system-ui, sans-serif", 'google' => 'Inter:wght@400;500;600;700'],
        'poppins' => ['label' => 'Poppins', 'stack' => "'Poppins', ui-sans-serif, system-ui, sans-serif", 'google' => 'Poppins:wght@400;500;600;700'],
        'nunito' => ['label' => 'Nunito', 'stack' => "'Nunito', ui-sans-serif, system-ui, sans-serif", 'google' => 'Nunito:wght@400;500;600;700'],
        'roboto' => ['label' => 'Roboto', 'stack' => "'Roboto', ui-sans-serif, system-ui, sans-serif", 'google' => 'Roboto:wght@400;500;700'],
        'system' => ['label' => 'Sistem', 'stack' => "ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif", 'google' => null],
    ],

    'default_font' => 'inter',

    /*
    |--------------------------------------------------------------------------
    | Font size
    |--------------------------------------------------------------------------
    |
    | Base root font size. Tailwind sizes are rem based, so this scales the
    | whole panel without touching any individual component.
    |
    */

    'font_sizes' => [
        'sm' => ['label' => 'Kecil', 'value' => '14px'],
        'md' => ['label' => 'Sedang', 'value' => '15px'],
        'lg' => ['label' => 'Besar', 'value' => '16px'],
        'xl' => ['label' => 'Ekstra Besar', 'value' => '17px'],
    ],

    'default_font_size' => 'lg',

    /*
    |--------------------------------------------------------------------------
    | Layout options
    |--------------------------------------------------------------------------
    */

    'sidebar_styles' => ['expanded' => 'Terbuka', 'collapsed' => 'Terkuncup'],

    'default_sidebar' => 'expanded',

    'content_widths' => ['fluid' => 'Penuh', 'boxed' => 'Kotak'],

    'default_content_width' => 'fluid',

];
