<?php

declare(strict_types=1);

namespace Malipopay\Tests;

use Malipopay\Malipopay;
use Malipopay\Resources\Account;
use Malipopay\Resources\Customers;
use Malipopay\Resources\Invoices;
use Malipopay\Resources\Payments;
use Malipopay\Resources\Products;
use Malipopay\Resources\References;
use Malipopay\Resources\Sms;
use Malipopay\Resources\Transactions;
use Malipopay\Webhooks\WebhookVerifier;
use PHPUnit\Framework\TestCase;

class ClientTest extends TestCase
{
    public function testConstructorRequiresApiKey(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Malipopay API key is required');
        new Malipopay('');
    }

    public function testConstructorCreatesInstance(): void
    {
        $client = new Malipopay('test_api_key_123');

        $this->assertInstanceOf(Malipopay::class, $client);
    }

    public function testAllResourcesAreAvailable(): void
    {
        $client = new Malipopay('test_api_key_123');

        $this->assertInstanceOf(Payments::class, $client->payments);
        $this->assertInstanceOf(Customers::class, $client->customers);
        $this->assertInstanceOf(Invoices::class, $client->invoices);
        $this->assertInstanceOf(Products::class, $client->products);
        $this->assertInstanceOf(Transactions::class, $client->transactions);
        $this->assertInstanceOf(Account::class, $client->account);
        $this->assertInstanceOf(Sms::class, $client->sms);
        $this->assertInstanceOf(References::class, $client->references);
        $this->assertInstanceOf(WebhookVerifier::class, $client->webhooks);
    }

    public function testConstructorAcceptsUatEnvironment(): void
    {
        $client = new Malipopay('test_api_key_123', [
            'environment' => 'uat',
        ]);

        $this->assertInstanceOf(Malipopay::class, $client);
    }

    public function testConstructorAcceptsCustomOptions(): void
    {
        $client = new Malipopay('test_api_key_123', [
            'environment' => 'production',
            'base_url' => 'https://custom-api.example.com',
            'timeout' => 60,
            'retries' => 5,
            'webhook_secret' => 'whsec_test123',
        ]);

        $this->assertInstanceOf(Malipopay::class, $client);
    }
}
