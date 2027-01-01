<?php

declare(strict_types=1);

namespace Malipopay\Webhooks;

use Malipopay\Exceptions\MalipopayException;

class WebhookVerifier
{
    private ?string $secret;

    public function __construct(?string $secret = null)
    {
        $this->secret = $secret;
    }

    /**
     * Verify a webhook signature.
     *
     * @throws MalipopayException If no secret is provided.
     */
    public function verify(string $payload, string $signature, ?string $secret = null): bool
    {
        $key = $secret ?? $this->secret;

        if ($key === null || $key === '') {
            throw new MalipopayException(
                'Webhook secret is required. Pass it to the Malipopay constructor or to this method.'
            );
        }

        $expected = hash_hmac('sha256', $payload, $key);

        $sig = $signature;
        if (str_starts_with($sig, 'sha256=')) {
            $sig = substr($sig, 7);
        }

        return hash_equals($expected, $sig);
    }

    /**
     * Verify the signature and parse the webhook event payload.
     *
     * The name is in `event`, and every field is at the top level. An event this
     * version does not know is returned too.
     *
     * @return array<string, mixed>&array{event: string, type: string, reference: string, amount: int|float, status: string}
     * @throws MalipopayException If verification fails or payload is invalid JSON.
     */
    public function constructEvent(string $payload, string $signature, ?string $secret = null): array
    {
        if (!$this->verify($payload, $signature, $secret)) {
            throw new MalipopayException('Webhook signature verification failed');
        }

        $decoded = json_decode($payload, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new MalipopayException('Invalid webhook payload: not valid JSON');
        }

        return $decoded;
    }

    /**
     * Sign a payload for testing purposes.
     */
    public static function sign(string $payload, string $secret): string
    {
        return 'sha256=' . hash_hmac('sha256', $payload, $secret);
    }
}
