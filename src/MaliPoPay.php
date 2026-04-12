<?php

declare(strict_types=1);

namespace MaliPoPay;

use MaliPoPay\Resources\Account;
use MaliPoPay\Resources\Customers;
use MaliPoPay\Resources\Invoices;
use MaliPoPay\Resources\Payments;
use MaliPoPay\Resources\Products;
use MaliPoPay\Resources\References;
use MaliPoPay\Resources\Sms;
use MaliPoPay\Resources\Transactions;
use MaliPoPay\Webhooks\WebhookVerifier;

class MaliPoPay
{
    private const BASE_URLS = [
        'production' => 'https://core-prod.malipopay.co.tz',
        'uat' => 'https://core-uat.malipopay.co.tz',
    ];

    private const DEFAULT_TIMEOUT = 30;
    private const DEFAULT_RETRIES = 2;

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
     * @param string $apiKey Your MaliPoPay API key
     * @param array{
     *     environment?: 'production'|'uat',
     *     base_url?: string,
     *     timeout?: int,
     *     retries?: int,
     *     webhook_secret?: string,
     * } $options
     */
    public function __construct(string $apiKey, array $options = [])
    {
        if (empty($apiKey)) {
            throw new \InvalidArgumentException(
                'MaliPoPay API key is required. Get yours at https://app.malipopay.co.tz'
            );
        }

        $environment = $options['environment'] ?? 'production';
        $baseUrl = $options['base_url'] ?? (self::BASE_URLS[$environment] ?? self::BASE_URLS['production']);
        $timeout = $options['timeout'] ?? self::DEFAULT_TIMEOUT;
        $retries = $options['retries'] ?? self::DEFAULT_RETRIES;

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
