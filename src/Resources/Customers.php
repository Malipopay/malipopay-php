<?php

declare(strict_types=1);

namespace Malipopay\Resources;

use Malipopay\Filters;
use Malipopay\HttpClient;

class Customers
{
    private HttpClient $http;

    public function __construct(HttpClient $http)
    {
        $this->http = $http;
    }

    /**
     * Create a customer.
     * Needs a dashboard sign-in, not open to API keys yet.
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function create(array $params): mixed
    {
        return $this->http->post('/api/v1/customer', $params);
    }

    /**
     * List customers.
     * Needs a dashboard sign-in, not open to API keys yet.
     *
     * @param array<string, mixed>|null $params
     * @return mixed
     */
    public function list(?array $params = null): mixed
    {
        return $this->http->get('/api/v1/customer', Filters::paged(Filters::dated($params)));
    }

    /**
     * Get a customer by ID.
     *
     * @return mixed
     */
    public function get(string $id): mixed
    {
        return $this->http->get('/api/v1/customer/' . urlencode($id));
    }

    /**
     * Get a customer by customer number.
     *
     * @return mixed
     */
    public function getByNumber(string $customerNo): mixed
    {
        return $this->http->get('/api/v1/customer/number/' . urlencode($customerNo));
    }

    /**
     * Get a customer by phone number.
     *
     * @return mixed
     */
    public function getByPhone(string $phoneNumber): mixed
    {
        return $this->http->get('/api/v1/customer/phoneNumber/' . urlencode($phoneNumber));
    }

    /**
     * Search customers.
     * Needs a dashboard sign-in, not open to API keys yet.
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function search(array $params): mixed
    {
        return $this->http->get('/api/v1/customer/search', Filters::paged(Filters::dated($params)));
    }

    /**
     * Verify a customer by phone number.
     *
     * @return mixed
     */
    public function verify(string $phoneNumber): mixed
    {
        return $this->http->post('/api/v1/customer/verify', ['phoneNumber' => $phoneNumber]);
    }
}
