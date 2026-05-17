<?php

namespace App\Services\SunLync;

/**
 * Typed value object returned by SunLyncClient for every API call.
 *
 * Using a dedicated class instead of raw arrays prevents callers from having
 * to guess which keys exist and keeps error propagation explicit.
 */
readonly class SunLyncResponse
{
    public function __construct(
        public bool   $success,
        public int    $statusCode,
        public array  $data,
        public ?string $error,
    ) {}

    public function failed(): bool
    {
        return !$this->success;
    }
}
