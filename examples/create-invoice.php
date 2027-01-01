<?php

/**
 * Example: make an invoice, and record a payment in cash.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Malipopay\Malipopay;
use Malipopay\Exceptions\MalipopayException;

$client = new Malipopay('your_api_key_here', [
    'environment' => 'uat',
]);

try {
    // The customer is saved by itself, by phone number
    $invoice = $client->invoices->create([
        'type' => 'INVOICE',  // leave it out to make a draft
        'customer' => [
            'firstname' => 'Juma',
            'lastname' => 'Bakari',
            'phoneNumber' => '255712345678',
        ],
        'items' => [
            ['name' => 'Website', 'description' => 'Website development', 'quantity' => 1, 'unit_price' => 2000000, 'tax_code' => 1],
            ['name' => 'Hosting', 'description' => 'Hosting, per month', 'quantity' => 12, 'unit_price' => 50000, 'tax_code' => 1],
        ],
        'due_date' => '2027-02-15',
        'notes' => 'Thank you for your business',
    ]);

    echo "Invoice: " . $invoice['invoice_no'] . "\n";
    echo "Total: " . $invoice['total'] . "\n";

    // The customer paid a part in cash
    $client->invoices->recordPayment([
        'invoice_no' => $invoice['invoice_no'],
        'amount' => 500000,
        'channel' => 'CASH',
    ]);
} catch (MalipopayException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
