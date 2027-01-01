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
    'webhook_secret' => 'whsec_your_webhook_secret',
]);

// Read the raw request body
$payload = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_MALIPOPAY_SIGNATURE'] ?? '';

try {
    // Verify signature and parse the event
    $event = $client->webhooks->constructEvent($payload, $signature);

    // The name is in `event`
    switch ($event['event']) {
        case 'payment.confirmed':
            // status is PARTIAL when only part of the amount has arrived.
            // Your own reference is in $event['customerReference'].
            echo "Paid: {$event['reference']}, TZS {$event['amount']}, {$event['status']}\n";
            break;

        case 'payment.failed':
            echo "Not paid: {$event['reference']}. {$event['message']}\n";
            break;

        case 'payment.refunded':
            echo "Refunded: {$event['reference']}, TZS {$event['amount']}\n";
            break;

        case 'payout.confirmed':
            echo "Payout arrived: {$event['reference']}\n";
            break;

        case 'payout.failed':
            // Look at the payout before anyone sends it again.
            echo "Payout failed: {$event['reference']}. {$event['message']}\n";
            break;

        default:
            echo "Nothing to do for {$event['event']}\n";
    }

    // Respond with 200 to acknowledge receipt
    http_response_code(200);
    echo json_encode(['received' => true]);

} catch (MalipopayException $e) {
    // Signature verification failed or invalid payload
    http_response_code(401);
    echo json_encode(['error' => $e->getMessage()]);
}
