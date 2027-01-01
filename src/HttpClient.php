<?php

declare(strict_types=1);

namespace Malipopay;

use Malipopay\Exceptions\ApiException;
use Malipopay\Exceptions\AuthenticationException;
use Malipopay\Exceptions\ConnectionException;
use Malipopay\Exceptions\MalipopayException;
use Malipopay\Exceptions\NotFoundException;
use Malipopay\Exceptions\PermissionException;
use Malipopay\Exceptions\RateLimitException;
use Malipopay\Exceptions\ValidationException;

class HttpClient
{
    private const READ_RETRIES = 2;
    private const READ_TIMEOUT = 30;
    /**
     * The server gives up after 60 seconds and says so with a 504. Waiting a
     * little longer gets that answer, instead of both sides giving up at once.
     */
    private const SEND_TIMEOUT = 65;

    private string $baseUrl;
    private string $apiKey;
    private ?int $timeout;
    private int $retries;

    /**
     * @param int|null $timeout In seconds, for every call (null: 30 for a read, 65
     *                          for the rest).
     * @param int|null $retries For reads only (null: 2). Everything else is
     *                          sent once.
     */
    public function __construct(string $baseUrl, string $apiKey, ?int $timeout = null, ?int $retries = null)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->apiKey = $apiKey;
        $this->timeout = $timeout;
        $this->retries = $retries ?? self::READ_RETRIES;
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
            CURLOPT_TIMEOUT => $this->timeoutFor($method, $url),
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

            if ($attempt < $this->retriesFor($method, $url)) {
                $delay = min(1000 * (2 ** $attempt), 10000);
                usleep($delay * 1000);
                return $this->request($method, $url, $body, $attempt + 1);
            }

            throw $this->unanswered($curlError ?: 'Connection failed', $method, $url);
        }

        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $responseHeaders = substr((string) $response, 0, $headerSize);
        $responseBody = substr((string) $response, $headerSize);

        curl_close($ch);

        if ($httpCode >= 400) {
            if ($attempt < $this->retriesFor($method, $url) && $this->isRetryable($httpCode)) {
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

    private function handleErrorResponse(int $httpCode, string $body, string $headers): MalipopayException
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

    /**
     * Only reads are repeated, whatever the merchant set.
     *
     * A 429 follows the same rule. Nothing is created when the rate limit
     * answers, but it asks for a 60 second wait, so repeating after a second or
     * two only adds refused requests. On payments->retry it means a prompt is
     * already out.
     */
    private function retriesFor(string $method, string $url): int
    {
        return $this->isRead($method, $url) ? $this->retries : 0;
    }

    private function timeoutFor(string $method, string $url): int
    {
        return $this->timeout ?? ($this->isRead($method, $url) ? self::READ_TIMEOUT : self::SEND_TIMEOUT);
    }

    /**
     * Whether a request only reads, so that sending it again changes nothing.
     * The HTTP method is not enough: GET /payment/retry/{reference} sends the
     * payer a new prompt.
     */
    private function isRead(string $method, string $url): bool
    {
        return $method === 'GET' && !str_contains($this->pathOf($url), '/payment/retry/');
    }

    private function pathOf(string $url): string
    {
        return explode('?', substr($url, strlen($this->baseUrl)))[0];
    }

    /**
     * The error for a request that got no answer and may have been carried out.
     */
    private function unanswered(string $message, string $method, string $url): ConnectionException
    {
        if ($this->isRead($method, $url)) {
            return new ConnectionException($message);
        }

        $advice = str_contains($this->pathOf($url), '/payment')
            ? 'The payment may exist: check its status by reference before trying again.'
            : 'The request may have been carried out: check before trying again.';

        return new ConnectionException(rtrim($message, '.') . '. ' . $advice);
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
