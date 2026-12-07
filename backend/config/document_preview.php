<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Editor provider
    |--------------------------------------------------------------------------
    |
    | Which in-browser editor DCMS integrates with, if any. Allowed values:
    | 'none' (default), 'onlyoffice', 'zetaoffice'. Only 'none' is implemented.
    | Any other value is treated as 'not available': downloads are refused and
    | nothing is exposed. No warning is logged. Unknown values are not coerced
    | to 'none'.
    |
    */

    'editor_provider' => env('DOCUMENT_EDITOR_PROVIDER', 'none'),

    /*
    |--------------------------------------------------------------------------
    | LibreOffice path (Windows Host)
    |--------------------------------------------------------------------------
    |
    | Path to the soffice.exe that runs the headless DOCX/XLSX -> PDF conversion
    | for read-only preview. Empty or missing means the converter is unavailable
    | and DOCX/XLSX preview returns the existing 415 response.
    |
    | On the Windows Host this is typically:
    |   C:\Program Files\LibreOffice\program\soffice.exe
    |
    | Set DOCUMENT_PREVIEW_LIBREOFFICE_PATH in .env. Do not commit a value here.
    | Example .env line:
    |   DOCUMENT_PREVIEW_LIBREOFFICE_PATH="C:\Program Files\LibreOffice\program\soffice.exe"
    |
    */

    'libreoffice_path' => env('DOCUMENT_PREVIEW_LIBREOFFICE_PATH', ''),

    /*
    |--------------------------------------------------------------------------
    | LibreOffice profile folder
    |--------------------------------------------------------------------------
    |
    | One dedicated, persistent LibreOffice user profile folder for DCMS, reused
    | by every conversion. A fresh profile each time makes every conversion slow
    | (the first test with a fresh profile took about 10 seconds). Because
    | conversions run one at a time, a single shared profile is safe.
    |
    | Set DOCUMENT_PREVIEW_LIBREOFFICE_PROFILE in .env. Do not commit a value here.
    | Example .env line:
    |   DOCUMENT_PREVIEW_LIBREOFFICE_PROFILE="C:\ProgramData\DCMS\LibreOfficeProfile"
    |
    */

    'libreoffice_profile' => env('DOCUMENT_PREVIEW_LIBREOFFICE_PROFILE', ''),

    /*
    |--------------------------------------------------------------------------
    | Temp folder for converted PDFs
    |--------------------------------------------------------------------------
    |
    | Dedicated temp folder outside public and record storage for the converted
    | PDFs. Random unguessable names are used for each file. The converted PDF
    | is deleted immediately after it has been served, and a cleanup job removes
    | leftovers older than the configured age.
    |
    | Set DOCUMENT_PREVIEW_TEMP_PATH in .env. Do not commit a value here.
    | Example .env line:
    |   DOCUMENT_PREVIEW_TEMP_PATH="C:\ProgramData\DCMS\DocumentPreviewTemp"
    |
    */

    'temp_path' => env('DOCUMENT_PREVIEW_TEMP_PATH', ''),

    /*
    |--------------------------------------------------------------------------
    | Cleanup age
    |--------------------------------------------------------------------------
    |
    | Temp files older than this are removed by the scheduled and startup
    | cleanup. Given in seconds. The default keeps leftovers for 1 hour.
    |
    */

    'cleanup_old_seconds' => (int) env('DOCUMENT_PREVIEW_CLEANUP_OLD_SECONDS', 3600),

    /*
    |--------------------------------------------------------------------------
    | Conversion timeout
    |--------------------------------------------------------------------------
    |
    | Maximum wall-clock seconds a single conversion may run before it is
    | treated as a failure and the converter returns 415.
    |
    | Set DOCUMENT_PREVIEW_CONVERSION_TIMEOUT in .env. Do not commit a value here.
    | Example .env line:
    |   DOCUMENT_PREVIEW_CONVERSION_TIMEOUT=120
    |
    */

    'conversion_timeout_seconds' => (int) env('DOCUMENT_PREVIEW_CONVERSION_TIMEOUT', 120),
];
