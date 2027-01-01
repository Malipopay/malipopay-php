<?php

declare(strict_types=1);

namespace Malipopay\Resources;

use Malipopay\Filters;
use Malipopay\HttpClient;

class Products
{
    private HttpClient $http;

    public function __construct(HttpClient $http)
    {
        $this->http = $http;
    }

    /**
     * Create a product.
     * Needs a dashboard sign-in, not open to API keys yet.
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function create(array $params): mixed
    {
        return $this->http->post('/api/v1/product', $params);
    }

    /**
     * List products.
     *
     * @param array<string, mixed>|null $params
     * @return mixed
     */
    public function list(?array $params = null): mixed
    {
        return $this->http->get('/api/v1/product', Filters::paged($params));
    }

    /**
     * Get a product by ID.
     *
     * @return mixed
     */
    public function get(string $id): mixed
    {
        return $this->http->get('/api/v1/product/' . urlencode($id));
    }

    /**
     * Get a product by product number.
     *
     * @return mixed
     */
    public function getByNumber(string $productNo): mixed
    {
        return $this->http->get('/api/v1/product/product/' . urlencode($productNo));
    }

    /**
     * Update a product.
     * Needs a dashboard sign-in, not open to API keys yet.
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function update(array $params): mixed
    {
        return $this->http->put('/api/v1/product', $params);
    }
}
