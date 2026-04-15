# Webhooks

Webhooks let Malipopay push real-time notifications to your server when events happen -- a payment completes, a disbursement fails, an invoice is paid. Instead of polling the API, you set up an endpoint and Malipopay sends an HTTP POST request with the event data as soon as it occurs.

## Setting Up a Webhook Endpoint

1. Sign in to the Malipopay dashboard at [app.malipopay.co.tz](https://app.malipopay.co.tz).
2. Navigate to **Settings > Webhooks**.
3. Enter your endpoint URL (e.g., `https://yourapp.co.tz/webhooks/malipopay`).
4. Select the events you want to receive.
5. Copy the **webhook secret** -- you'll use this to verify that incoming requests genuinely come from Malipopay.

> **Important:** Your endpoint must be publicly accessible over HTTPS. Malipopay will not deliver webhooks to `http://` URLs in production.

## Raw PHP Example

If you're not using a framework, handle the webhook with plain PHP:

```php
<?php

// webhook.php

// 1. Read the raw request body BEFORE any other processing
$payload = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_MALIPOPAY_SIGNATURE'] ?? '';

// 2. Verify the signature
$secret = 'whsec_your_webhook_secret';
$expectedSignature = hash_hmac('sha256', $payload, $secret);

if (!hash_equals($expectedSignature, $signature)) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid signature']);
    exit;
}

// 3. Respond with 200 immediately -- before doing any heavy work
http_response_code(200);
echo json_encode(['received' => true]);

// Flush the response so Malipopay doesn't wait
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
}

// 4. Now process the event
$event = json_decode($payload, true);

switch ($event['event']) {
    case 'payment.completed':
        $reference = $event['data']['reference'];
        $amount = $event['data']['amount'];
        // Mark order as paid, send receipt, etc.
        error_log("Payment completed: {$reference} - TZS {$amount}");
        break;

    case 'payment.failed':
        $reference = $event['data']['reference'];
        $reason = $event['data']['reason'] ?? 'Unknown';
        // Notify the customer, retry, or cancel the order
        error_log("Payment failed: {$reference} - {$reason}");
        break;

    case 'disbursement.completed':
        // Confirm the payout was sent
        error_log("Disbursement completed: " . $event['data']['reference']);
        break;

    default:
        error_log("Unhandled event: " . $event['event']);
}
```

## Using the SDK's WebhookVerifier

The SDK provides a `WebhookVerifier` class that handles signature verification for you:

```php
<?php

require_once __DIR__ . '/vendor/autoload.php';

use Malipopay\WebhookVerifier;
use Malipopay\Exceptions\WebhookVerificationException;

$payload = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_MALIPOPAY_SIGNATURE'] ?? '';

$verifier = new WebhookVerifier('whsec_your_webhook_secret');

try {
    $event = $verifier->verify($payload, $signature);

    // $event is the parsed payload -- signature is valid
    echo "Event type: " . $event['event'] . "\n";

} catch (WebhookVerificationException $e) {
    http_response_code(401);
    echo json_encode(['error' => 'Verification failed']);
    exit;
}
```

## Laravel Example

### Route

Register the webhook route in `routes/api.php`. Exclude it from CSRF verification since Malipopay sends the request, not a browser:

```php
// routes/api.php

use App\Http\Controllers\MalipopayWebhookController;

Route::post('/webhooks/malipopay', [MalipopayWebhookController::class, 'handle']);
```

If you're using Laravel's default CSRF middleware, add the route to the `$except` array in `App\Http\Middleware\VerifyCsrfToken`:

```php
protected $except = [
    'webhooks/malipopay',
];
```

### Controller

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Malipopay\WebhookVerifier;
use Malipopay\Exceptions\WebhookVerificationException;

class MalipopayWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $verifier = new WebhookVerifier(config('services.malipopay.webhook_secret'));

        try {
            $event = $verifier->verify(
                $request->getContent(),
                $request->header('X-Malipopay-Signature', '')
            );
        } catch (WebhookVerificationException $e) {
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        // Dispatch to a queued job so we respond fast
        match ($event['event']) {
            'payment.completed'      => dispatch(new \App\Jobs\HandlePaymentCompleted($event['data'])),
            'payment.failed'         => dispatch(new \App\Jobs\HandlePaymentFailed($event['data'])),
            'disbursement.completed' => dispatch(new \App\Jobs\HandleDisbursementCompleted($event['data'])),
            'disbursement.failed'    => dispatch(new \App\Jobs\HandleDisbursementFailed($event['data'])),
            'invoice.paid'           => dispatch(new \App\Jobs\HandleInvoicePaid($event['data'])),
            default                  => logger()->info("Unhandled Malipopay event: {$event['event']}"),
        };

        return response()->json(['received' => true]);
    }
}
```

### Example Job

```php
<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class HandlePaymentCompleted implements ShouldQueue
{
    use Dispatchable, Queueable;

    public function __construct(public array $data) {}

    public function handle(): void
    {
        $order = \App\Models\Order::where('payment_reference', $this->data['reference'])->first();

        if (!$order) {
            return;
        }

        $order->update([
            'status'  => 'paid',
            'paid_at' => now(),
        ]);

        // Send receipt SMS, update inventory, etc.
    }
}
```

## Symfony Example

### Controller

```php
<?php

