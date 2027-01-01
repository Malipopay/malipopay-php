# Malipopay PHP SDK

The official PHP SDK for the [Malipopay](https://malipopay.co.tz) payment platform (Tanzania).

## Requirements

- PHP 8.1 or later
- cURL extension
- JSON extension

## Installation

```bash
composer require malipopay/malipopay-php
```

## Quick Start

```php
use Malipopay\Malipopay;

$client = new Malipopay('your_api_key');

// Collect mobile money
$payment = $client->payments->collect([
    'amount' => 50000,
    'phoneNumber' => '255712345678',
    'reference' => 'ORDER-001',
]);
```

## Configuration

```php
$client = new Malipopay('your_api_key', [
    'environment' => 'uat',          // 'production' (default) or 'uat'
    'base_url' => 'https://...',     // Override base URL
    'timeout' => 90,                 // Seconds, for every call (default: 30 for a read, 65 for a payment)
    'webhook_secret' => 'whsec_...', // Webhook verification secret
]);
```

Reads (lists, searches, status checks) are repeated twice by themselves after a 429, a 5xx or a timeout, and a payment is always sent once, whatever you set. `retries` changes the number for reads only. See [Configuration](docs/configuration.md#automatic-retries).

### Environments

| Environment | Base URL |
|---|---|
| Production | `https://core-prod.malipopay.co.tz` |
| UAT | `https://core-uat.malipopay.co.tz` |

## Resources

### Payments

```php
// Collect from a phone
$payment = $client->payments->collect([
    'description' => 'Order #1234',
    'amount' => 10000,
    'phoneNumber' => '255712345678',
    'reference' => 'ORDER-1234',  // your own, so you can find the payment again
]);

// What is the payment's status?
$status = $client->payments->verify('ML00001');

// Find it by your own reference
$found = $client->payments->search(['customerReference' => 'ORDER-1234']);

// A page where the customer pays
$link = $client->payments->createLink(['amount' => 25000, 'phoneNumber' => '255712345678']);
```

Amounts are whole shillings. Every field is in the [payments guide](docs/payments.md).

### Customers

```php
// The name the network has for a number
$customer = $client->customers->verify('255712345678');

// A customer you have
$known = $client->customers->getByPhone('255712345678');
```

A customer is saved by itself when you collect from a number or make an invoice for one.

### Invoices

```php
$invoice = $client->invoices->create([
    'type' => 'INVOICE',
    'customer' => [
        'firstname' => 'John',
        'lastname' => 'Doe',
        'phoneNumber' => '255712345678',
    ],
    'items' => [
        ['name' => 'Web development', 'description' => 'Web development', 'quantity' => 1, 'unit_price' => 500000, 'tax_code' => 1],
    ],
    'due_date' => '2027-05-01',
]);

// Cash, or a transfer that did not come through Malipopay
$client->invoices->recordPayment([
    'invoice_no' => 'INV-0042',
    'amount' => 500000,
    'channel' => 'CASH',
]);
```

Every field is in the [invoice guide](docs/invoices.md).

### Products and tariffs

```php
$products = $client->products->list();
$product = $client->products->get('64a1b2c3d4e5f6a7b8c9d0e1');

// What a payment of this size costs
$tariffs = $client->transactions->tariffs([
    'amount' => 50000,
    'provider' => 'Vodacom',
    'category' => 'C2B',
    'network' => 'on',
]);
```

### Account

```php
$client->account->reconciliation();
$client->account->financialPosition();
$client->account->incomeStatement();
$client->account->generalLedger();
$client->account->trialBalance();
```

These calls take no filters: they return the whole report. `account->searchReconciliation` does not work yet: use `account->reconciliation`.

### Calls that need a dashboard sign-in

These calls are in the SDK, but the server answers an API key with an error. They need a dashboard sign-in and are not open to API keys yet. Use the [dashboard](https://app.malipopay.co.tz) for now.

| Call | What it does |
| --- | --- |
| `payments->disburse` | Send money out |
| `payments->approve` | Approve a payout |
| `payments->confirmApproval` | Confirm an approval with its code |
| `payments->dashboard` | Totals for the dashboard |
| `payments->report` | The payment report |
| `customers->create` | Add a customer |
| `customers->list` | List your customers |
| `customers->search` | Search your customers |
| `invoices->update` | Change an invoice |
| `invoices->approveDraft` | Turn a draft into an invoice |
| `invoices->nextInvoiceNo` | The next invoice number |
| `invoices->dashboard` | Invoice totals |
| `products->create` | Add a product |
| `products->update` | Change a product |
| `transactions->list` | List transactions |
| `transactions->get` | One transaction |
| `transactions->search` | Search transactions |
| `transactions->paginate` | Transactions of a period |
| `account->transactions` | Account transactions |
| `account->searchTransactions` | Search account transactions |
| `account->getTransaction` | One account transaction |

### SMS

```php
$client->sms->send([
    'sender' => 'MYSHOP',
    'phoneNumber' => '255712345678',
    'message' => 'Your payment of TZS 50,000 was received.',
]);

$client->sms->sendBulk([
    'sender' => 'MYSHOP',
    'phoneNumber' => ['255712345678', '255713456789'],
    'message' => 'Bulk message',
]);

$client->sms->schedule([
    'sender' => 'MYSHOP',
    'phoneNumber' => ['255712345678'],
    'message' => 'Scheduled message',
    'date' => '2026-04-15T09:00:00Z',
]);

$client->sms->list();
$client->sms->get('sms_id');
$client->sms->search(['status' => 'delivered']);
```

### References

```php
$client->references->banks();
$client->references->institutions();
$client->references->currencies();
$client->references->countries();
$client->references->businessTypes();
```

## Webhooks

Verify and process incoming webhook events:

```php
$payload = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_MALIPOPAY_SIGNATURE'] ?? '';

try {
    $event = $client->webhooks->constructEvent($payload, $signature);

    switch ($event['event']) {
        case 'payment.confirmed':
            // Also comes for a part payment. orderTotal is yours: what the order costs in your own records.
            $total = orderTotal($event['customerReference'] ?? null);
            $paid = in_array($event['status'], ['SUCCESSFUL', 'PAID'], true);
            if ($paid && $total !== null && $event['amount'] >= $total) {
                error_log("Paid in full: {$event['reference']}, {$event['amount']}");
            } else {
                error_log("Not paid in full: {$event['reference']}, {$event['amount']}, {$event['status']}");
            }
            break;
        case 'payment.failed':
            error_log("Not paid: {$event['reference']}. {$event['message']}");
            break;
        case 'payout.confirmed':
            error_log("Payout arrived: {$event['reference']}");
            break;
        default:
            error_log("Nothing to do for {$event['event']}");
    }

    http_response_code(200);
} catch (\Malipopay\Exceptions\MalipopayException $e) {
    http_response_code(401);
}
```

### Webhook Event Types

| Event | When |
| --- | --- |
| `payment.confirmed` | Money arrived. `status` is `SUCCESSFUL` or `PAID`, or `PARTIAL` when only part of the amount has arrived |
| `payment.failed` | A collection failed, was rejected, was cancelled or expired |
| `payment.refunded` | A collection was refunded or reversed, in whole or in part. `amount` is what went back: compare it with what was paid |
| `payout.approved` | A payout was approved. The money has not arrived yet |
| `payout.confirmed` | A payout arrived |
| `payout.failed` | A payout failed |
| `deposit.received` | You added money to your own wallet at a bank. It belongs to no order |
| `invoice.created`, `invoice.updated`, `invoice.paid`, `invoice.cancelled` | An invoice changed. The details are in `invoice` |
| `sms.delivered`, `sms.failed` | An SMS was delivered, or was not |

Nothing is sent while a payment is still waiting or being processed.

The fields, and how to handle a message that arrives twice, are in the [webhook guide](docs/webhooks.md).

## Error Handling

All errors extend `Malipopay\Exceptions\MalipopayException`:

```php
use Malipopay\Exceptions\AuthenticationException;
use Malipopay\Exceptions\ValidationException;
use Malipopay\Exceptions\RateLimitException;
use Malipopay\Exceptions\MalipopayException;

try {
    $client->payments->collect([...]);
} catch (AuthenticationException $e) {
    // 401 - Invalid API key
} catch (ValidationException $e) {
    // 422 - Check $e->getFields() for field-level errors
} catch (RateLimitException $e) {
    // 429 - Wait $e->getRetryAfter() seconds
} catch (MalipopayException $e) {
    // Any other API error
    echo $e->getMessage();
    echo $e->getStatusCode();
}
```

### Exception Classes

| Exception | HTTP Status | Description |
|---|---|---|
| `AuthenticationException` | 401 | Invalid or missing API key |
| `PermissionException` | 403 | Insufficient permissions |
| `NotFoundException` | 404 | Resource not found |
| `ValidationException` | 422 | Validation failed (check `getFields()`) |
| `RateLimitException` | 429 | Rate limit exceeded (check `getRetryAfter()`) |
| `ApiException` | 5xx | Server error. A payment may exist: check its status first |
| `ConnectionException` | - | No answer. A payment may exist: check its status first |

## Testing

```bash
composer test
```

## License

MIT - see [LICENSE](LICENSE) for details.

Copyright (c) 2026 Lockwood Technology Ltd.


---

## See Also

| SDK | Install |
|-----|---------|
| [Node.js](https://github.com/Malipopay/malipopay-node) | `npm install malipopay` |
| [Python](https://github.com/Malipopay/malipopay-python) | `pip install malipopay` |
| [PHP](https://github.com/Malipopay/malipopay-php) | `composer require malipopay/malipopay-php` |
| [Java](https://github.com/Malipopay/malipopay-java) | Maven / Gradle |
| [.NET](https://github.com/Malipopay/malipopay-dotnet) | `dotnet add package Malipopay` |
| [Ruby](https://github.com/Malipopay/malipopay-ruby) | `gem install malipopay` |

[API Reference](https://developers.malipopay.co.tz) | [OpenAPI Spec](https://github.com/Malipopay/malipopay-openapi) | [Test Scenarios](https://github.com/Malipopay/malipopay-sdk-tests)

