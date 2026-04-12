# SMS

The SMS resource lets you send transactional and promotional messages to Tanzanian phone numbers. Use it for payment confirmations, OTPs, appointment reminders, marketing campaigns, and more.

All SMS methods are accessed via `$malipopay->sms`.

## Sending a Single SMS

```php
use MaliPoPay\MaliPoPay;
use MaliPoPay\Exceptions\MaliPoPayException;

$malipopay = new MaliPoPay('your-api-key');

try {
    $result = $malipopay->sms->send([
        'to'      => '255712345678',
        'message' => 'Your payment of TZS 25,000 has been received. Reference: PAY-2024-00123. Thank you!',
    ]);

    echo "Message ID: " . $result['messageId'] . "\n";
    echo "Status: " . $result['status'] . "\n";
} catch (MaliPoPayException $e) {
    echo "SMS failed: " . $e->getMessage() . "\n";
}
```

### With a Custom Sender ID

If you have a registered sender ID, use it instead of the default:

```php
$result = $malipopay->sms->send([
    'to'       => '255754123456',
    'message'  => 'Your order #4521 has been shipped. Track it at https://yourshop.co.tz/track/4521',
    'senderId' => 'YOURSHOP',
]);
```

## Bulk SMS

Send the same message to multiple recipients at once. This is much more efficient than looping through individual `send()` calls:

```php
try {
    $result = $malipopay->sms->sendBulk([
        'to' => [
            '255712345678',
            '255754987654',
            '255678901234',
            '255624567890',
        ],
        'message'  => 'Reminder: Your subscription renews tomorrow. Make sure your M-Pesa has sufficient balance.',
        'senderId' => 'MYSERVICE',
    ]);

    echo "Batch ID: " . $result['batchId'] . "\n";
    echo "Total recipients: " . $result['totalRecipients'] . "\n";
    echo "Accepted: " . $result['accepted'] . "\n";
    echo "Rejected: " . $result['rejected'] . "\n";
} catch (MaliPoPayException $e) {
    echo "Bulk SMS failed: " . $e->getMessage() . "\n";
}
```

### Bulk with Personalized Messages

If you need different messages for each recipient, send an array of individual message objects:

```php
$result = $malipopay->sms->sendBulk([
    'messages' => [
        [
            'to'      => '255712345678',
            'message' => 'Hello Juma, your invoice INV-0042 for TZS 500,000 is due on April 30.',
        ],
        [
            'to'      => '255754987654',
            'message' => 'Hello Amina, your invoice INV-0043 for TZS 250,000 is due on April 30.',
        ],
        [
            'to'      => '255678901234',
            'message' => 'Hello Baraka, your invoice INV-0044 for TZS 175,000 is due on April 30.',
        ],
    ],
    'senderId' => 'MYSERVICE',
]);
```

## Scheduled SMS

Send a message at a specific date and time in the future:

```php
$result = $malipopay->sms->schedule([
    'to'          => '255712345678',
    'message'     => 'Good morning! Your appointment at Muhimbili Clinic is today at 10:00 AM. Reply YES to confirm.',
    'senderId'    => 'CLINIC',
    'scheduledAt' => '2024-04-15T07:00:00+03:00',  // EAT timezone
]);

echo "Scheduled message ID: " . $result['messageId'] . "\n";
echo "Scheduled for: " . $result['scheduledAt'] . "\n";
```

### Scheduling Bulk SMS

Combine scheduling with bulk sending for campaigns:

```php
$result = $malipopay->sms->scheduleBulk([
    'to' => [
        '255712345678',
        '255754987654',
        '255678901234',
    ],
    'message'     => 'Flash sale! 30% off all items this weekend at Kariakoo Market. Shop now at https://yourshop.co.tz',
    'senderId'    => 'YOURSHOP',
    'scheduledAt' => '2024-04-19T09:00:00+03:00',  // Friday morning
]);
```

## Checking SMS Status

After sending, you can check whether the message was delivered:

```php
$status = $malipopay->sms->getStatus($result['messageId']);

echo "Status: " . $status['status'] . "\n";           // DELIVERED, SENT, FAILED, PENDING
echo "Delivered at: " . ($status['deliveredAt'] ?? 'N/A') . "\n";
```

## Sender ID Guidelines

A sender ID is the name that appears as the "from" field on the recipient's phone. In Tanzania, sender IDs must follow TCRA (Tanzania Communications Regulatory Authority) rules:

- **Maximum 11 characters** -- alphanumeric, no spaces or special characters.
- **Must be registered** -- contact MaliPoPay support to register your sender ID before using it.
- **Approval takes 1-3 business days** -- plan ahead when setting up a new sender ID.
- **Default sender ID** -- if you don't specify one, MaliPoPay uses a shared default.

Good sender IDs: `MYSHOP`, `CLINICTZ`, `BARAKA`, `PAYALERT`

Bad sender IDs: `My Shop` (spaces), `A_VERY_LONG_NAME` (too long), `$CASH$` (special characters)

## Complete Example: Payment Receipt via SMS

```php
use MaliPoPay\MaliPoPay;
use MaliPoPay\Exceptions\MaliPoPayException;

$malipopay = new MaliPoPay('your-api-key');

// 1. Collect payment
try {
    $payment = $malipopay->payments->collect([
        'amount'   => 45000,
        'phone'    => '255712345678',
        'provider' => 'Vodacom',
    ]);

    $reference = $payment['reference'];

    // 2. After payment confirmation (e.g., in a webhook handler), send a receipt
    $malipopay->sms->send([
        'to'       => '255712345678',
        'message'  => "Payment confirmed! TZS 45,000 received. Ref: {$reference}. Thank you for shopping with us.",
        'senderId' => 'MYSHOP',
    ]);

} catch (MaliPoPayException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
```

## SMS Pricing

SMS pricing depends on your MaliPoPay plan and volume. Messages to all Tanzanian networks are supported. Check your dashboard under **Settings > SMS** for your current rates and balance.

> **Tip:** Use the UAT environment to test SMS integration without incurring charges. UAT SMS messages are simulated and won't actually be delivered to the phone.
