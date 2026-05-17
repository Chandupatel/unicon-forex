<?php

namespace App\Services\FileUpload;

/**
 * Typed value object returned by FileUploadService for every upload attempt.
 *
 * On success  : success=true, path/url/filename/disk/size/mime are populated.
 * On failure  : success=false, errorCode/errorMessage explain the problem.
 */
readonly class FileUploadResult
{
    public function __construct(
        public bool    $success,
        public ?string $path         = null,  // relative path stored in DB
        public ?string $url          = null,  // full public URL
        public ?string $filename     = null,  // stored filename (uuid + ext)
        public ?string $disk         = null,  // Laravel filesystem disk name
        public ?int    $size         = null,  // file size in bytes
        public ?string $mime         = null,  // mime type
        public ?string $errorCode    = null,  // FileUploadConstants::ERR_*
        public ?string $errorMessage = null,
    ) {}

    public function failed(): bool
    {
        return !$this->success;
    }
}
