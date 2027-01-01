# SMS

The SMS resource lets you send transactional and promotional messages to Tanzanian phone numbers. Use it for payment confirmations, OTPs, appointment reminders, marketing campaigns, and more.

All SMS methods are accessed via `$malipopay->sms`.

## Sending a Single SMS

```php
use Malipopay\Malipopay;
use Malipopay\Exceptions\MalipopayException;

$malipopay = new Malipopay('your-api-key');

try {
    $malipopay->sms->send([
        'sender'      => 'MYSHOP',
        'phoneNumber' => '255712345678',
        'message'     => 'Your payment of TZS 25,000 has been received. Reference: PAY-2024-00123. Thank you!',
    ]);

    echo "SMS sent\n";
} catch (MalipopayException $e) {
    echo "SMS failed: " . $e->getMessage() . "\n";
}
```

The fields:

| Field | Meaning |
|-------|---------|
| `sender` | Your registered sender ID |
| `phoneNumber` | The number, as `255xxxxxxxxx` |
| `message` | The text |

## Bulk SMS

Send the same message to several people in one call. `phoneNumber` is a list here, and the message can have up to 255 characters:

```php
try {
    $malipopay->sms->sendBulk([
        'sender'      => 'MYSERVICE',
        'phoneNumber' => ['255712345678', '255754987654', '255678901234'],
        'message'     => 'Reminder: Your subscription renews tomorrow. Make sure your M-Pesa has sufficient balance.',
    ]);

    echo "Accepted\n";
} catch (MalipopayException $e) {
    echo "Bulk SMS failed: " . $e->getMessage() . "\n";
}
```

To send each person their own text, call `send()` once for each of them.

## Scheduled SMS

Send a message later. `phoneNumber` is a list here too, and `date` is the time in ISO 8601 format:

```php
$malipopay->sms->schedule([
    'sender'      => 'CLINIC',
    'phoneNumber' => ['255712345678'],
    'message'     => 'Good morning! Your appointment at Muhimbili Clinic is today at 10:00 AM.',
    'date'        => '2027-04-15T07:00:00+03:00',
]);
```

## Finding a Message

```php
$messages = $malipopay->sms->list(['page' => 1, 'limit' => 25]);
$message = $malipopay->sms->get('64a1b2c3d4e5f6a7b8c9d0e1');
```

## Sender ID Guidelines

A sender ID is the name that appears as the "from" field on the recipient's phone. In Tanzania, sender IDs must follow TCRA (Tanzania Communications Regulatory Authority) rules:

- **Maximum 11 characters** -- alphanumeric, no spaces or special characters.
- **Must be registered** -- contact Malipopay support to register your sender ID before using it.
- **Approval takes 1-3 business days** -- plan ahead when setting up a new sender ID.

Good sender IDs: `MYSHOP`, `CLINICTZ`, `BARAKA`, `PAYALERT`

Bad sender IDs: `My Shop` (spaces), `A_VERY_LONG_NAME` (too long), `$CASH$` (special characters)

## Complete Example: Payment Receipt via SMS

```php
use Malipopay\Malipopay;
use Malipopay\Exceptions\MalipopayException;

$malipopay = new Malipopay('your-api-key');

// 1. Collect payment
try {
    $payment = $malipopay->payments->collect([
        'amount'   => 45000,
        'phoneNumber' => '255712345678',
        'provider' => 'Vodacom',
    ]);

    $reference = $payment['reference'];

    // 2. The customer has not paid yet. Send the receipt from your webhook handler,
    //    when the whole order is paid (see paidInFull in the webhook guide):
    //
    //    $malipopay->sms->send([
    //        'sender'      => 'MYSHOP',
    //        'phoneNumber' => $event['customer']['phoneNumber'],
    //        'message'     => "Payment confirmed! TZS {$event['amount']} received. Ref: {$event['reference']}.",
    //    ]);

} catch (MalipopayException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
```

## SMS Pricing

SMS pricing depends on your Malipopay plan and volume. Messages to all Tanzanian networks are supported. Check your dashboard under **Settings > SMS** for your current rates and balance.

> **Tip:** Use the UAT environment to test SMS integration without incurring charges. UAT SMS messages are simulated and won't actually be delivered to the phone.
