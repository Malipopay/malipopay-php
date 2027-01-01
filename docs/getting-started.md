# Getting Started with Malipopay PHP SDK

## Prerequisites

Before installing the SDK, make sure your environment meets these requirements:

- **PHP 8.1 or higher** -- The SDK uses modern PHP features like readonly properties and named arguments.
- **Composer** -- PHP's dependency manager. Install it from [getcomposer.org](https://getcomposer.org).
- **ext-curl** -- Required for HTTP communication with the Malipopay API.
- **ext-json** -- Required for encoding and decoding API request/response payloads.

Most standard PHP installations already include both extensions. You can verify with:

```bash
php -m | grep -E "curl|json"
```

## Installation

Install the SDK via Composer:

```bash
composer require malipopay/malipopay-php
```

This will add the package to your `composer.json` and download it into `vendor/`.

## Getting Your API Key

1. Sign in to the Malipopay dashboard at [app.malipopay.co.tz](https://app.malipopay.co.tz).
2. Navigate to **Settings > API Keys**.
3. Copy your API key. Keep it secret -- treat it like a password.

> **Tip:** Malipopay provides two environments. Your dashboard will show separate API keys for **Production** and **UAT (testing)**. Always start with UAT during development so you don't trigger real mobile money transactions.

## Your First Payment in 5 Lines

Here is the fastest way to collect a mobile money payment from a customer:

```php
<?php

require_once __DIR__ . '/vendor/autoload.php';

use Malipopay\Malipopay;

$malipopay = new Malipopay('your-api-key');

$payment = $malipopay->payments->collect([
    'amount'   => 5000,
    'phoneNumber' => '255712345678',
    'provider' => 'Vodacom',      // M-Pesa
]);

echo "Payment reference: " . $payment['reference'];
```

When this runs, the customer at `255712345678` receives a USSD push prompt on their phone asking them to confirm the TZS 5,000 payment via M-Pesa.

## Choosing an Environment

By default the SDK connects to **production**. During development and testing, you should use the **UAT** environment so that no real money moves:

```php
// UAT / testing environment
$malipopay = new Malipopay('your-uat-api-key', [
    'environment' => 'uat',
]);

// Production (default -- you can omit the options array)
$malipopay = new Malipopay('your-production-api-key', [
    'environment' => 'production',
]);
```

The two environments are completely separate. Each has its own base URL:

| Environment | Base URL |
|-------------|----------|
| Production  | `https://core-prod.malipopay.co.tz` |
| UAT         | `https://core-uat.malipopay.co.tz`  |

If you need to point the SDK at a custom URL (for example, a local proxy during development), use the `base_url` option:

```php
$malipopay = new Malipopay('your-api-key', [
    'base_url' => 'http://localhost:8080',
]);
```

## What's Next?

- [Payments](payments.md) -- Collect mobile money, disburse funds, verify transactions.
- [Customers](customers.md) -- Create and manage customer records.
- [Invoices](invoices.md) -- Generate invoices with line items and tax.
- [SMS](sms.md) -- Send transactional and bulk SMS messages.
- [Webhooks](webhooks.md) -- Receive real-time payment notifications.
- [Error Handling](error-handling.md) -- Handle failures gracefully.
- [Configuration](configuration.md) -- Set the timeout, and what is repeated.
