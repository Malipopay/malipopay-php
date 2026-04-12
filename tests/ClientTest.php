<?php

declare(strict_types=1);

namespace MaliPoPay\Tests;

use MaliPoPay\MaliPoPay;
use MaliPoPay\Resources\Account;
use MaliPoPay\Resources\Customers;
use MaliPoPay\Resources\Invoices;
use MaliPoPay\Resources\Payments;
use MaliPoPay\Resources\Products;
use MaliPoPay\Resources\References;
use MaliPoPay\Resources\Sms;
use MaliPoPay\Resources\Transactions;
use MaliPoPay\Webhooks\WebhookVerifier;
use PHPUnit\Framework\TestCase;

class ClientTest extends TestCase
{
    public function testConstructorRequiresApiKey(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('MaliPoPay API key is required');
        new MaliPoPay('');
    }

    public function testConstructorCreatesInstance(): void
    {
        $client = new MaliPoPay('test_api_key_123');

        $this->assertInstanceOf(MaliPoPay::class, $client);
    }

    public function testAllResourcesAreAvailable(): void
    {
        $client = new MaliPoPay('test_api_key_123');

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
        $client = new MaliPoPay('test_api_key_123', [
            'environment' => 'uat',
        ]);

        $this->assertInstanceOf(MaliPoPay::class, $client);
    }

    public function testConstructorAcceptsCustomOptions(): void
    {
        $client = new MaliPoPay('test_api_key_123', [
            'environment' => 'production',
            'base_url' => 'https://custom-api.example.com',
            'timeout' => 60,
            'retries' => 5,
            'webhook_secret' => 'whsec_test123',
        ]);

        $this->assertInstanceOf(MaliPoPay::class, $client);
    }
}
