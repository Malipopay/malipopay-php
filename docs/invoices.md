# Invoices

The Invoices resource lets you create professional invoices, track payments against them, and manage the invoice lifecycle from draft to paid. This is useful for businesses that need to bill customers before collecting payment -- such as freelancers, service providers, and B2B operations.

All invoice methods are accessed via `$malipopay->invoices`.

## Creating an Invoice

```php
use Malipopay\Malipopay;
use Malipopay\Exceptions\MalipopayException;

$malipopay = new Malipopay('your-api-key');

try {
    $invoice = $malipopay->invoices->create([
        'customerName'  => 'Amina Juma',
        'customerPhone' => '255712345678',
        'customerEmail' => 'amina@example.com',
        'dueDate'       => '2024-04-30',
        'items'         => [
            [
                'description' => 'Web Development - Landing Page',
                'quantity'    => 1,
                'unitPrice'   => 500000,
            ],
            [
                'description' => 'Hosting Setup (1 year)',
                'quantity'    => 1,
                'unitPrice'   => 150000,
            ],
        ],
        'tax'           => 18,   // VAT percentage
        'notes'         => 'Payment due within 30 days. Thank you for your business!',
    ]);

    echo "Invoice created: " . $invoice['invoiceNo'] . "\n";
    echo "Total: TZS " . $invoice['total'] . "\n";
} catch (MalipopayException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
```

### Line Items

Each item in the `items` array should include:

| Field         | Type    | Description                          |
|---------------|---------|--------------------------------------|
| `description` | string  | What the charge is for               |
| `quantity`    | integer | Number of units                      |
| `unitPrice`   | integer | Price per unit in TZS               |

The SDK calculates the subtotal, tax, and total automatically on the server side.

### Tax

The `tax` field is a percentage. Pass `18` for 18% VAT (Tanzania's standard rate). Pass `0` or omit it for tax-exempt invoices.

## Retrieving an Invoice

### By ID

```php
$invoice = $malipopay->invoices->get('64a1b2c3d4e5f6a7b8c9d0e1');
```

### By Invoice Number

```php
$invoice = $malipopay->invoices->getByNumber('INV-2024-0042');
```

## Listing Invoices

```php
// All invoices
$invoices = $malipopay->invoices->list();

// Paginated
$invoices = $malipopay->invoices->list([
    'page'  => 1,
    'limit' => 20,
]);

foreach ($invoices['docs'] as $inv) {
    echo $inv['invoiceNo'] . " - " . $inv['customerName'] . " - TZS " . $inv['total'] . "\n";
}
```

## Updating an Invoice

You can update an invoice that hasn't been finalized yet:

```php
$malipopay->invoices->update('64a1b2c3d4e5f6a7b8c9d0e1', [
    'dueDate' => '2024-05-15',
    'notes'   => 'Extended payment deadline per customer request.',
    'items'   => [
        [
            'description' => 'Web Development - Landing Page',
            'quantity'    => 1,
            'unitPrice'   => 500000,
        ],
        [
            'description' => 'Hosting Setup (1 year)',
            'quantity'    => 1,
            'unitPrice'   => 150000,
        ],
        [
            'description' => 'Domain Registration (.co.tz)',
            'quantity'    => 1,
            'unitPrice'   => 50000,
        ],
    ],
]);
```

## Recording a Payment

When a customer pays (partially or fully) against an invoice, record it:

```php
$malipopay->invoices->recordPayment([
    'invoiceId'     => '64a1b2c3d4e5f6a7b8c9d0e1',
    'amount'        => 350000,
    'paymentMethod' => 'mobile_money',
    'reference'     => 'PAY-2024-00123',
    'notes'         => 'Partial payment received via M-Pesa',
]);
```

This is useful when:

- A customer pays in installments.
- You receive payment through a channel outside Malipopay and want to keep the invoice status updated.
- You want to track cash or bank transfer payments against the same invoice.

## Approving a Draft Invoice

Invoices can be created as drafts for internal review before sending to the customer. Once approved, the invoice becomes final:

```php
$malipopay->invoices->approveDraft([
    'invoiceId' => '64a1b2c3d4e5f6a7b8c9d0e1',
]);
```

### Draft Workflow

1. **Create** the invoice -- it starts as a draft.
2. **Review** internally -- check amounts, line items, customer details.
3. **Approve** the draft -- the invoice is now active and can be sent to the customer.
4. **Collect payment** or wait for the customer to pay via a payment link.
5. **Record payment** once funds are received.

## Getting the Next Invoice Number

If you want to preview the next auto-generated invoice number (useful for displaying in a form before the user submits):

```php
$next = $malipopay->invoices->nextInvoiceNo();
echo "Next invoice will be: " . $next['invoiceNo'] . "\n";
```

## Invoice Dashboard

Get a summary of your invoicing activity:

```php
$dashboard = $malipopay->invoices->dashboard();

echo "Total invoiced: TZS " . $dashboard['totalInvoiced'] . "\n";
echo "Total paid: TZS " . $dashboard['totalPaid'] . "\n";
echo "Outstanding: TZS " . $dashboard['totalOutstanding'] . "\n";
```

## Complete Example: Invoice-to-Payment Flow

```php
use Malipopay\Malipopay;
use Malipopay\Exceptions\MalipopayException;

$malipopay = new Malipopay('your-api-key');

// 1. Create the invoice
$invoice = $malipopay->invoices->create([
    'customerName'  => 'Baraka Enterprises Ltd',
    'customerPhone' => '255754987654',
    'customerEmail' => 'accounts@baraka.co.tz',
    'dueDate'       => '2024-04-15',
    'items'         => [
        ['description' => 'Consulting Services (40 hrs)', 'quantity' => 40, 'unitPrice' => 50000],
        ['description' => 'Travel Expenses', 'quantity' => 1, 'unitPrice' => 200000],
    ],
    'tax' => 18,
]);

$invoiceId = $invoice['_id'];
echo "Created invoice: " . $invoice['invoiceNo'] . "\n";

// 2. Approve the draft
$malipopay->invoices->approveDraft([
    'invoiceId' => $invoiceId,
]);

// 3. Collect payment via mobile money
try {
    $payment = $malipopay->payments->collect([
        'amount'   => $invoice['total'],
        'phoneNumber' => '255754987654',
        'provider' => 'Vodacom',
    ]);

    // 4. Record the payment against the invoice
    $malipopay->invoices->recordPayment([
        'invoiceId'     => $invoiceId,
        'amount'        => $invoice['total'],
        'paymentMethod' => 'mobile_money',
        'reference'     => $payment['reference'],
    ]);

    echo "Invoice paid in full!\n";
} catch (MalipopayException $e) {
    echo "Payment collection failed: " . $e->getMessage() . "\n";
}
```
