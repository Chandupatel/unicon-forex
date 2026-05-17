<?php

namespace App\Services\SunLync;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

/**
 * Low-level HTTP client for all SunLync API calls.
 *
 * All SunLync API interactions — regardless of module — must go through this
 * class. Never instantiate Guzzle directly in controllers or other services.
 *
 * Authentication : HTTP Basic Auth (SUNLYNC_USERNAME / SUNLYNC_PASSWORD)
 * Base URL       : {protocol}://{host}[:{port}]/slapi
 * ngrok header   : added automatically when SUNLYNC_SKIP_BROWSER_WARNING=true
 */
class SunLyncClient
{
    private Client $http;
    private string $baseUrl;
    private string $username;
    private string $password;
    private array  $defaultHeaders;

    public function __construct()
    {
        $cfg = config('sunlync');

        $this->baseUrl        = $this->buildBaseUrl($cfg);
        $this->username       = $cfg['username'];
        $this->password       = $cfg['password'];
        $this->defaultHeaders = $this->buildDefaultHeaders($cfg);

        // Do NOT set base_uri. Guzzle resolves paths starting with "/" against
        // base_uri using RFC 3986, which strips everything after the host —
        // so base_uri="https://host/slapi" + path="/users/foo" resolves to
        // "https://host/users/foo" (drops /slapi). We build the absolute URL
        // ourselves in send() to avoid this ambiguity entirely.
        $this->http = new Client([
            'timeout'         => $cfg['timeout'],
            'connect_timeout' => 10,
            'http_errors'     => false,
        ]);
    }

    /**
     * GET request to SunLync.
     *
     * @param  string  $path   Relative path e.g. "/clients/clientdetails"
     * @param  array   $query  Query-string key→value pairs
     */
    public function get(string $path, array $query = []): SunLyncResponse
    {
        return $this->send('GET', $path, ['query' => $query]);
    }

    /**
     * POST request to SunLync with a JSON body.
     *
     * @param  string  $path  Relative path e.g. "/users/register"
     * @param  array   $body  Request body (JSON-encoded)
     */
    public function post(string $path, array $body = []): SunLyncResponse
    {
        return $this->send('POST', $path, ['json' => $body]);
    }

    // -------------------------------------------------------------------------

    private function send(string $method, string $path, array $options = []): SunLyncResponse
    {
        $options['auth']    = [$this->username, $this->password];
        $options['headers'] = array_merge($this->defaultHeaders, $options['headers'] ?? []);

        $fullUrl = $this->baseUrl . $path;

        try {
            $response   = $this->http->request($method, $fullUrl, $options);
            $statusCode = $response->getStatusCode();
            $body       = json_decode((string) $response->getBody(), true) ?? [];

            $success = $statusCode >= 200 && $statusCode < 300;

            if (!$success) {
                Log::warning('SunLync non-2xx response', [
                    'method' => $method,
                    'url'    => $fullUrl,
                    'status' => $statusCode,
                    'body'   => $body,
                ]);
            }

            return new SunLyncResponse($success, $statusCode, $body, null);
        } catch (ConnectException $e) {
            Log::error('SunLync connection failed', [
                'method'  => $method,
                'url'     => $fullUrl,
                'message' => $e->getMessage(),
            ]);

            return new SunLyncResponse(false, 0, [], 'SunLync service is unreachable: ' . $e->getMessage());
        } catch (RequestException $e) {
            $statusCode = $e->hasResponse() ? $e->getResponse()->getStatusCode() : 0;
            $errorBody  = $e->hasResponse()
                ? (json_decode((string) $e->getResponse()->getBody(), true) ?? [])
                : [];

            Log::error('SunLync request error', [
                'method'  => $method,
                'url'     => $fullUrl,
                'status'  => $statusCode,
                'message' => $e->getMessage(),
            ]);

            return new SunLyncResponse(false, $statusCode, $errorBody, $e->getMessage());
        }
    }

    /**
     * Build base URL, omitting port when it matches the protocol default.
     */
    private function buildBaseUrl(array $cfg): string
    {
        $protocol  = $cfg['protocol'];
        $host      = $cfg['host'];
        $port      = (int) $cfg['port'];
        $basePath  = $cfg['base_path'];

        $isDefaultPort = ($protocol === 'https' && $port === 443)
                      || ($protocol === 'http'  && $port === 80);

        return $isDefaultPort
            ? "{$protocol}://{$host}{$basePath}"
            : "{$protocol}://{$host}:{$port}{$basePath}";
    }

    /**
     * Build headers that must be sent with every SunLync request.
     */
    private function buildDefaultHeaders(array $cfg): array
    {
        $headers = ['Accept' => 'application/json'];

        if (!empty($cfg['skip_browser_warning'])) {
            $headers['ngrok-skip-browser-warning'] = 'true';
        }

        return $headers;
    }
}
