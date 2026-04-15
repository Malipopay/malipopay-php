<?php

declare(strict_types=1);

namespace Malipopay\Resources;

use Malipopay\HttpClient;

class Transactions
{
    private HttpClient $http;

    public function __construct(HttpClient $http)
    {
        $this->http = $http;
    }

    /**
     * List transactions.
     *
     * @param array<string, mixed>|null $params
     * @return mixed
     */
    public function list(?array $params = null): mixed
    {
        return $this->http->get('/api/v1/transactions', $params);
    }

    /**
     * Get a transaction by ID.
     *
     * @return mixed
     */
    public function get(string $id): mixed
    {
        return $this->http->get('/api/v1/transactions/' . urlencode($id));
    }

    /**
     * Search transactions.
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function search(array $params): mixed
    {
        return $this->http->get('/api/v1/transactions/search', $params);
    }

    /**
     * Paginate transactions.
     *
     * @param array<string, mixed>|null $params
     * @return mixed
     */
    public function paginate(?array $params = null): mixed
    {
        return $this->http->get('/api/v1/transactions/pagination', $params);
    }

    /**
     * Get transaction tariffs.
     *
     * @return mixed
     */
    public function tariffs(): mixed
    {
        return $this->http->get('/api/v1/transactions/tariffs');
    }
}
