<?php

declare(strict_types=1);

namespace Malipopay;

use Malipopay\Resources\Account;
use Malipopay\Resources\Customers;
use Malipopay\Resources\Invoices;
use Malipopay\Resources\Payments;
use Malipopay\Resources\Products;
use Malipopay\Resources\References;
use Malipopay\Resources\Sms;
use Malipopay\Resources\Transactions;
use Malipopay\Webhooks\WebhookVerifier;

class Malipopay
{
    private const BASE_URLS = [
        'production' => 'https://core-prod.malipopay.co.tz',
        'uat' => 'https://core-uat.malipopay.co.tz',
    ];

    public readonly Payments $payments;
    public readonly Customers $customers;
    public readonly Invoices $invoices;
    public readonly Products $products;
    public readonly Transactions $transactions;
    public readonly Account $account;
    public readonly Sms $sms;
    public readonly References $references;
    public readonly WebhookVerifier $webhooks;

    private HttpClient $http;

    /**
     * @param string $apiKey Your Malipopay API key
     * @param array{
     *     environment?: 'production'|'uat',
     *     base_url?: string,
     *     timeout?: int,
     *     retries?: int,
     *     webhook_secret?: string,
     * } $options `timeout` is how long to wait for an answer, in seconds, for every
     *            call (default 30 for a read, 65 for everything sent once).
     *            `retries` is how often a read is repeated (default 2). It is for
     *            reads only: a payment, and every other call that creates, sends or
     *            changes something, is sent once whatever you set.
     */
    public function __construct(string $apiKey, array $options = [])
    {
        if (empty($apiKey)) {
            throw new \InvalidArgumentException(
                'Malipopay API key is required. Get yours at https://app.malipopay.co.tz'
            );
        }

        $environment = $options['environment'] ?? 'production';
        $baseUrl = $options['base_url'] ?? (self::BASE_URLS[$environment] ?? self::BASE_URLS['production']);
        $timeout = $options['timeout'] ?? null;
        $retries = $options['retries'] ?? null;

        $this->http = new HttpClient($baseUrl, $apiKey, $timeout, $retries);

        $this->payments = new Payments($this->http);
        $this->customers = new Customers($this->http);
        $this->invoices = new Invoices($this->http);
        $this->products = new Products($this->http);
        $this->transactions = new Transactions($this->http);
        $this->account = new Account($this->http);
        $this->sms = new Sms($this->http);
        $this->references = new References($this->http);
        $this->webhooks = new WebhookVerifier($options['webhook_secret'] ?? null);
    }
}
