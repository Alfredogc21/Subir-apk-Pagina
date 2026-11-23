<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Tamaño máximo de un APK
    |--------------------------------------------------------------------------
    |
    | Expresado en kilobytes. PHP aplica además sus propios límites
    | (upload_max_filesize y post_max_size), que deben ser iguales o mayores.
    |
    */

    'max_size_kb' => (int) env('APK_MAX_SIZE_KB', 204800),

];
