# Error Handling

The MaliPoPay PHP SDK uses exceptions to signal errors. Every exception extends the base `MaliPoPayException` class, so you can catch all SDK errors in one place or handle specific error types individually.

## Exception Hierarchy

```
MaliPoPayException
  |-- AuthenticationException    (HTTP 401)
  |-- PermissionException        (HTTP 403)
  |-- NotFoundException          (HTTP 404)
  |-- ValidationException        (HTTP 422)
  |-- RateLimitException         (HTTP 429)
  |-- ApiException               (HTTP 5xx)
  |-- ConnectionException        (network/timeout)
```

All exception classes live under the `MaliPoPay\Exceptions` namespace.

## Catching All Errors

The simplest approach -- catch `MaliPoPayException` to handle any SDK error:

```php
use MaliPoPay\MaliPoPay;
use MaliPoPay\Exceptions\MaliPoPayException;

$malipopay = new MaliPoPay('your-api-key');

try {
    $result = $malipopay->payments->collect([
        'amount'   => 15000,
        'phone'    => '255712345678',
        'provider' => 'Vodacom',
    ]);
} catch (MaliPoPayException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Code: " . $e->getCode() . "\n";
}
```

## Handling Specific Exceptions

For production applications, catch specific exception types so you can respond appropriately:

### AuthenticationException (401)

Thrown when your API key is invalid, expired, or missing.

```php
use MaliPoPay\Exceptions\AuthenticationException;

try {
    $result = $malipopay->payments->collect([
        'amount'   => 10000,
        'phone'    => '255754123456',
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
use MaliPoPay\Exceptions\PermissionException;

try {
    $result = $malipopay->payments->disburse([
        'amount'   => 500000,
        'phone'    => '255712345678',
        'provider' => 'Vodacom',
    ]);
} catch (PermissionException $e) {
    // Your account doesn't have disbursement enabled
    error_log("Permission denied: " . $e->getMessage());
}
```

**Common causes:**
- Disbursement is not enabled for your account (contact MaliPoPay support).
- Your account is on a plan that doesn't include the requested feature.

### NotFoundException (404)

Thrown when the resource you're trying to access doesn't exist.

```php
use MaliPoPay\Exceptions\NotFoundException;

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
use MaliPoPay\Exceptions\ValidationException;

try {
    $result = $malipopay->payments->collect([
        'amount'   => -500,              // Negative amount
        'phone'    => '07123',           // Too short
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
use MaliPoPay\Exceptions\RateLimitException;

try {
    $result = $malipopay->payments->collect([
        'amount'   => 5000,
        'phone'    => '255712345678',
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

Thrown when the MaliPoPay server encounters an internal error. These are transient -- retrying usually works.

```php
use MaliPoPay\Exceptions\ApiException;

try {
    $result = $malipopay->payments->collect([
        'amount'   => 20000,
        'phone'    => '255678901234',
        'provider' => 'Tigo',
    ]);
} catch (ApiException $e) {
    // Server-side error -- safe to retry
    error_log("MaliPoPay server error: " . $e->getMessage());
}
```

### ConnectionException

Thrown when the SDK can't connect to the MaliPoPay API at all -- DNS failure, network timeout, SSL error, etc.

```php
use MaliPoPay\Exceptions\ConnectionException;

try {
    $result = $malipopay->payments->collect([
        'amount'   => 8000,
        'phone'    => '255624567890',
        'provider' => 'Halotel',
    ]);
} catch (ConnectionException $e) {
    // Network issue -- check your server's internet connection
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
use MaliPoPay\MaliPoPay;
use MaliPoPay\Exceptions\AuthenticationException;
use MaliPoPay\Exceptions\PermissionException;
use MaliPoPay\Exceptions\NotFoundException;
use MaliPoPay\Exceptions\ValidationException;
use MaliPoPay\Exceptions\RateLimitException;
use MaliPoPay\Exceptions\ApiException;
use MaliPoPay\Exceptions\ConnectionException;
use MaliPoPay\Exceptions\MaliPoPayException;

$malipopay = new MaliPoPay('your-api-key');

try {
    $result = $malipopay->payments->collect([
        'amount'   => 30000,
        'phone'    => '255712345678',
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
    // Too many requests -- wait and retry
    echo "Rate limited. Retry in " . $e->getRetryAfter() . "s\n";

} catch (ApiException $e) {
    // MaliPoPay server error -- safe to retry with backoff
    echo "Server error: " . $e->getMessage() . "\n";

} catch (ConnectionException $e) {
    // Network issue -- check connectivity
    echo "Network error: " . $e->getMessage() . "\n";

} catch (MaliPoPayException $e) {
    // Catch-all for any other SDK error
    echo "Unexpected error: " . $e->getMessage() . "\n";
}
```

## Retry Strategies

Not every error should be retried. Here's a guide:

| Exception | Retry? | Strategy |
|-----------|--------|----------|
| `AuthenticationException` | No | Fix your API key. |
| `PermissionException` | No | Contact MaliPoPay support to enable the feature. |
| `NotFoundException` | No | The resource doesn't exist. Check the ID/reference. |
| `ValidationException` | No | Fix the request parameters. |
| `RateLimitException` | Yes | Wait for `getRetryAfter()` seconds, then retry. |
| `ApiException` | Yes | Retry with exponential backoff (1s, 2s, 4s, 8s). |
| `ConnectionException` | Yes | Retry with backoff. Check network if it persists. |

### Exponential Backoff Example

```php
use MaliPoPay\Exceptions\ApiException;
use MaliPoPay\Exceptions\ConnectionException;
use MaliPoPay\Exceptions\RateLimitException;

function collectWithRetry(MaliPoPay $malipopay, array $params, int $maxRetries = 3): array
{
    $attempt = 0;

    while (true) {
        try {
            return $malipopay->payments->collect($params);

        } catch (RateLimitException $e) {
            $attempt++;
            if ($attempt > $maxRetries) {
                throw $e;
            }
            sleep($e->getRetryAfter());

        } catch (ApiException | ConnectionException $e) {
            $attempt++;
            if ($attempt > $maxRetries) {
                throw $e;
            }
            $delay = min(pow(2, $attempt), 30); // 2s, 4s, 8s... max 30s
            sleep($delay);
        }
        // All other exceptions propagate immediately -- they won't succeed on retry
    }
}

// Usage
$result = collectWithRetry($malipopay, [
    'amount'   => 25000,
    'phone'    => '255712345678',
    'provider' => 'Vodacom',
]);
```

## Common Errors and Solutions

| Error Message | Cause | Solution |
|---------------|-------|----------|
| `Invalid API key` | Wrong or expired key | Regenerate the key in the dashboard |
| `Phone number must start with 255` | Phone not in international format | Use `255712345678`, not `0712345678` |
| `Amount must be at least 1000` | Amount below the minimum | Check the minimum for the provider |
| `Invalid provider` | Typo in the provider name | Use one of: `Vodacom`, `Airtel`, `Tigo`, `Halotel`, `TTCL` |
| `Insufficient balance` | Your MaliPoPay account balance is too low for a disbursement | Top up your account in the dashboard |
| `Duplicate reference` | You sent the same reference twice | Use a unique reference for each payment |
| `Request timeout` | The API didn't respond in time | Increase the `timeout` option or retry |
