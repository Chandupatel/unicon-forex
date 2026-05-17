<?php

namespace App\Services\FileUpload;

/**
 * Named constants used across the file-upload service.
 *
 * Never hard-code these values in controllers or models.
 * Runtime limits are read from config/upload.php, not from here —
 * these constants are for type names and error codes only.
 */
final class FileUploadConstants
{
    // Upload type keys (must match config/upload.php → types)
    const TYPE_IMAGE    = 'image';
    const TYPE_DOCUMENT = 'document';

    // Module keys (must match config/upload.php → modules)
    const MODULE_PROFILES  = 'profiles';
    const MODULE_DOCUMENTS = 'documents';
    const MODULE_MISC      = 'misc';

    // Error codes returned in FileUploadResult
    const ERR_INVALID_TYPE = 'invalid_type';
    const ERR_FILE_TOO_LARGE = 'file_too_large';
    const ERR_STORE_FAILED   = 'store_failed';
}
