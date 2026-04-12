<?php

declare(strict_types=1);

namespace MaliPoPay\Resources;

use MaliPoPay\HttpClient;

class References
{
    private HttpClient $http;

    public function __construct(HttpClient $http)
    {
        $this->http = $http;
    }

    /**
     * Get list of banks.
     *
     * @return mixed
     */
    public function banks(): mixed
    {
        return $this->http->get('/api/v1/banks');
    }

    /**
     * Get list of institutions.
     *
     * @return mixed
     */
    public function institutions(): mixed
    {
        return $this->http->get('/api/v1/institutions');
    }

    /**
     * Get list of currencies.
     *
     * @return mixed
     */
    public function currencies(): mixed
    {
        return $this->http->get('/api/v1/currency');
    }

    /**
     * Get list of countries.
     *
     * @return mixed
     */
    public function countries(): mixed
    {
        return $this->http->get('/api/v1/countries');
    }

    /**
     * Get list of business types.
     *
     * @return mixed
     */
    public function businessTypes(): mixed
    {
        return $this->http->get('/api/v1/businessType');
    }

    /**
     * Get list of organizational types.
     *
     * @return mixed
     */
    public function organizationalTypes(): mixed
    {
        return $this->http->get('/api/v1/organizationalType');
    }
}
