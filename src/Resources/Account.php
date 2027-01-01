<?php

declare(strict_types=1);

namespace Malipopay\Resources;

use Malipopay\HttpClient;

class Account
{
    private HttpClient $http;

    public function __construct(HttpClient $http)
    {
        $this->http = $http;
    }

    /**
     * List account transactions.
     * Needs a dashboard sign-in, not open to API keys yet.
     *
     * @param array<string, mixed>|null $params
     * @return mixed
     */
    public function transactions(?array $params = null): mixed
    {
        return $this->http->get('/api/v1/account/allTransaction', $params);
    }

    /**
     * Does not work yet: the server answers as if "search" were an id.
     * Needs a dashboard sign-in, not open to API keys yet.
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function searchTransactions(array $params): mixed
    {
        return $this->http->get('/api/v1/account/transaction/search', $params);
    }

    /**
     * Get a single account transaction.
     * Needs a dashboard sign-in, not open to API keys yet.
     *
     * @return mixed
     */
    public function getTransaction(string $id): mixed
    {
        return $this->http->get('/api/v1/account/transaction/' . urlencode($id));
    }

    /**
     * Get reconciliation data.
     *
     * @param array<string, mixed>|null $params
     * @return mixed
     */
    public function reconciliation(?array $params = null): mixed
    {
        return $this->http->get('/api/v1/account/reconciliation', $params);
    }

    /**
     * Does not work yet: the server answers as if "search" were a reference. Use reconciliation.
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function searchReconciliation(array $params): mixed
    {
        return $this->http->get('/api/v1/account/reconciliation/search', $params);
    }

    /**
     * Get a reconciliation entry by reference.
     *
     * @return mixed
     */
    public function getReconciliation(string $reference): mixed
    {
        return $this->http->get('/api/v1/account/reconciliation/' . urlencode($reference));
    }

    /**
     * Get financial position report.
     *
     * @param array<string, mixed>|null $params
     * @return mixed
     */
    public function financialPosition(?array $params = null): mixed
    {
        return $this->http->get('/api/v1/account/financialPosition', $params);
    }

    /**
     * Get income statement report.
     *
     * @param array<string, mixed>|null $params
     * @return mixed
     */
    public function incomeStatement(?array $params = null): mixed
    {
        return $this->http->get('/api/v1/account/incomeStatement', $params);
    }

    /**
     * Get general ledger report.
     *
     * @param array<string, mixed>|null $params
     * @return mixed
     */
    public function generalLedger(?array $params = null): mixed
    {
        return $this->http->get('/api/v1/account/generalLedger', $params);
    }

    /**
     * Get trial balance report.
     *
     * @param array<string, mixed>|null $params
     * @return mixed
     */
    public function trialBalance(?array $params = null): mixed
    {
        return $this->http->get('/api/v1/account/trialBalance', $params);
    }
}
