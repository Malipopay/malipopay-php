<?php

/**
 * Example: Collect mobile money payment via Malipopay
 *
 * This example shows how to initiate a mobile money collection
 * from a customer's phone (USSD push to customer).
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Malipopay\Malipopay;
use Malipopay\Exceptions\MalipopayException;
use Malipopay\Exceptions\ValidationException;

$client = new Malipopay('your_api_key_here', [
    'environment' => 'uat', // Use 'production' for live
]);

try {
    // Collect TZS 50,000 from a Vodacom M-Pesa number
    $payment = $client->payments->collect([
        'amount' => 50000,
        'currency' => 'TZS',
        'phoneNumber' => '255712345678',
        'reference' => 'INV-2026-001',
        'description' => 'Payment for Invoice INV-2026-001',
        'callbackUrl' => 'https://yourapp.com/webhooks/malipopay',
    ]);

    echo "Collection initiated!\n";
    echo "Reference: " . $payment['reference'] . "\n";
    echo "Status: " . $payment['status'] . "\n";

    // Verify the payment status later
    $verified = $client->payments->verify($payment['reference']);
    echo "Verified status: " . $verified['status'] . "\n";

} catch (ValidationException $e) {
    echo "Validation error: " . $e->getMessage() . "\n";
    if ($e->getFields()) {
        foreach ($e->getFields() as $field => $error) {
            echo "  - $field: $error\n";
        }
    }
} catch (MalipopayException $e) {
    echo "Malipopay error: " . $e->getMessage() . "\n";
    echo "Status code: " . $e->getStatusCode() . "\n";
}
