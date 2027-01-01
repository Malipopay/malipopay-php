<?php

declare(strict_types=1);

namespace Malipopay\Resources;

use Malipopay\Filters;
use Malipopay\HttpClient;

class Invoices
{
    private HttpClient $http;

    public function __construct(HttpClient $http)
    {
        $this->http = $http;
    }

    /**
     * Create an invoice.
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function create(array $params): mixed
    {
        return $this->http->post('/api/v1/invoice', $params);
    }

    /**
     * List invoices.
     *
     * @param array<string, mixed>|null $params
     * @return mixed
     */
    public function list(?array $params = null): mixed
    {
        return $this->http->get('/api/v1/invoice', Filters::paged($params));
    }

    /**
     * Get an invoice by ID.
     *
     * @return mixed
     */
    public function get(string $id): mixed
    {
        return $this->http->get('/api/v1/invoice/' . urlencode($id));
    }

    /**
     * Get an invoice by invoice number.
     *
     * @return mixed
     */
    public function getByNumber(string $invoiceNo): mixed
    {
        return $this->http->get('/api/v1/invoice/invoice/' . urlencode($invoiceNo));
    }

    /**
     * Update an invoice.
     * Needs a dashboard sign-in, not open to API keys yet.
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function update(string $id, array $params): mixed
    {
        return $this->http->put('/api/v1/invoice/' . urlencode($id), $params);
    }

    /**
     * Record a payment against an invoice.
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function recordPayment(array $params): mixed
    {
        return $this->http->post('/api/v1/invoice/record-payment', $params);
    }

    /**
     * Approve a draft invoice.
     * Needs a dashboard sign-in, not open to API keys yet.
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function approveDraft(array $params): mixed
    {
        return $this->http->post('/api/v1/invoice/approve-draft', $params);
    }

    /**
     * Get the next invoice number.
     * Needs a dashboard sign-in, not open to API keys yet.
     *
     * @return mixed
     */
    public function nextInvoiceNo(): mixed
    {
        return $this->http->get('/api/v1/invoice/next-invoice-no');
    }

    /**
     * Get invoice dashboard summary.
     * Needs a dashboard sign-in, not open to API keys yet.
     *
     * @return mixed
     */
    public function dashboard(): mixed
    {
        return $this->http->get('/api/v1/invoice/dashboard');
    }
}
