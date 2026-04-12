<?php

declare(strict_types=1);

namespace MaliPoPay;

use MaliPoPay\Exceptions\ApiException;
use MaliPoPay\Exceptions\AuthenticationException;
use MaliPoPay\Exceptions\ConnectionException;
use MaliPoPay\Exceptions\MaliPoPayException;
use MaliPoPay\Exceptions\NotFoundException;
use MaliPoPay\Exceptions\PermissionException;
use MaliPoPay\Exceptions\RateLimitException;
use MaliPoPay\Exceptions\ValidationException;

class HttpClient
{
    private string $baseUrl;
    private string $apiKey;
    private int $timeout;
    private int $retries;

    public function __construct(string $baseUrl, string $apiKey, int $timeout = 30, int $retries = 2)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->apiKey = $apiKey;
        $this->timeout = $timeout;
        $this->retries = $retries;
    }

    /**
     * @param array<string, mixed>|null $params
     * @return mixed
     */
    public function get(string $path, ?array $params = null): mixed
    {
        $url = $this->buildUrl($path, $params);
        return $this->request('GET', $url);
    }

    /**
     * @param array<string, mixed>|null $body
     * @return mixed
     */
    public function post(string $path, ?array $body = null): mixed
    {
        $url = $this->buildUrl($path);
        return $this->request('POST', $url, $body);
    }

    /**
     * @param array<string, mixed>|null $body
     * @return mixed
     */
    public function put(string $path, ?array $body = null): mixed
    {
        $url = $this->buildUrl($path);
        return $this->request('PUT', $url, $body);
    }

    /**
     * @return mixed
     */
    public function delete(string $path): mixed
    {
        $url = $this->buildUrl($path);
        return $this->request('DELETE', $url);
    }

    /**
     * @param array<string, mixed>|null $params
     */
    private function buildUrl(string $path, ?array $params = null): string
    {
        $url = $this->baseUrl . $path;

        if ($params !== null) {
            $filtered = array_filter($params, fn($v) => $v !== null);
            if (!empty($filtered)) {
                $url .= '?' . http_build_query($filtered);
            }
        }

        return $url;
    }

    /**
     * @param array<string, mixed>|null $body
     * @return mixed
     */
    private function request(string $method, string $url, ?array $body = null, int $attempt = 0): mixed
    {
        $ch = curl_init();

        $headers = [
            'apiToken: ' . $this->apiKey,
            'Accept: application/json',
        ];

        if ($body !== null && in_array($method, ['POST', 'PUT'], true)) {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_HEADER => true,
        ]);

        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $curlErrno = curl_errno($ch);

        if ($response === false || $curlErrno !== 0) {
            curl_close($ch);

            if ($attempt < $this->retries) {
                $delay = min(1000 * (2 ** $attempt), 10000);
                usleep($delay * 1000);
                return $this->request($method, $url, $body, $attempt + 1);
            }

            throw new ConnectionException(
                $curlError ?: 'Connection failed'
            );
        }

        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $responseHeaders = substr((string) $response, 0, $headerSize);
        $responseBody = substr((string) $response, $headerSize);

        curl_close($ch);

        if ($httpCode >= 400) {
            if ($attempt < $this->retries && $this->isRetryable($httpCode)) {
                $delay = min(1000 * (2 ** $attempt), 10000);
                usleep($delay * 1000);
                return $this->request($method, $url, $body, $attempt + 1);
            }

            throw $this->handleErrorResponse($httpCode, $responseBody, $responseHeaders);
        }

        $decoded = json_decode($responseBody, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return $responseBody;
        }

        return $decoded['data'] ?? $decoded;
    }

    private function handleErrorResponse(int $httpCode, string $body, string $headers): MaliPoPayException
    {
        $parsed = json_decode($body, true);
        $message = $parsed['message'] ?? "HTTP $httpCode error";

        return match ($httpCode) {
            401 => new AuthenticationException($message),
            403 => new PermissionException($message),
            404 => new NotFoundException($message),
            422 => new ValidationException($message, $parsed['fields'] ?? null),
            429 => new RateLimitException(
                $message,
                $this->parseRetryAfter($headers)
            ),
            default => new ApiException($message, $httpCode, $parsed['code'] ?? null),
        };
    }

    private function isRetryable(int $status): bool
    {
        return $status === 429 || $status >= 500;
    }

    private function parseRetryAfter(string $headers): ?int
    {
        if (preg_match('/retry-after:\s*(\d+)/i', $headers, $matches)) {
            return (int) $matches[1];
        }
        return null;
    }
}
