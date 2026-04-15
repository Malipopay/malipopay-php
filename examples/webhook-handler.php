<?php

/**
 * Example: Handle Malipopay webhook events
 *
 * This example shows how to verify and process incoming
 * webhook notifications from Malipopay.
 *
 * Deploy this as an endpoint at your callbackUrl, e.g.:
 *   https://yourapp.com/webhooks/malipopay
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Malipopay\Malipopay;
use Malipopay\Exceptions\MalipopayException;

$client = new Malipopay('your_api_key_here', [
    'webhook_secret' => 'whsec_your_webhook_secret_here',
]);

// Read the raw request body
$payload = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_MALIPOPAY_SIGNATURE'] ?? '';

try {
    // Verify signature and parse the event
    $event = $client->webhooks->constructEvent($payload, $signature);

    // Handle different event types
    switch ($event['type']) {
        case 'payment.completed':
            $data = $event['data'];
            echo "Payment completed: {$data['reference']}\n";
            echo "Amount: {$data['amount']} {$data['currency']}\n";
            // Update your order/invoice status in your database
            break;

        case 'payment.failed':
            $data = $event['data'];
            echo "Payment failed: {$data['reference']}\n";
            // Notify customer, retry, or mark as failed
            break;

        case 'collection.completed':
            $data = $event['data'];
            echo "Collection completed: {$data['reference']}\n";
            break;

        case 'disbursement.completed':
            $data = $event['data'];
            echo "Disbursement completed: {$data['reference']}\n";
            break;

        case 'invoice.paid':
            $data = $event['data'];
            echo "Invoice paid: {$data['invoiceNo']}\n";
            break;

        default:
            echo "Unhandled event type: {$event['type']}\n";
    }

    // Respond with 200 to acknowledge receipt
    http_response_code(200);
    echo json_encode(['received' => true]);

} catch (MalipopayException $e) {
    // Signature verification failed or invalid payload
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
