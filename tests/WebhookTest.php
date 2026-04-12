<?php

declare(strict_types=1);

namespace MaliPoPay\Tests;

use MaliPoPay\Exceptions\MaliPoPayException;
use MaliPoPay\Webhooks\WebhookVerifier;
use PHPUnit\Framework\TestCase;

class WebhookTest extends TestCase
{
    private string $secret = 'whsec_test_secret_123';

    public function testSignProducesValidSignature(): void
    {
        $payload = '{"type":"payment.completed","data":{}}';
        $signature = WebhookVerifier::sign($payload, $this->secret);

        $this->assertStringStartsWith('sha256=', $signature);
        $this->assertSame(71, strlen($signature)); // "sha256=" (7) + 64 hex chars
    }

    public function testVerifyAcceptsValidSignature(): void
    {
        $verifier = new WebhookVerifier($this->secret);
        $payload = '{"type":"payment.completed","data":{}}';
        $signature = WebhookVerifier::sign($payload, $this->secret);

        $this->assertTrue($verifier->verify($payload, $signature));
    }

    public function testVerifyRejectsInvalidSignature(): void
    {
        $verifier = new WebhookVerifier($this->secret);
        $payload = '{"type":"payment.completed","data":{}}';

        $this->assertFalse($verifier->verify($payload, 'sha256=invalid'));
    }

    public function testVerifyRejectsTamperedPayload(): void
    {
        $verifier = new WebhookVerifier($this->secret);
        $payload = '{"type":"payment.completed","data":{}}';
        $signature = WebhookVerifier::sign($payload, $this->secret);

        $tampered = '{"type":"payment.completed","data":{"amount":999999}}';

        $this->assertFalse($verifier->verify($tampered, $signature));
    }

    public function testVerifyAcceptsSignatureWithoutPrefix(): void
    {
        $verifier = new WebhookVerifier($this->secret);
        $payload = '{"type":"payment.completed","data":{}}';
        $signature = WebhookVerifier::sign($payload, $this->secret);
        $rawSig = substr($signature, 7); // Remove "sha256=" prefix

        $this->assertTrue($verifier->verify($payload, $rawSig));
    }

    public function testVerifyThrowsWithoutSecret(): void
    {
        $verifier = new WebhookVerifier();

        $this->expectException(MaliPoPayException::class);
        $this->expectExceptionMessage('Webhook secret is required');

        $verifier->verify('{}', 'sha256=abc');
    }

    public function testVerifyAcceptsSecretOverride(): void
    {
        $verifier = new WebhookVerifier('wrong_secret');
        $payload = '{"type":"payment.completed","data":{}}';
        $signature = WebhookVerifier::sign($payload, $this->secret);

        // Should use the override secret, not the constructor secret
        $this->assertTrue($verifier->verify($payload, $signature, $this->secret));
    }

    public function testConstructEventReturnsDecodedPayload(): void
    {
        $verifier = new WebhookVerifier($this->secret);
        $payload = json_encode([
            'type' => 'payment.completed',
            'data' => ['reference' => 'PAY-001', 'amount' => 50000],
            'timestamp' => '2026-04-12T10:00:00Z',
        ]);
        $signature = WebhookVerifier::sign($payload, $this->secret);

        $event = $verifier->constructEvent($payload, $signature);

        $this->assertSame('payment.completed', $event['type']);
        $this->assertSame('PAY-001', $event['data']['reference']);
        $this->assertSame(50000, $event['data']['amount']);
    }

    public function testConstructEventThrowsOnInvalidSignature(): void
    {
        $verifier = new WebhookVerifier($this->secret);

        $this->expectException(MaliPoPayException::class);
        $this->expectExceptionMessage('Webhook signature verification failed');

        $verifier->constructEvent('{}', 'sha256=invalid');
    }

    public function testConstructEventThrowsOnInvalidJson(): void
    {
        $verifier = new WebhookVerifier($this->secret);
        $payload = 'not-json';
        $signature = WebhookVerifier::sign($payload, $this->secret);

        $this->expectException(MaliPoPayException::class);
        $this->expectExceptionMessage('Invalid webhook payload');

        $verifier->constructEvent($payload, $signature);
    }
}
