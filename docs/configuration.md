# Configuration

The MaliPoPay PHP SDK is configured through the constructor's options array. This page covers every available option and how to tune the SDK for your environment.

## Basic Setup

At minimum, you need your API key:

```php
use MaliPoPay\MaliPoPay;

$malipopay = new MaliPoPay('your-api-key');
```

This connects to the **production** environment with default settings.

## Constructor Options

Pass an associative array as the second argument to customize behavior:

```php
$malipopay = new MaliPoPay('your-api-key', [
    'environment'    => 'uat',
    'base_url'       => null,
    'timeout'        => 30,
    'retries'        => 2,
    'webhook_secret' => 'whsec_your_webhook_secret',
]);
```

### Option Reference

| Option | Type | Default | Description |
|--------|------|---------|-------------|
| `environment` | `string` | `'production'` | Which MaliPoPay environment to connect to. Accepts `'production'` or `'uat'`. |
| `base_url` | `string\|null` | `null` | Override the base URL entirely. When set, this takes precedence over `environment`. |
| `timeout` | `int` | `30` | HTTP request timeout in seconds. |
| `retries` | `int` | `0` | Number of automatic retries for transient errors (5xx, timeouts). |
| `webhook_secret` | `string\|null` | `null` | Your webhook signing secret, used by `WebhookVerifier`. |

## Environment Selection

MaliPoPay provides two completely separate environments:

| Environment | Base URL | Purpose |
|-------------|----------|---------|
| Production | `https://core-prod.malipopay.co.tz` | Live transactions with real money. |
| UAT | `https://core-uat.malipopay.co.tz` | Testing and development. No real money moves. |

### Using UAT for Development

Always develop and test against UAT first. It behaves identically to production but doesn't trigger real mobile money prompts or move real funds:

```php
// Development / testing
$malipopay = new MaliPoPay('your-uat-api-key', [
    'environment' => 'uat',
]);

// Production
$malipopay = new MaliPoPay('your-production-api-key', [
    'environment' => 'production',
]);
```

> **Important:** Each environment has its own API key. A UAT key won't work against production, and vice versa.

### Environment from Config

A common pattern is to pull the environment from an environment variable or config file:

```php
// Using PHP environment variables
$malipopay = new MaliPoPay(getenv('MALIPOPAY_API_KEY'), [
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
$malipopay = new MaliPoPay(config('services.malipopay.key'), [
    'environment'    => config('services.malipopay.environment'),
    'webhook_secret' => config('services.malipopay.webhook_secret'),
]);
```

## Custom Base URL

If you need to point the SDK at a custom URL -- for example, a local proxy, a mock server during tests, or a staging environment:

```php
$malipopay = new MaliPoPay('your-api-key', [
    'base_url' => 'http://localhost:8080',
]);
```

When `base_url` is set, the `environment` option is ignored. The SDK sends all requests to the specified URL.

## Timeout Configuration

The default timeout is 30 seconds. Mobile money transactions can take time because they involve USSD prompts on the customer's phone, so avoid setting this too low:

```php
// Increase timeout for slow networks
$malipopay = new MaliPoPay('your-api-key', [
    'timeout' => 60,  // 60 seconds
]);
```

If a request exceeds the timeout, the SDK throws a `ConnectionException`.

**Recommended values:**
- Normal API calls (list, search, verify): 15-30 seconds.
- Payment collection (waiting for USSD): 30-60 seconds.
- If you're behind a corporate proxy or firewall, increase to 60 seconds.

## Automatic Retries

The SDK can automatically retry requests that fail due to transient errors (HTTP 5xx, network timeouts). The retry count does not include the initial attempt:

```php
$malipopay = new MaliPoPay('your-api-key', [
    'retries' => 3,  // Initial attempt + up to 3 retries = 4 total attempts
]);
```

Retries use exponential backoff (1 second, 2 seconds, 4 seconds, etc.). Only transient errors are retried -- client errors like 401, 403, 404, and 422 are never retried because they won't succeed without changing the request.

> **Note:** If you implement your own retry logic (see [Error Handling](error-handling.md)), set `retries` to `0` to avoid double-retrying.

## PHP cURL Configuration

Under the hood, the SDK uses PHP's cURL extension. If you need to customize cURL behavior -- for example, to use a proxy or disable SSL verification during local development -- you can pass cURL options:

```php
$malipopay = new MaliPoPay('your-api-key', [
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
$malipopay = new MaliPoPay('your-uat-api-key', [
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

use MaliPoPay\MaliPoPay;

$malipopay = new MaliPoPay(getenv('MALIPOPAY_API_KEY'), [
    'environment'    => getenv('MALIPOPAY_ENV') ?: 'production',
    'timeout'        => (int) (getenv('MALIPOPAY_TIMEOUT') ?: 30),
    'retries'        => (int) (getenv('MALIPOPAY_RETRIES') ?: 2),
    'webhook_secret' => getenv('MALIPOPAY_WEBHOOK_SECRET'),
]);
```

And the corresponding `.env` file:

```ini
MALIPOPAY_API_KEY=mpk_live_abc123def456
MALIPOPAY_ENV=production
MALIPOPAY_TIMEOUT=30
MALIPOPAY_RETRIES=2
MALIPOPAY_WEBHOOK_SECRET=whsec_abc123def456
```

## What's Next?

- [Getting Started](getting-started.md) -- Install the SDK and make your first payment.
- [Payments](payments.md) -- Collect and disburse funds.
- [Webhooks](webhooks.md) -- Receive real-time payment notifications.
- [Error Handling](error-handling.md) -- Understand and handle API errors.
