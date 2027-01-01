# Webhooks

Webhooks let Malipopay push real-time notifications to your server when events happen -- a payment is confirmed, a payout fails, an invoice is paid. Instead of polling the API, you set up an endpoint and Malipopay sends an HTTP POST request with the event data as soon as it occurs.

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
$expectedSignature = 'sha256=' . hash_hmac('sha256', $payload, $secret);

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
    case 'payment.confirmed':
        // Also comes for a part payment. paidInFull is further down in this guide.
        if (paidInFull($event)) {
            error_log("Paid in full: {$event['reference']}, TZS {$event['amount']}");
        } else {
            error_log("Not paid in full: {$event['reference']}, TZS {$event['amount']}, {$event['status']}");
        }
        break;

    case 'payment.failed':
        error_log("Not paid: {$event['reference']}. {$event['message']}");
        break;

    case 'payment.refunded':
        error_log("Refunded: {$event['reference']}, TZS {$event['amount']}");
        break;

    case 'payout.confirmed':
        error_log("Payout arrived: {$event['reference']}");
        break;

    case 'payout.failed':
        // Look at the payout before anyone sends it again.
        error_log("Payout failed: {$event['reference']}. {$event['message']}");
        break;

    default:
        error_log("Nothing to do for {$event['event']}");
}
```

## Using the SDK's WebhookVerifier

The client checks the signature and reads the message for you:

```php
<?php

require_once __DIR__ . '/vendor/autoload.php';

use Malipopay\Exceptions\MalipopayException;
use Malipopay\Malipopay;

$malipopay = new Malipopay('your-api-key', ['webhook_secret' => 'whsec_your_webhook_secret']);

$payload = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_MALIPOPAY_SIGNATURE'] ?? '';

try {
    $event = $malipopay->webhooks->constructEvent($payload, $signature);
} catch (MalipopayException $e) {
    http_response_code(401);
    echo json_encode(['error' => 'Verification failed']);
    exit;
}

// The signature is right, and $event is the message.
echo "{$event['event']} for {$event['reference']}\n";
```

Without the client, use `new \Malipopay\Webhooks\WebhookVerifier($secret)`. It has the same `constructEvent`.

**Use the body exactly as it arrived.** The signature is over those bytes. A body that was read into an object and written out again can differ in a space or in the order of the fields, and is then refused.

### When you change the webhook secret

If the old and the new secret work side by side for a time, every message carries two signatures:

| Header | Made with |
| --- | --- |
| `X-Malipopay-Signature` | the old secret |
| `X-Malipopay-Signature-New` | the new secret |

After that time there is only `X-Malipopay-Signature`, made with the new secret. The SDK checks the one header you hand it. To change over without losing a message, check `X-Malipopay-Signature` with the secret you have now. If it does not fit and the second header is there, check that one with the same secret. Refuse the message when neither fits.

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
use Malipopay\Exceptions\MalipopayException;
use Malipopay\Webhooks\WebhookVerifier;

class MalipopayWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $verifier = new WebhookVerifier(config('services.malipopay.webhook_secret'));

        try {
            $event = $verifier->constructEvent(
                $request->getContent(),
                $request->header('X-Malipopay-Signature', '')
            );
        } catch (MalipopayException $e) {
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        // Dispatch to a queued job so we respond fast
        match ($event['event']) {
            'payment.confirmed' => dispatch(new \App\Jobs\HandlePaymentConfirmed($event)),
            'payment.failed'    => dispatch(new \App\Jobs\HandlePaymentFailed($event)),
            'payment.refunded'  => dispatch(new \App\Jobs\HandlePaymentRefunded($event)),
            'payout.confirmed'  => dispatch(new \App\Jobs\HandlePayoutConfirmed($event)),
            'payout.failed'     => dispatch(new \App\Jobs\HandlePayoutFailed($event)),
            'invoice.paid'      => dispatch(new \App\Jobs\HandleInvoicePaid($event)),
            default             => logger()->info("Nothing to do for the Malipopay event: {$event['event']}"),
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

class HandlePaymentConfirmed implements ShouldQueue
{
    use Dispatchable, Queueable;

    public function __construct(public array $event) {}

    public function handle(): void
    {
        // The reference you sent with the payment comes back as customerReference.
        $order = \App\Models\Order::where('reference', $this->event['customerReference'])->first();

        // The same message can arrive twice.
        if (!$order || $order->status === 'paid') {
            return;
        }

        // This event also comes when only part of the amount has arrived.
        $paid = in_array($this->event['status'], ['SUCCESSFUL', 'PAID'], true);
        if (!$paid || $this->event['amount'] < $order->total) {
            return;
        }

        $order->update([
            'status'                => 'paid',
            'paid_at'               => now(),
            'malipopay_reference'   => $this->event['reference'],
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

use Malipopay\Exceptions\MalipopayException;
use Malipopay\Webhooks\WebhookVerifier;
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
            $event = $verifier->constructEvent(
                $request->getContent(),
                $request->headers->get('X-Malipopay-Signature', '')
            );
        } catch (MalipopayException $e) {
            return new JsonResponse(['error' => 'Invalid signature'], 401);
        }

        // Dispatch to Symfony Messenger for async processing. The handler checks the status and
        // the amount before it marks an order as paid, as the Laravel job above does.
        match ($event['event']) {
            'payment.confirmed' => $bus->dispatch(new \App\Message\PaymentConfirmed($event)),
            'payment.failed'    => $bus->dispatch(new \App\Message\PaymentFailed($event)),
            default             => null,
        };

        return new JsonResponse(['received' => true]);
    }
}
```

