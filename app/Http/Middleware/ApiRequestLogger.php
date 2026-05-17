<?php

namespace App\Http\Middleware;

use App\Models\ApiLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs every API request and its response to the api_logs table.
 *
 * Attach to any route group that should be audited. Logging failures are
 * caught silently so that a broken DB write never kills the API response.
 *
 * Sensitive fields stripped from request:  password, password_confirmation
 * Sensitive fields masked in response:     token (shows first 6 chars only)
 */
class ApiRequestLogger
{
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);

        $response = $next($request);

        $durationMs = (int) round((microtime(true) - $startTime) * 1000);

        $this->writeLog($request, $response, $durationMs);

        return $response;
    }

    private function writeLog(Request $request, Response $response, int $durationMs): void
    {
        try {
            $requestPayload = $request->except(['password', 'password_confirmation', 'current_password']);

            $responseBody = json_decode($response->getContent(), true);

            // Partially mask bearer tokens before storing
            if (isset($responseBody['data']['token'])) {
                $token = $responseBody['data']['token'];
                $responseBody['data']['token'] = Str::limit($token, 6, '***');
            }

            ApiLog::create([
                'user_id'          => $request->user()?->id,
                'version'          => $this->extractVersion($request->path()),
                'module'           => $this->extractModule($request->path()),
                'endpoint'         => $request->path(),
                'method'           => $request->method(),
                'request_payload'  => !empty($requestPayload) ? $requestPayload : null,
                'response_payload' => $responseBody,
                'status_code'      => $response->getStatusCode(),
                'error_message'    => $response->getStatusCode() >= 400
                    ? ($responseBody['message'] ?? null)
                    : null,
                'ip_address'       => $request->ip(),
                'user_agent'       => $request->userAgent(),
                'duration_ms'      => $durationMs,
            ]);
        } catch (\Throwable $e) {
            // Never let logging break the API response
            \Illuminate\Support\Facades\Log::warning('ApiRequestLogger write failed: ' . $e->getMessage());
        }
    }

    /**
     * Extract API version from path, e.g. "api/v1/auth/login" → "v1".
     */
    private function extractVersion(string $path): string
    {
        if (preg_match('#^api/(v\d+)#i', $path, $matches)) {
            return strtolower($matches[1]);
        }

        return 'v1';
    }

    /**
     * Extract module segment from path, e.g. "api/v1/auth/login" → "auth".
     */
    private function extractModule(string $path): ?string
    {
        $parts = explode('/', ltrim($path, '/'));
        // api / v1 / {module} / action
        return $parts[2] ?? null;
    }
}
