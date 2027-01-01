<?php

declare(strict_types=1);

namespace Malipopay\Resources;

use Malipopay\Filters;
use Malipopay\HttpClient;

class Sms
{
    private HttpClient $http;

    public function __construct(HttpClient $http)
    {
        $this->http = $http;
    }

    /**
     * Send a single SMS.
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function send(array $params): mixed
    {
        return $this->http->post('/api/v1/sms', $params);
    }

    /**
     * Send bulk SMS.
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function sendBulk(array $params): mixed
    {
        return $this->http->post('/api/v1/sms/bulk', $params);
    }

    /**
     * Schedule an SMS for later delivery.
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function schedule(array $params): mixed
    {
        return $this->http->post('/api/v1/sms/schedule', $params);
    }

    /**
     * List SMS messages.
     *
     * @param array<string, mixed>|null $params
     * @return mixed
     */
    public function list(?array $params = null): mixed
    {
        return $this->http->get('/api/v1/sms', Filters::paged($params));
    }

    /**
     * Get an SMS by ID.
     *
     * @return mixed
     */
    public function get(string $id): mixed
    {
        return $this->http->get('/api/v1/sms/' . urlencode($id));
    }

    /**
     * Search SMS messages.
     *
     * @param array<string, mixed> $params
     * @return mixed
     */
    public function search(array $params): mixed
    {
        return $this->http->get('/api/v1/sms/search', Filters::paged($params));
    }
}
