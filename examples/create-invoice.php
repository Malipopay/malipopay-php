<?php

/**
 * Example: Create and manage an invoice via MaliPoPay
 *
 * This example shows how to create an invoice, retrieve it,
 * and record a payment against it.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use MaliPoPay\MaliPoPay;
use MaliPoPay\Exceptions\MaliPoPayException;

$client = new MaliPoPay('your_api_key_here', [
    'environment' => 'uat',
]);

try {
    // Get the next available invoice number
    $nextNo = $client->invoices->nextInvoiceNo();
    echo "Next invoice number: $nextNo\n";

    // Create an invoice
    $invoice = $client->invoices->create([
        'invoiceNo' => $nextNo,
        'customerName' => 'Acme Corp Ltd',
        'customerEmail' => 'billing@acmecorp.co.tz',
        'customerPhone' => '255712345678',
        'dueDate' => '2026-05-12',
        'currency' => 'TZS',
        'items' => [
            [
                'description' => 'Web Development Services',
                'quantity' => 1,
                'unitPrice' => 2500000,
            ],
            [
                'description' => 'Hosting (12 months)',
                'quantity' => 12,
                'unitPrice' => 50000,
            ],
        ],
        'notes' => 'Payment due within 30 days.',
    ]);

    echo "Invoice created!\n";
    echo "Invoice ID: " . $invoice['_id'] . "\n";
    echo "Invoice No: " . $invoice['invoiceNo'] . "\n";

    // List all invoices
    $invoices = $client->invoices->list(['page' => 1, 'limit' => 10]);
    echo "Total invoices: " . count($invoices) . "\n";

    // Record a partial payment
    $client->invoices->recordPayment([
        'invoiceId' => $invoice['_id'],
        'amount' => 1000000,
        'paymentMethod' => 'mobile_money',
        'reference' => 'MPESA-TXN-12345',
    ]);

    echo "Payment recorded successfully.\n";

} catch (MaliPoPayException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
