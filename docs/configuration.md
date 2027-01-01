# Configuration

The Malipopay PHP SDK is configured through the constructor's options array. This page covers every available option and how to tune the SDK for your environment.

## Basic Setup

At minimum, you need your API key:

```php
use Malipopay\Malipopay;

$malipopay = new Malipopay('your-api-key');
```

This connects to the **production** environment with default settings.

## Constructor Options

Pass an associative array as the second argument to customize behavior:

```php
$malipopay = new Malipopay('your-api-key', [
    'environment'    => 'uat',
    'base_url'       => null,
    'timeout'        => 30,
    'webhook_secret' => 'whsec_your_webhook_secret',
]);
```

### Option Reference

| Option | Type | Default | Description |
|--------|------|---------|-------------|
| `environment` | `string` | `'production'` | Which Malipopay environment to connect to. Accepts `'production'` or `'uat'`. |
| `base_url` | `string\|null` | `null` | Override the base URL entirely. When set, this takes precedence over `environment`. |
| `timeout` | `int` | `30` | HTTP request timeout in seconds. |
| `retries` | `int` | not set | Automatic repeats. Leave out: payments are sent once. See [Automatic Retries](#automatic-retries). |
| `webhook_secret` | `string\|null` | `null` | Your webhook signing secret, used by `WebhookVerifier`. |

## Environment Selection

Malipopay provides two completely separate environments:

| Environment | Base URL | Purpose |
|-------------|----------|---------|
| Production | `https://core-prod.malipopay.co.tz` | Live transactions with real money. |
| UAT | `https://core-uat.malipopay.co.tz` | Testing and development. No real money moves. |

### Using UAT for Development

Always develop and test against UAT first. It behaves identically to production but doesn't trigger real mobile money prompts or move real funds:

```php
// Development / testing
$malipopay = new Malipopay('your-uat-api-key', [
    'environment' => 'uat',
]);

// Production
$malipopay = new Malipopay('your-production-api-key', [
    'environment' => 'production',
]);
```

> **Important:** Each environment has its own API key. A UAT key won't work against production, and vice versa.

### Environment from Config

A common pattern is to pull the environment from an environment variable or config file:

```php
// Using PHP environment variables
$malipopay = new Malipopay(getenv('MALIPOPAY_API_KEY'), [
    'environment' => getenv('MALIPOPAY_ENV') ?: 'production',
]);
```

**Laravel:**

```php
// config/services.php
'malipopay' => [
    'key'            => env('MALIPOPAY_API_KEY'),
    'environment'    => env('MALIPOPAY_ENV', 'production'),
    'webhook_secret' => env('MALIPOPAY_WEBHOOK_SECRET'),
],

// Usage
$malipopay = new Malipopay(config('services.malipopay.key'), [
    'environment'    => config('services.malipopay.environment'),
    'webhook_secret' => config('services.malipopay.webhook_secret'),
]);
```

## Custom Base URL

If you need to point the SDK at a custom URL -- for example, a local proxy, a mock server during tests, or a staging environment:

```php
$malipopay = new Malipopay('your-api-key', [
    'base_url' => 'http://localhost:8080',
]);
```

When `base_url` is set, the `environment` option is ignored. The SDK sends all requests to the specified URL.

## Timeout Configuration

The default timeout is 30 seconds. Mobile money transactions can take time because they involve USSD prompts on the customer's phone, so avoid setting this too low:

```php
// Some collections take longer than 30 seconds
$malipopay = new Malipopay('your-api-key', [
    'timeout' => 90,  // 90 seconds
]);
```

If a request exceeds the timeout, the SDK throws a `ConnectionException`. A timeout does not cancel the payment: see [Error Handling](error-handling.md#when-a-payment-call-gets-no-clear-answer).

**Recommended values:**
- Normal API calls (list, search, verify): 15-30 seconds.
- Payments: 60-90 seconds.
- If you're behind a corporate proxy or firewall, increase to 60 seconds.

## Automatic Retries

Leave `retries` out unless you have a reason to set it.

| `retries` | Reads (`list`, `get`, `search`, `verify`) | Payments, payouts, links, `payments->retry`, invoices, SMS and every other change |
|-----------|-------------------------------------------|----------------------------------------------------------------------------------|
| left out | repeated up to 2 times | sent once |
| `0` | sent once | sent once |
| `n` | repeated up to `n` times | repeated up to `n` times |

A repeat happens after a 429, a 5xx or a timeout, and waits 1 second, 2 seconds, 4 seconds and so on. Other errors (401, 403, 404, 422) are never repeated.

**Do not set `retries` on a client that takes or sends money.** When an answer is lost, the payment may already exist. Each repeat can make another payment and put another prompt on your customer's phone. Your `reference` does not prevent this. What to do instead is in [Error Handling](error-handling.md#when-a-payment-call-gets-no-clear-answer).

If you want more repeats for reads, use a second client for them:

```php
$reader = new Malipopay('your-api-key', ['retries' => 4]);
```

Before version 1.2.0 the default of 2 applied to payments too. On an older version, set `'retries' => 0` on the client you use for payments.

## PHP cURL Configuration

Under the hood, the SDK uses PHP's cURL extension. If you need to customize cURL behavior -- for example, to use a proxy or disable SSL verification during local development -- you can pass cURL options:

```php
$malipopay = new Malipopay('your-api-key', [
    'curl_options' => [
        CURLOPT_PROXY     => 'http://proxy.yourcompany.com:8080',
        CURLOPT_PROXYAUTH => CURLAUTH_BASIC,
    ],
]);
```

### Disabling SSL Verification (Development Only)

During local development with self-signed certificates, you may need to disable SSL verification. Never do this in production:

```php
// DEVELOPMENT ONLY -- do not use in production
$malipopay = new Malipopay('your-uat-api-key', [
    'environment'  => 'uat',
    'curl_options' => [
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
    ],
]);
```

## Full Configuration Example

Here's a production-ready configuration that pulls everything from environment variables:

```php
<?php

require_once __DIR__ . '/vendor/autoload.php';

use Malipopay\Malipopay;

$malipopay = new Malipopay(getenv('MALIPOPAY_API_KEY'), [
    'environment'    => getenv('MALIPOPAY_ENV') ?: 'production',
    'timeout'        => (int) (getenv('MALIPOPAY_TIMEOUT') ?: 90),
    'webhook_secret' => getenv('MALIPOPAY_WEBHOOK_SECRET'),
]);
```

And the corresponding `.env` file:

```ini
MALIPOPAY_API_KEY=mpk_live_abc123def456
MALIPOPAY_ENV=production
MALIPOPAY_TIMEOUT=90
MALIPOPAY_WEBHOOK_SECRET=whsec_abc123def456
```

## What's Next?

- [Getting Started](getting-started.md) -- Install the SDK and make your first payment.
- [Payments](payments.md) -- Collect and disburse funds.
- [Webhooks](webhooks.md) -- Receive real-time payment notifications.
- [Error Handling](error-handling.md) -- Understand and handle API errors.
