<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Locales
    |--------------------------------------------------------------------------
    |
    | The only list of allowed languages, read by `SetLocale` and reported by
    | `/version`. The default is `app.locale`.
    |
    */

    'locales' => ['cs', 'en'],

    /*
    |--------------------------------------------------------------------------
    | Build
    |--------------------------------------------------------------------------
    |
    | Short hash of the commit the image was built from, passed by CI and
    | absent in development. `/version` returns it and a backup records it.
    |
    */

    'build' => env('FREENETIS_BUILD'),

    /*
    |--------------------------------------------------------------------------
    | Legacy conversion
    |--------------------------------------------------------------------------
    |
    | Decisions on the blocking findings of the conversion, written by
    | `freenetis:migrate-from-legacy` and read by the preflight. It belongs to
    | the installation, not the repository.
    |
    */

    'legacy_resolutions' => env('FREENETIS_LEGACY_RESOLUTIONS', storage_path('app/legacy/resolutions.json')),

    // Import protocol: counts only, no row content.
    'legacy_protocol' => env('FREENETIS_LEGACY_PROTOCOL', storage_path('app/legacy/import-protocol.json')),

    // File transfer manifest: what lay on the legacy disk and its key in the new storage.
    'legacy_files_manifest' => env('FREENETIS_LEGACY_FILES_MANIFEST', storage_path('app/legacy/files.json')),

];
