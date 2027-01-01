<?php

declare(strict_types=1);

namespace Malipopay\Resources;

use Malipopay\Filters;
use Malipopay\HttpClient;

class Transactions
{
    private HttpClient $http;

    public function __construct(HttpClient $http)
    {
        $this->http = $http;
    }

    /**
     * List all transactions. The server reads no filters here: use paginate.
     * Needs a dashboard sign-in, not open to API keys yet.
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
     * Needs a dashboard sign-in, not open to API keys yet.
     *
     * @return mixed
     */
    public function get(string $id): mixed
    {
        return $this->http->get('/api/v1/transactions/' . urlencode($id));
    }

    /**
     * Search by text: query, page and limit. To filter by date or type, use paginate.
     * Needs a dashboard sign-in, not open to API keys yet.
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function search(array $params): mixed
    {
        return $this->http->get('/api/v1/transactions/search', Filters::paged($params));
    }

    /**
     * One page of transactions, in ['docs']. Filters: dateFrom, dateTo, type, search, accountId and more.
     * Needs a dashboard sign-in, not open to API keys yet.
     *
     * @param array<string, mixed>|null $params
     * @return mixed
     */
    public function paginate(?array $params = null): mixed
    {
        return $this->http->get('/api/v1/transactions/pagination', Filters::dated($params));
    }

    /**
     * The fee for an amount. The server needs all four, and refuses the call without them.
     *
     * @param array{amount: int|float, provider: string, category: 'C2B'|'B2C', network: 'on'|'off'}|null $params
     * @return mixed
     */
    public function tariffs(?array $params = null): mixed
    {
        return $this->http->get('/api/v1/transactions/tariffs', $params);
    }
}
