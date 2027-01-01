# Error Handling

The Malipopay PHP SDK uses exceptions to signal errors. Every exception extends the base `MalipopayException` class, so you can catch all SDK errors in one place or handle specific error types individually.

## Exception Hierarchy

```
MalipopayException
  |-- AuthenticationException    (HTTP 401)
  |-- PermissionException        (HTTP 403)
  |-- NotFoundException          (HTTP 404)
  |-- ValidationException        (HTTP 422)
  |-- RateLimitException         (HTTP 429)
  |-- ApiException               (HTTP 5xx)
  |-- ConnectionException        (network/timeout)
```

All exception classes live under the `Malipopay\Exceptions` namespace.

## Catching All Errors

The simplest approach -- catch `MalipopayException` to handle any SDK error:

```php
use Malipopay\Malipopay;
use Malipopay\Exceptions\MalipopayException;

$malipopay = new Malipopay('your-api-key');

try {
    $result = $malipopay->payments->collect([
        'amount'   => 15000,
        'phoneNumber' => '255712345678',
        'provider' => 'Vodacom',
    ]);
} catch (MalipopayException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Code: " . $e->getCode() . "\n";
}
```

## Handling Specific Exceptions

For production applications, catch specific exception types so you can respond appropriately:

### AuthenticationException (401)

Thrown when your API key is invalid, expired, or missing.

```php
use Malipopay\Exceptions\AuthenticationException;

try {
    $result = $malipopay->payments->collect([
        'amount'   => 10000,
        'phoneNumber' => '255754123456',
        'provider' => 'Airtel',
    ]);
} catch (AuthenticationException $e) {
    // Your API key is wrong or has been revoked
    // Do NOT retry -- fix the key first
    error_log("Auth failed: " . $e->getMessage());

    // Alert your team -- this likely means the key was rotated
    // or the environment (UAT vs production) is mismatched
}
```

**Common causes:**
- Using a UAT API key against the production base URL (or vice versa).
- The API key was regenerated in the dashboard but your config still has the old one.
- The `apiToken` header is missing or malformed.

### PermissionException (403)

Thrown when your API key is valid but doesn't have permission to perform the requested action.

```php
use Malipopay\Exceptions\PermissionException;

try {
    $result = $malipopay->payments->disburse([
        'amount'   => 500000,
        'phoneNumber' => '255712345678',
        'provider' => 'Vodacom',
    ]);
} catch (PermissionException $e) {
    // Your account doesn't have disbursement enabled
    error_log("Permission denied: " . $e->getMessage());
}
```

**Common causes:**
- Disbursement is not enabled for your account (contact Malipopay support).
- Your account is on a plan that doesn't include the requested feature.

### NotFoundException (404)

Thrown when the resource you're trying to access doesn't exist.

```php
use Malipopay\Exceptions\NotFoundException;

try {
    $payment = $malipopay->payments->get('PAY-DOES-NOT-EXIST');
} catch (NotFoundException $e) {
    // The payment reference is wrong or the payment was deleted
    echo "Not found: " . $e->getMessage() . "\n";
}
```

**Common causes:**
- Typo in the payment reference, customer ID, or invoice number.
- Looking up a resource that was created in a different environment (UAT vs production).

### ValidationException (422)

Thrown when the request parameters are invalid. This exception provides access to the specific field errors:

```php
use Malipopay\Exceptions\ValidationException;

try {
    $result = $malipopay->payments->collect([
        'amount'   => -500,              // Negative amount
        'phoneNumber' => '07123',           // Too short
        'provider' => 'InvalidNetwork',  // Not a valid provider
    ]);
} catch (ValidationException $e) {
    echo "Validation failed: " . $e->getMessage() . "\n";

    // Get the individual field errors
    $fields = $e->getFields();
    if ($fields) {
        foreach ($fields as $field => $message) {
            echo "  {$field}: {$message}\n";
        }
    }
}
```

**Common causes:**
- Phone number is not in the `255xxxxxxxxx` format (12 digits, starting with 255).
- Amount is zero, negative, or below the minimum for the provider.
- Required fields are missing.
- Provider value doesn't match one of: `Vodacom`, `Airtel`, `Tigo`, `Halotel`, `TTCL`.

### RateLimitException (429)

Thrown when you've sent too many requests in a short period.

```php
use Malipopay\Exceptions\RateLimitException;

try {
    $result = $malipopay->payments->collect([
        'amount'   => 5000,
        'phoneNumber' => '255712345678',
        'provider' => 'Vodacom',
    ]);
} catch (RateLimitException $e) {
    // Back off and retry after the suggested wait time
    $retryAfter = $e->getRetryAfter(); // seconds
    echo "Rate limited. Retry after {$retryAfter} seconds.\n";

    sleep($retryAfter);
    // Then retry the request
}
```

**Best approach:** Implement exponential backoff rather than flooding the API with retries.

### ApiException (5xx)