## Event Types

The name is in `event`:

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

### What a message looks like

All fields are at the top level. There is no `data` field.

```json
{
  "timestamp": "20270101091530",
  "reference": "ML00001",
  "customerReference": "ORDER-1001",
  "amount": 45000,
  "merchantAccountId": "DUKA LA ASHA",
  "status": "SUCCESSFUL",
  "type": "CHARGE",
  "customer": {
    "firstname": "Asha",
    "lastname": "Juma",
    "phoneNumber": "255700000001",
    "mno": "Vodacom"
  },
  "transactionId": "MP270101000001",
  "payloadSignature": "de2e4295896f7563046781e041bf8b7ecfd8bbc6808f4366d832f43100e77317",
  "event": "payment.confirmed",
  "service": "Collection",
  "message": "The payment was received.",
  "code": 91000,
  "channel": "MOBILE",
  "collections": [
    {
      "channel": "MOBILE",
      "amount": 45000,
      "provider": "Vodacom"
    }
  ]
}
```

| Field | What it is |
| --- | --- |
| `event` | What happened. Use this to decide what to do |
| `reference` | Malipopay's reference for the payment |
| `customerReference` | Your own reference, when you sent one |
| `status` | The payment's status |
| `amount` | What has been paid so far, or what was sent or refunded. `0` when nothing was paid |
| `type` | The kind of payment, such as `CHARGE` (money in) or `PAYOUT` (money out). It is not the event |
| `message` | One sentence you can show to a person |
| `code` | The outcome as a number, the same for every network. `91051` means that the customer cancelled |
| `channel`, `collections` | Money in only: how it was paid |

### Is the order paid in full?

`payment.confirmed` also comes when only part of the amount has arrived. So check two things before you hand over anything: `status` is `SUCCESSFUL` or `PAID`, and `amount` is at least what the order costs.

```php
/** True when the whole order is paid. */
function paidInFull(array $event): bool
{
    $total = orderTotal($event['customerReference'] ?? null); // from your own records
    $paid = in_array($event['status'], ['SUCCESSFUL', 'PAID'], true);

    return $paid && $total !== null && $event['amount'] >= $total;
}
```

`orderTotal` is your own function: what the order costs in your own records. Do not take the price from the message. `amount` is everything that has come in through Malipopay so far, not only the last part. If you also took cash for the order, it is not in `amount`: look at that order yourself.

### If you used version 1.1.0 or older

The old guide told you to take the details from `$event['data']`, and our example read the name from `$event['type']`, and to look for names such as `payment.completed`. Malipopay never sent those, so that code never saw a payment. Read the name from `$event['event']`, and take `reference`, `amount` and `status` from the event itself.

## Best Practices

### Respond 200 First, Process Later

Malipopay waits 30 seconds for a `2xx` answer. Without one, it sends the same message again, up to 5 times in all: after 1 minute, 5 minutes, 15 minutes and 1 hour. Always return `200` immediately, then process the event asynchronously:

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

### Handle the Same Message Twice

The same message can arrive more than once. Look at what you already stored before you act. Use `reference`, `event` and `amount` together: one payment can be paid in parts, or confirmed and refunded later, and every message carries the same reference.

```php
$key = implode('|', [$event['reference'], $event['event'], $event['amount']]);

// A unique index on message_key makes the second insert do nothing. When the
// work fails, the transaction takes the key away, and the message comes again.
$db->beginTransaction();
$added = $db->prepare('INSERT IGNORE INTO processed_webhooks (message_key, processed_at) VALUES (?, NOW())');
$added->execute([$key]);

if ($added->rowCount() > 0) { // 0: already handled
    processPayment($event);
}
$db->commit();
```

**Two copies can arrive at the same moment.** Then both find nothing stored. Take a lock on the `reference` while you handle a message, or write a unique key of `reference`, `event` and `amount` in the same database transaction as the change to the order.

**An old message can arrive late.** When a message comes again, it keeps the `timestamp` it was first made with, and that can be more than an hour ago. Store the `timestamp` of the last message you handled for each `reference`, and do not change the order for an older one. Otherwise a late `payment.confirmed` makes a refunded payment look paid.

### Handle Events You Do Not Know

New events may be added. The SDK hands them to you with their name in `event`, also when this version does not know them. Keep a `default` branch.

### Always Verify Signatures

Never skip signature verification, even in development. If you skip it during development, you might forget to add it back before going to production:

```php
$verifier = new WebhookVerifier($webhookSecret);
$event = $verifier->constructEvent($payload, $signature); // Throws on failure
```

### Log Everything

Webhook debugging is hard because you can't reproduce the request easily. Log the raw payload and your processing result:

```php
error_log("Webhook received: " . $payload);

try {
    processEvent($event);
    error_log("Webhook processed: " . $event['event'] . " - " . $event['reference']);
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
