# Payments

The Payments resource is at the heart of the Malipopay SDK. It lets you collect mobile money from customers, disburse funds to recipients, create payment links, verify transaction status, and more.

All payment methods are accessed via `$malipopay->payments`.

## Mobile Money Collection

Collection triggers a USSD push to the customer's phone. The customer confirms the payment on their handset, and Malipopay processes the transaction. This is the most common integration pattern for e-commerce, bill payments, and subscription charging.

### Supported Providers

| Provider   | `provider` value | Network       |
|------------|------------------|---------------|
| M-Pesa     | `Vodacom`        | Vodacom       |
| Airtel Money | `Airtel`       | Airtel        |
| Mixx by Yas  | `Tigo`         | Tigo (MIC)    |
| Halopesa   | `Halotel`        | Halotel       |
| T-Pesa     | `TTCL`           | TTCL          |

### Basic Collection

```php
use Malipopay\Malipopay;
use Malipopay\Exceptions\MalipopayException;

$malipopay = new Malipopay('your-api-key');

try {
    $result = $malipopay->payments->collect([
        'amount'   => 15000,
        'phoneNumber' => '255754123456',
        'provider' => 'Vodacom',
    ]);

    echo "Reference: " . $result['reference'] . "\n";
    echo "Status: " . $result['status'] . "\n";
} catch (MalipopayException $e) {
    echo "Payment failed: " . $e->getMessage() . "\n";
}
```

### Collection with Extra Metadata

You can attach additional data to the payment for your own record-keeping:

```php
$result = $malipopay->payments->collect([
    'amount'      => 50000,
    'phoneNumber' => '255678901234',
    'provider'    => 'Airtel',
    'description' => 'Monthly subscription - Premium Plan',
    'reference'   => 'SUB-2024-00123',
    'metadata'    => [
        'customer_id' => 'cust_abc123',
        'plan'        => 'premium',
    ],
]);
```

### Collection for Each Provider

**M-Pesa (Vodacom)**

```php
$malipopay->payments->collect([
    'amount'   => 25000,
    'phoneNumber' => '255712345678',
    'provider' => 'Vodacom',
]);
```

**Airtel Money**

```php
$malipopay->payments->collect([
    'amount'   => 10000,
    'phoneNumber' => '255784567890',
    'provider' => 'Airtel',
]);
```

**Mixx by Yas (Tigo)**

```php
$malipopay->payments->collect([
    'amount'   => 7500,
    'phoneNumber' => '255654321098',
    'provider' => 'Tigo',
]);
```

**Halopesa (Halotel)**

```php
$malipopay->payments->collect([
    'amount'   => 3000,
    'phoneNumber' => '255624567890',
    'provider' => 'Halotel',
]);
```

**T-Pesa (TTCL)**

```php
$malipopay->payments->collect([
    'amount'   => 20000,
    'phoneNumber' => '255412345678',
    'provider' => 'TTCL',
]);
```

## Disbursement

Disbursement sends money from your Malipopay account to a mobile money wallet or bank account. Common use cases include salary payments, refunds, and agent commission payouts.

```php
try {
    $result = $malipopay->payments->disburse([
        'amount'   => 100000,
        'phoneNumber' => '255712345678',
        'provider' => 'Vodacom',
        'description' => 'Salary payment - March 2024',
    ]);

    echo "Disbursement reference: " . $result['reference'] . "\n";
} catch (MalipopayException $e) {
    echo "Disbursement failed: " . $e->getMessage() . "\n";
}
```

### Bank Disbursement

To send money to a bank account (CRDB, NMB, etc.), include the bank-specific fields:

```php
$result = $malipopay->payments->disburse([
    'amount'         => 500000,
    'accountNumber'  => '0150123456789',
    'bankCode'       => 'CRDB',
    'description'    => 'Vendor payment - Invoice #4521',
]);
```

## Payment Verification

After initiating a collection, the payment goes through several states. Always verify the final status rather than assuming success:

```php
// After collecting a payment, store the reference
$reference = $result['reference'];

// Later, verify the payment status
$status = $malipopay->payments->verify($reference);

if (in_array($status['status'], ['SUCCESSFUL', 'PAID'], true)) {
    // Payment confirmed: activate the service
    echo "Payment completed! Amount: TZS " . $status['amount'] . "\n";
} elseif (in_array($status['status'], ['FAILED', 'REJECTED', 'CUSTOMER_REJECTED', 'CANCELLED', 'EXPIRED'], true)) {
    // Closed without payment
    echo "Payment did not go through: " . $status['status'] . "\n";
} else {
    // Still open: the customer can still pay. Check again later, do not collect again.
    echo "Still waiting for customer to confirm...\n";
}
```

### Payment Statuses

| Status | Meaning |
| ------ | ------- |
| `SUCCESSFUL`, `PAID` | The money arrived |
| `PARTIAL` | Part of the amount arrived, the rest can still be paid |
| `PENDING`, `PROCESSING`, `PROCESSED`, `APPROVED` | Still open: the customer can still pay, or the payout is on its way |
| `AWAITING_APPROVAL` | Waiting for someone in your business to approve it |
| `SUSPENDED` | Paused by your business |
| `FAILED`, `REJECTED`, `CUSTOMER_REJECTED`, `CANCELLED`, `EXPIRED` | Closed without payment |