Thrown when the Malipopay server encounters an internal error. The payment may still have been created, so [check before you send it again](#when-a-payment-call-gets-no-clear-answer).

```php
use Malipopay\Exceptions\ApiException;

try {
    $result = $malipopay->payments->collect([
        'amount'   => 20000,
        'phoneNumber' => '255678901234',
        'provider' => 'Tigo',
    ]);
} catch (ApiException $e) {
    // Server-side error. The payment may exist: check before sending again
    error_log("Malipopay server error: " . $e->getMessage());
}
```

### ConnectionException

Thrown when the SDK gets no answer from the Malipopay API: DNS failure, network timeout, SSL error, etc. After a timeout the payment may exist, so [check before you send it again](#when-a-payment-call-gets-no-clear-answer).

```php
use Malipopay\Exceptions\ConnectionException;

try {
    $result = $malipopay->payments->collect([
        'amount'   => 8000,
        'phoneNumber' => '255624567890',
        'provider' => 'Halotel',
    ]);
} catch (ConnectionException $e) {
    // No answer. The payment may exist: check before sending again
    error_log("Connection failed: " . $e->getMessage());
}
```

**Common causes:**
- Your server has no internet access or DNS is misconfigured.
- A firewall is blocking outbound HTTPS to `core-prod.malipopay.co.tz`.
- The request timed out (increase the `timeout` option if this happens often).

## Comprehensive Try/Catch Pattern

For production code, handle exceptions from most specific to least specific:

```php
use Malipopay\Malipopay;
use Malipopay\Exceptions\AuthenticationException;
use Malipopay\Exceptions\PermissionException;
use Malipopay\Exceptions\NotFoundException;
use Malipopay\Exceptions\ValidationException;
use Malipopay\Exceptions\RateLimitException;
use Malipopay\Exceptions\ApiException;
use Malipopay\Exceptions\ConnectionException;
use Malipopay\Exceptions\MalipopayException;

$malipopay = new Malipopay('your-api-key');

try {
    $result = $malipopay->payments->collect([
        'amount'   => 30000,
        'phoneNumber' => '255712345678',
        'provider' => 'Vodacom',
    ]);

    echo "Payment initiated: " . $result['reference'] . "\n";

} catch (ValidationException $e) {
    // Fix the request parameters
    echo "Invalid input: " . $e->getMessage() . "\n";
    foreach ($e->getFields() ?? [] as $field => $msg) {
        echo "  - {$field}: {$msg}\n";
    }

} catch (AuthenticationException $e) {
    // API key is wrong -- don't retry, fix the config
    echo "Authentication failed. Check your API key.\n";

} catch (PermissionException $e) {
    // Your account lacks the required permission
    echo "Permission denied: " . $e->getMessage() . "\n";

} catch (NotFoundException $e) {
    // Resource doesn't exist
    echo "Not found: " . $e->getMessage() . "\n";

} catch (RateLimitException $e) {
    // Too many requests -- wait before sending more
    echo "Rate limited. Wait " . $e->getRetryAfter() . "s\n";

} catch (ApiException $e) {
    // Malipopay server error. The payment may exist: check before sending again
    echo "Server error: " . $e->getMessage() . "\n";

} catch (ConnectionException $e) {
    // No answer. The payment may exist: check before sending again
    echo "Network error: " . $e->getMessage() . "\n";

} catch (MalipopayException $e) {
    // Catch-all for any other SDK error
    echo "Unexpected error: " . $e->getMessage() . "\n";
}
```

## When a Payment Call Gets No Clear Answer

A `ConnectionException` (timeout or lost connection) or an `ApiException` (5xx, such as a `504`) means "not known". It does not mean that the payment failed: Malipopay may have created it and sent the prompt. Read the payment by its reference, and never send it again:

```php
use Malipopay\Exceptions\ApiException;
use Malipopay\Exceptions\ConnectionException;

// Your own reference, saved before you call. It is how you find the payment again.
$reference = 'ORDER-5678';

try {
    $malipopay->payments->collect([
        'reference' => $reference,
        'amount'    => 25000,
        'phoneNumber' => '255712345678',
        'provider'  => 'Vodacom',
    ]);
} catch (ConnectionException | ApiException $e) {
    // No clear answer. Look it up.
    $found = $malipopay->payments->search(['customerReference' => $reference]);
    // A payment is there ($found['docs'] is not empty): follow its status. Do not collect again.
    // Nothing is there yet: look again in a few minutes. Do not send it again.
}
```

Two things make this work:

- **Send your own `reference` with every payment**, unique for each order, and save it before the call. Malipopay stores it as `customerReference`. It is a label for finding the payment; it does not stop a second one.
- **Check the status before you act.** A payment that is still pending can be paid at any moment.

If nothing has appeared after 10 minutes, let a person check the payments in your dashboard before anyone starts a new one.

For a payout, look at its status before you approve or send it again.

## What to Do After Each Exception

The SDK repeats reads by itself, up to 2 times. Calls that create, send or change something are always sent once. [`retries`](configuration.md#automatic-retries) changes the number for reads only.

| Exception | Send the payment again? |
|-----------|-------------------------|
| `AuthenticationException` | No. Fix your API key. |
| `PermissionException` | No. Contact Malipopay support to enable the feature. |
| `NotFoundException` | No. The resource doesn't exist. Check the ID or reference. |
| `ValidationException` | After you fix the request parameters. |
| `RateLimitException` | After `getRetryAfter()` seconds (60 if it is empty). The limit refuses a request before any payment is made. On `payments->retry`, it means a prompt is already on its way: wait for its result. |
| `ApiException` | Only after a check by reference shows no payment. |
| `ConnectionException` | Only after a check by reference shows no payment. |

## Common Errors and Solutions

| Error Message | Cause | Solution |
|---------------|-------|----------|
| `Invalid API key` | Wrong or expired key | Regenerate the key in the dashboard |
| `Phone number must start with 255` | Phone not in international format | Use `255712345678`, not `0712345678` |
| `Amount must be at least 1000` | Amount below the minimum | Check the minimum for the provider |
| `Invalid provider` | Typo in the provider name | Use one of: `Vodacom`, `Airtel`, `Tigo`, `Halotel`, `TTCL` |
| `Insufficient balance` | Your Malipopay account balance is too low for a disbursement | Top up your account in the dashboard |
| `Request timeout` | The API didn't respond in time | For a payment, check its status by reference first. Then increase the `timeout` option |
