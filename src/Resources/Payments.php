<?php

declare(strict_types=1);

namespace Malipopay\Resources;

use Malipopay\Filters;
use Malipopay\HttpClient;

class Payments
{
    private HttpClient $http;

    public function __construct(HttpClient $http)
    {
        $this->http = $http;
    }

    /**
     * Initiate a payment.
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function initiate(array $params): mixed
    {
        return $this->http->post('/api/v1/payment', $params);
    }

    /**
     * Collect a payment (mobile money pull).
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function collect(array $params): mixed
    {
        return $this->http->post('/api/v1/payment/collection', $params);
    }

    /**
     * Disburse funds.
     * Needs a dashboard sign-in, not open to API keys yet.
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function disburse(array $params): mixed
    {
        return $this->http->post('/api/v1/payment/disbursement', $params);
    }

    /**
     * Pay now (instant payment).
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function payNow(array $params): mixed
    {
        return $this->http->post('/api/v1/payment/now', $params);
    }

    /**
     * Verify a payment by reference.
     *
     * @return mixed
     */
    public function verify(string $reference): mixed
    {
        return $this->http->get('/api/v1/payment/verify/' . urlencode($reference));
    }

    /**
     * Get a payment by reference.
     *
     * @return mixed
     */
    public function get(string $reference): mixed
    {
        return $this->http->get('/api/v1/payment/reference/' . urlencode($reference));
    }

    /**
     * List payments.
     *
     * @param array<string, mixed>|null $params
     * @return mixed
     */
    public function list(?array $params = null): mixed
    {
        return $this->http->get('/api/v1/payment', Filters::paged(Filters::dated($params)));
    }

    /**
     * Search payments.
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function search(array $params): mixed
    {
        return $this->http->get('/api/v1/payment/search', Filters::paged(Filters::dated($params)));
    }

    /**
     * Approve a payment.
     * Needs a dashboard sign-in, not open to API keys yet.
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function approve(array $params): mixed
    {
        return $this->http->post('/api/v1/payment/approve', $params);
    }

    /**
     * Confirm a payment approval.
     * Needs a dashboard sign-in, not open to API keys yet.
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function confirmApproval(array $params): mixed
    {
        return $this->http->post('/api/v1/payment/approve/confirm', $params);
    }

    /**
     * Retry a failed payment.
     *
     * @return mixed
     */
    public function retry(string $reference): mixed
    {
        return $this->http->get('/api/v1/payment/retry/' . urlencode($reference));
    }

    /**
     * Create a payment link.
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function createLink(array $params): mixed
    {
        return $this->http->post('/api/v1/payment/link', $params);
    }

    /**
     * Create a payment link (v2).
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function createLinkV2(array $params): mixed
    {
        return $this->http->put('/api/v1/payment', $params);
    }

    /**
     * Get payment dashboard summary.
     * Needs a dashboard sign-in, not open to API keys yet.
     *
     * @return mixed
     */
    public function dashboard(): mixed
    {
        return $this->http->get('/api/v1/payment/dashboard');
    }

    /**
     * Generate a payment report.
     * Needs a dashboard sign-in, not open to API keys yet.
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function report(array $params): mixed
    {
        return $this->http->post('/api/v1/payment/report', Filters::report($params));
    }
}
