<?php

return [
    /*
    |--------------------------------------------------------------------------
    | File Upload Configuration
    |--------------------------------------------------------------------------
    | All file uploads in the project must go through FileUploadService.
    | This config controls allowed types, size limits, storage disk, and the
    | per-module upload directories.
    |
    | Disk "upload_public" (defined in config/filesystems.php) stores directly
    | under public/uploads/ — no storage:link required, works on all platforms.
    */

    'disk' => env('UPLOAD_DISK', 'upload_public'),

    /*
    |--------------------------------------------------------------------------
    | Module Directory Map
    |--------------------------------------------------------------------------
    | Add a new entry here when a new uploadable entity is introduced.
    | Files are stored as:  {disk_root}/{module_dir}/{unique_filename}
    */
    'modules' => [
        'profiles'  => 'profiles',
        'documents' => 'documents',
        'misc'      => 'misc',
    ],

    /*
    |--------------------------------------------------------------------------
    | Type Profiles
    |--------------------------------------------------------------------------
    | Each type defines allowed MIME types and the max size in kilobytes.
    */
    'types' => [
        'image' => [
            'mimes'      => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
            'extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
            'max_kb'     => (int) env('UPLOAD_MAX_IMAGE_KB', 5120),  // 5 MB
        ],
        'document' => [
            'mimes'      => ['application/pdf'],
            'extensions' => ['pdf'],
            'max_kb'     => (int) env('UPLOAD_MAX_DOC_KB', 10240),  // 10 MB
        ],
    ],
];