Treat a status you do not know as still open, and do not collect again because of it.

### Get Payment by Reference

If you need the full payment record (not just verification status):

```php
$payment = $malipopay->payments->get('PAY-2024-00123');
```

## Payment Links

Payment links let you create a hosted checkout page that you can share with customers via SMS, email, or WhatsApp. The customer clicks the link, selects their payment method, and completes the transaction.

This is ideal when you don't know the customer's phone number upfront or want to offer multiple payment options.

```php
$link = $malipopay->payments->createLink([
    'amount'      => 75000,
    'description' => 'Annual gym membership',
    'customerName' => 'Juma Hamisi',
    'customerPhone' => '255712345678',
]);

echo "Send this link to the customer: " . $link['paymentUrl'] . "\n";
```

### Payment Link V2

The V2 endpoint offers additional customization:

```php
$link = $malipopay->payments->createLinkV2([
    'amount'      => 150000,
    'description' => 'Conference ticket - DevFest Dar 2024',
    'customerName' => 'Amina Juma',
    'expiresIn'   => 3600, // link expires in 1 hour
]);
```

## Retry Failed Collections

If a collection has failed (the customer had insufficient balance, for example), you can send the prompt again without creating a new payment. Check its status first: a payment that is still pending can still be paid, and another prompt could make the customer pay twice. A timeout on your side does not mean the payment failed.

```php
try {
    $result = $malipopay->payments->retry('PAY-2024-00456');
    echo "Retry initiated: " . $result['status'] . "\n";
} catch (MalipopayException $e) {
    echo "Retry failed: " . $e->getMessage() . "\n";
}
```

> **When to retry vs. create a new payment:** Use `retry()` when the original payment is in the `FAILED` status. If the payment was `CANCELLED` by the customer, it's better to create a new collection so the customer gets a fresh USSD prompt.

## Listing and Searching Payments

### List All Payments

```php
// List recent payments (paginated)
$payments = $malipopay->payments->list();

foreach ($payments['docs'] as $payment) {
    echo $payment['reference'] . " - TZS " . $payment['amount'] . " - " . $payment['status'] . "\n";
}
```

### List with Filters

```php
$payments = $malipopay->payments->list([
    'page'     => 1,
    'limit'    => 25,
    'status'   => 'SUCCESSFUL',
    'dateFrom' => '2024-01-01',
    'dateTo'   => '2024-01-31',
]);
```

### Search Payments

Search is useful when you need to find payments by reference, customer phone number, or date range:

```php
$results = $malipopay->payments->search([
    'phone' => '255712345678',
]);

// Or search by date range
$results = $malipopay->payments->search([
    'dateFrom' => '2024-01-01',
    'dateTo'   => '2024-01-31',
]);
```

## Payment Approval

Some payment configurations require manual approval before processing. This adds a layer of control for high-value transactions:

```php
// Approve a pending payment
$malipopay->payments->approve([
    'reference' => 'PAY-2024-00789',
]);

// Confirm the approval (two-step flow)
$malipopay->payments->confirmApproval([
    'reference' => 'PAY-2024-00789',
    'otp'       => '123456',
]);
```

## Dashboard Summary

Get an overview of your payment activity for dashboards and reporting:

```php
$dashboard = $malipopay->payments->dashboard();

echo "Total collections: TZS " . $dashboard['totalCollections'] . "\n";
echo "Total disbursements: TZS " . $dashboard['totalDisbursements'] . "\n";
echo "Pending count: " . $dashboard['pendingCount'] . "\n";
```

## Payment Reports

Generate detailed payment reports for a date range:

```php
$report = $malipopay->payments->report([
    'from' => '2024-01-01',
    'to'   => '2024-03-31',
]);
```

## Typical Collection Flow

Here is the recommended end-to-end flow for collecting a payment:

```php
use Malipopay\Malipopay;
use Malipopay\Exceptions\MalipopayException;
use Malipopay\Exceptions\ValidationException;

$malipopay = new Malipopay('your-api-key');

// 1. Initiate the collection
try {
    $result = $malipopay->payments->collect([
        'amount'   => 30000,
        'phoneNumber' => '255712345678',
        'provider' => 'Vodacom',
        'description' => 'Order #1234',
    ]);

    $reference = $result['reference'];
    // Store $reference in your database

} catch (ValidationException $e) {
    // Invalid parameters (wrong phone format, amount too low, etc.)
    echo "Validation error: " . $e->getMessage() . "\n";
    return;
} catch (MalipopayException $e) {
    echo "Failed to initiate: " . $e->getMessage() . "\n";
    return;
}

// 2. Set up a webhook to receive the final status (see webhooks.md)
//    OR poll for the status:

// 3. Verify the payment (e.g., from a cron job or webhook handler)
$status = $malipopay->payments->verify($reference);

if (in_array($status['status'], ['SUCCESSFUL', 'PAID'], true)) {
    // Mark order as paid, send receipt, etc.
}
```

> **Best practice:** Don't poll in a loop. Use [webhooks](webhooks.md) to receive real-time notifications when a payment completes, fails, or times out. Polling should only be a fallback.