namespace App\Controller;

use Malipopay\WebhookVerifier;
use Malipopay\Exceptions\WebhookVerificationException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Messenger\MessageBusInterface;

class MalipopayWebhookController extends AbstractController
{
    #[Route('/webhooks/malipopay', methods: ['POST'])]
    public function handle(Request $request, MessageBusInterface $bus): JsonResponse
    {
        $verifier = new WebhookVerifier($this->getParameter('malipopay_webhook_secret'));

        try {
            $event = $verifier->verify(
                $request->getContent(),
                $request->headers->get('X-Malipopay-Signature', '')
            );
        } catch (WebhookVerificationException $e) {
            return new JsonResponse(['error' => 'Invalid signature'], 401);
        }

        // Dispatch to Symfony Messenger for async processing
        match ($event['event']) {
            'payment.completed'   => $bus->dispatch(new \App\Message\PaymentCompleted($event['data'])),
            'payment.failed'      => $bus->dispatch(new \App\Message\PaymentFailed($event['data'])),
            default               => null,
        };

        return new JsonResponse(['received' => true]);
    }
}
```

## Event Types

Malipopay sends the following webhook events:

| Event | Description |
|-------|-------------|
| `payment.completed` | A mobile money collection was confirmed by the customer and processed successfully. |
| `payment.failed` | A collection failed -- the customer cancelled, had insufficient balance, or the request timed out. |
| `payment.pending` | A collection was initiated and is waiting for the customer to confirm on their phone. |
| `disbursement.completed` | A disbursement (payout) was delivered to the recipient's mobile money or bank account. |
| `disbursement.failed` | A disbursement could not be delivered. |
| `invoice.paid` | An invoice was fully paid. |
| `invoice.partially_paid` | A partial payment was recorded against an invoice. |
| `invoice.overdue` | An invoice has passed its due date without being fully paid. |

### Event Payload Structure

Every webhook POST body follows this structure:

```json
{
    "event": "payment.completed",
    "timestamp": "2024-03-15T10:30:00Z",
    "data": {
        "reference": "PAY-2024-00456",
        "amount": 25000,
        "phone": "255712345678",
        "provider": "Vodacom",
        "status": "SUCCESS",
        "metadata": {
            "order_id": "ORD-1234"
        }
    }
}
```

## Best Practices

### Respond 200 First, Process Later

Malipopay waits up to 10 seconds for a response. If your endpoint takes too long, the delivery is marked as failed and retried. Always return `200` immediately, then process the event asynchronously:

```php
// Bad -- processing before responding
$event = json_decode(file_get_contents('php://input'), true);
updateDatabase($event);        // This might take 3 seconds
sendReceiptEmail($event);      // Another 2 seconds
http_response_code(200);       // Malipopay might have already timed out

// Good -- respond first, process after
http_response_code(200);
echo '{"received": true}';
fastcgi_finish_request();      // Close the connection
updateDatabase($event);
sendReceiptEmail($event);
```

In Laravel, dispatch a queued job. In Symfony, use Messenger. In raw PHP, use `fastcgi_finish_request()` or write to a queue (Redis, database, etc.).

### Implement Idempotency

Malipopay may deliver the same event more than once -- for example, if your server returned a 200 but the network dropped the response before Malipopay received it. Your handler must be safe to run multiple times for the same event:

```php
// Use the payment reference as an idempotency key
$reference = $event['data']['reference'];

// Check if you've already processed this event
$existing = $db->query(
    "SELECT id FROM processed_webhooks WHERE reference = ?",
    [$reference]
);

if ($existing) {
    // Already handled -- skip
    return;
}

// Process and record
processPayment($event['data']);
$db->query(
    "INSERT INTO processed_webhooks (reference, event, processed_at) VALUES (?, ?, NOW())",
    [$reference, $event['event']]
);
```

### Always Verify Signatures

Never skip signature verification, even in development. If you skip it during development, you might forget to add it back before going to production:

```php
$verifier = new WebhookVerifier($webhookSecret);
$event = $verifier->verify($payload, $signature); // Throws on failure
```

### Log Everything

Webhook debugging is hard because you can't reproduce the request easily. Log the raw payload and your processing result:

```php
error_log("Webhook received: " . $payload);

try {
    processEvent($event);
    error_log("Webhook processed: " . $event['event'] . " - " . $event['data']['reference']);
} catch (\Exception $e) {
    error_log("Webhook processing failed: " . $e->getMessage());
    // Still return 200 -- you don't want Malipopay to retry if YOUR code has a bug
}
```

### Test with UAT

Malipopay's UAT environment sends real webhook requests to your endpoint. Use it to test your integration end-to-end before going live. You can trigger webhooks by making test payments in UAT.

### Use HTTPS

Production webhooks are only delivered to HTTPS endpoints. During development, use a tunneling tool like [ngrok](https://ngrok.com) to expose your local server:

```bash
ngrok http 8000
# Use the generated https://xxxx.ngrok.io/webhooks/malipopay URL in the dashboard
```
