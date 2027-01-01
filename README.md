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
    'currency' => 'TZS',
    'phoneNumber' => '255712345678',
    'reference' => 'ORDER-001',
    'callbackUrl' => 'https://yourapp.com/webhooks/malipopay',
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
// Initiate a payment
$client->payments->initiate([...]);

// Collect (mobile money pull)
$client->payments->collect([
    'amount' => 50000,
    'currency' => 'TZS',
    'phoneNumber' => '255712345678',
    'reference' => 'ORDER-001',
    'callbackUrl' => 'https://yourapp.com/callback',
]);

// Disburse funds
$client->payments->disburse([
    'amount' => 25000,
    'currency' => 'TZS',
    'phoneNumber' => '255712345678',
    'reference' => 'DISB-001',
]);

// Pay now (instant)
$client->payments->payNow([...]);

// Verify a payment
$client->payments->verify('PAY-REF-001');

// Get payment by reference
$client->payments->get('PAY-REF-001');

// List / search payments
$client->payments->list(['page' => 1, 'limit' => 20]);
$client->payments->search(['status' => 'SUCCESSFUL']);

// Approve and confirm approval
$client->payments->approve(['reference' => 'PAY-REF-001', 'otp' => '123456']);
$client->payments->confirmApproval([...]);

// Send the prompt again for a payment that has failed (check its status first)
$client->payments->retry('PAY-REF-001');

// Create payment link
$client->payments->createLink([
    'amount' => 100000,
    'currency' => 'TZS',
    'description' => 'Product purchase',
]);
```

### Customers

```php
$client->customers->create([
    'firstname' => 'John',
    'lastname' => 'Doe',
    'phoneNumber' => '255712345678',
    'email' => 'john@example.com',
]);

$client->customers->list();
$client->customers->get('customer_id');
$client->customers->getByNumber('CUST-001');
$client->customers->getByPhone('255712345678');
$client->customers->search(['query' => 'John']);
$client->customers->verify('255712345678');
```

### Invoices

```php
// Get next invoice number
$nextNo = $client->invoices->nextInvoiceNo();

// Create an invoice
$client->invoices->create([
    'invoiceNo' => $nextNo,
    'customerName' => 'Acme Corp',
    'dueDate' => '2026-05-01',
    'currency' => 'TZS',
    'items' => [
        ['description' => 'Service', 'quantity' => 1, 'unitPrice' => 500000],
    ],
]);

$client->invoices->list();
$client->invoices->get('invoice_id');
$client->invoices->getByNumber('INV-001');
$client->invoices->update('invoice_id', ['dueDate' => '2026-06-01']);
$client->invoices->recordPayment([
    'invoiceId' => 'invoice_id',
    'amount' => 500000,
    'paymentMethod' => 'mobile_money',
]);
$client->invoices->approveDraft(['invoiceId' => 'invoice_id']);
```

### Products

```php
$client->products->create([
    'name' => 'Premium Plan',
    'price' => 100000,
    'currency' => 'TZS',
]);

$client->products->list();
$client->products->get('product_id');
$client->products->getByNumber('PROD-001');
$client->products->update([...]);
```

### Transactions

```php
$client->transactions->list();
$client->transactions->get('txn_id');
$client->transactions->search(['query' => 'ML00001']);
$client->transactions->paginate(['page' => 1, 'limit' => 50, 'dateFrom' => '2026-01-01', 'dateTo' => '2026-01-31']);
$client->transactions->tariffs(['amount' => 50000, 'provider' => 'Vodacom', 'category' => 'C2B', 'network' => 'on']);
```

### Account

```php
$client->account->transactions();
$client->account->getTransaction('txn_id');
$client->account->reconciliation();
$client->account->financialPosition();
$client->account->incomeStatement();
$client->account->generalLedger();
$client->account->trialBalance();
```

The account calls take no filters: they return the whole report. `account->searchTransactions` and `account->searchReconciliation` do not work yet: use `transactions->search` and `account->reconciliation`.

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
| `payment.refunded` | A collection was refunded or reversed |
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

