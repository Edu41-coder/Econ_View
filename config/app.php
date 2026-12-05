<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'name' => Env::get('APP_NAME', 'Econ View'),
    'env' => Env::get('APP_ENV', 'production'),
    'debug' => Env::bool('APP_DEBUG', false),
    'url' => rtrim(Env::get('APP_URL', 'http://localhost'), '/'),
    'key' => Env::get('APP_KEY', ''),
    'locale' => Env::get('APP_LOCALE', 'es'),
    'python_binary' => Env::get('PYTHON_BINARY', 'python'),
    'python_timeout' => Env::int('PYTHON_TIMEOUT', 120),
    'max_upload_mb' => Env::int('MAX_UPLOAD_MB', 25),
    'max_import_rows' => Env::int('MAX_IMPORT_ROWS', 200000),
    'max_import_sheets' => Env::int('MAX_IMPORT_SHEETS', 20),
    // Documentos (PDF, texto, Python, Jupyter) y ZIP.
    'document_max_mb' => Env::int('DOCUMENT_MAX_MB', 20),
    'zip_max_files' => Env::int('ZIP_MAX_FILES', 200),
    'zip_max_mb' => Env::int('ZIP_MAX_MB', 200),
];

