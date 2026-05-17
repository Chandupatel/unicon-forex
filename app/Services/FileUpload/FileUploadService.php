<?php

namespace App\Services\FileUpload;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Centralised file upload service.
 *
 * Every file upload in the project must go through this class.
 * Never use Storage::put() or $file->store() directly in controllers.
 *
 * Usage:
 *   $result = app(FileUploadService::class)->upload(
 *       $request->file('profile_image'),
 *       FileUploadConstants::MODULE_PROFILES,
 *       FileUploadConstants::TYPE_IMAGE
 *   );
 *   if ($result->failed()) { ... }
 *   $user->update(['profile_image' => $result->path]);
 *
 * Storage:
 *   Files are stored at  {disk_root}/{module}/{uuid}.{ext}
 *   e.g. public/uploads/profiles/550e8400-e29b-41d4-a716.jpg
 *
 * Disk switching:
 *   Change UPLOAD_DISK in .env to 's3' for S3 — no code changes needed.
 */
class FileUploadService
{
    /**
     * Validate and store an uploaded file.
     *
     * @param  UploadedFile  $file    The file from $request->file(...)
     * @param  string        $module  Module key from FileUploadConstants::MODULE_*
     * @param  string        $type    Type key from FileUploadConstants::TYPE_*
     * @param  string|null   $disk    Override the default disk from config
     */
    public function upload(
        UploadedFile $file,
        string $module,
        string $type = FileUploadConstants::TYPE_IMAGE,
        ?string $disk = null
    ): FileUploadResult {
        $disk ??= config('upload.disk', 'upload_public');

        // 1. Validate MIME type
        $typeConfig   = config("upload.types.{$type}");
        $allowedMimes = $typeConfig['mimes'] ?? [];

        if (!in_array($file->getMimeType(), $allowedMimes, true)) {
            return new FileUploadResult(
                success: false,
                errorCode: FileUploadConstants::ERR_INVALID_TYPE,
                errorMessage: "File type '{$file->getMimeType()}' is not allowed. Allowed: " . implode(', ', $allowedMimes),
            );
        }

        // 2. Validate file size
        $maxKb    = $typeConfig['max_kb'] ?? 5120;
        $fileSizeKb = (int) ceil($file->getSize() / 1024);

        if ($fileSizeKb > $maxKb) {
            return new FileUploadResult(
                success: false,
                errorCode: FileUploadConstants::ERR_FILE_TOO_LARGE,
                errorMessage: "File size {$fileSizeKb} KB exceeds the maximum allowed {$maxKb} KB.",
            );
        }

        // 3. Build unique filename and target directory
        $extension  = strtolower($file->getClientOriginalExtension()) ?: $file->extension();
        $filename   = Str::uuid()->toString() . '.' . $extension;
        $moduleDir  = config("upload.modules.{$module}", $module);
        $storagePath = "{$moduleDir}/{$filename}";

        // 4. Store the file
        try {
            $stored = Storage::disk($disk)->putFileAs($moduleDir, $file, $filename);

            if ($stored === false) {
                Log::error('FileUploadService: Storage::putFileAs returned false', [
                    'disk'   => $disk,
                    'path'   => $storagePath,
                    'module' => $module,
                ]);

                return new FileUploadResult(
                    success: false,
                    errorCode: FileUploadConstants::ERR_STORE_FAILED,
                    errorMessage: 'File could not be saved. Please try again.',
                );
            }

            $url = Storage::disk($disk)->url($storagePath);

            return new FileUploadResult(
                success: true,
                path: $storagePath,
                url: $url,
                filename: $filename,
                disk: $disk,
                size: $file->getSize(),
                mime: $file->getMimeType(),
            );
        } catch (\Throwable $e) {
            Log::error('FileUploadService: unexpected exception during upload', [
                'message' => $e->getMessage(),
                'module'  => $module,
                'disk'    => $disk,
            ]);

            return new FileUploadResult(
                success: false,
                errorCode: FileUploadConstants::ERR_STORE_FAILED,
                errorMessage: 'File upload failed due to a server error.',
            );
        }
    }

    /**
     * Delete a previously uploaded file.
     *
     * @param  string       $path  The relative path stored in the database
     * @param  string|null  $disk  The disk used when the file was uploaded
     */
    public function delete(string $path, ?string $disk = null): bool
    {
        $disk ??= config('upload.disk', 'upload_public');

        try {
            if (!Storage::disk($disk)->exists($path)) {
                return true; // already gone — treat as success
            }

            return Storage::disk($disk)->delete($path);
        } catch (\Throwable $e) {
            Log::warning('FileUploadService: could not delete file', [
                'path'    => $path,
                'disk'    => $disk,
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Resolve the public URL for a stored file path.
     */
    public function url(string $path, ?string $disk = null): string
    {
        $disk ??= config('upload.disk', 'upload_public');
        return Storage::disk($disk)->url($path);
    }
}
