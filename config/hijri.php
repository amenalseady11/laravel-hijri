<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Calendar
    |--------------------------------------------------------------------------
    |
    | "islamic-umalqura" is the official calendar of Saudi Arabia and the
    | default. "islamic-civil" (tabular) and "islamic" (astronomical) are
    | also supported by ICU if your project needs them.
    |
    */

    'calendar' => 'islamic-umalqura',

    /*
    |--------------------------------------------------------------------------
    | Default locale
    |--------------------------------------------------------------------------
    |
    | Used for month and day names when you don't pass a locale. Any ICU
    | locale works: "ar", "ar_SA", "en", "ur", "tr", "id" and so on. Set it
    | to null to follow the application's locale.
    |
    */

    'locale' => null,

    /*
    |--------------------------------------------------------------------------
    | Digits
    |--------------------------------------------------------------------------
    |
    | "latin" prints 1448, "arabic" prints ١٤٤٨. "auto" lets the locale decide
    | (Arabic locales print Arabic-Indic digits).
    |
    */

    'numerals' => 'latin',

    /*
    |--------------------------------------------------------------------------
    | Time zone
    |--------------------------------------------------------------------------
    |
    | The Hijri day changes at midnight in this time zone. Null uses the
    | application time zone.
    |
    */

    'timezone' => null,

    /*
    |--------------------------------------------------------------------------
    | Default format
    |--------------------------------------------------------------------------
    |
    | An ICU date pattern. "d MMMM y" gives "23 جمادى الآخرة 1448".
    |
    */

    'format' => 'd MMMM y',

];
