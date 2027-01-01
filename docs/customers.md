# Customers

The Customers resource lets you create, retrieve, search, and verify customer records in Malipopay. Storing customers centrally means you can associate payments and invoices with known identities, avoid asking for phone numbers repeatedly, and build a clearer picture of your transaction history.

All customer methods are accessed via `$malipopay->customers`.

## Creating a Customer

```php
use Malipopay\Malipopay;
use Malipopay\Exceptions\ValidationException;
use Malipopay\Exceptions\MalipopayException;

$malipopay = new Malipopay('your-api-key');

try {
    $customer = $malipopay->customers->create([
        'firstname'        => 'Juma',
        'lastname'        => 'Hamisi',
        'phoneNumber' => '255712345678',
        'email'       => 'juma.hamisi@example.com',
        'address'     => 'Mikocheni, Dar es Salaam',
    ]);

    echo "Customer created: " . $customer['customerNo'] . "\n";
} catch (ValidationException $e) {
    // Missing or invalid fields
    echo "Validation error: " . $e->getMessage() . "\n";
    if ($e->getFields()) {
        print_r($e->getFields());
    }
} catch (MalipopayException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
```

### Why Create Customers?

You can collect payments without creating a customer record first -- just pass the phone number directly to `payments->collect()`. However, creating customers is useful when:

- You need to track payment history per person.
- You send recurring invoices and want to pre-fill recipient details.
- You want to verify a customer's mobile money identity before charging them.
- Your business has a CRM and you want a single customer ID that ties your system to Malipopay.

## Retrieving a Customer

### By ID

Every customer gets a unique Malipopay ID when created:

```php
$customer = $malipopay->customers->get('64a1b2c3d4e5f6a7b8c9d0e1');
echo $customer['firstname'] . " - " . $customer['phoneNumber'] . "\n";
```

### By Customer Number

Malipopay assigns a human-readable customer number (e.g., `CUST-0001`):

```php
$customer = $malipopay->customers->getByNumber('CUST-0001');
```

### By Phone Number

Look up a customer using their Tanzanian phone number:

```php
$customer = $malipopay->customers->getByPhone('255712345678');
```

This is particularly handy when a customer calls in and you need to pull up their record quickly.

## Listing Customers

```php
// List all customers (paginated)
$customers = $malipopay->customers->list();

foreach ($customers['docs'] as $customer) {
    echo $customer['customerNo'] . " - " . $customer['firstname'] . "\n";
}

// With pagination
$customers = $malipopay->customers->list([
    'page'  => 2,
    'limit' => 50,
]);
```

## Searching Customers

Search across customer name, phone number, email, or customer number:

```php
$results = $malipopay->customers->search([
    'query' => 'Juma',
]);

foreach ($results['docs'] as $customer) {
    echo $customer['firstname'] . " (" . $customer['phoneNumber'] . ")\n";
}
```

Search is useful for building auto-complete features in your UI or for support agents looking up customers.

## Verifying a Customer

Verification checks whether a phone number is registered on a mobile money network and returns the registered name. This helps you confirm that the phone number your customer provided is legitimate before charging them.

```php
try {
    $verification = $malipopay->customers->verify('255712345678');

    echo "Registered name: " . $verification['name'] . "\n";
    echo "Network: " . $verification['provider'] . "\n";
} catch (MalipopayException $e) {
    echo "Verification failed: " . $e->getMessage() . "\n";
}
```

### When to Verify

- **Before first payment:** Verify the number to make sure the customer is reachable on mobile money.
- **During onboarding:** Show the customer their registered name and ask them to confirm -- this builds trust and reduces disputes.
- **Fraud prevention:** If the registered name doesn't match what the customer told you, investigate before processing the transaction.

## Complete Example: Onboarding Flow

```php
use Malipopay\Malipopay;
use Malipopay\Exceptions\MalipopayException;
use Malipopay\Exceptions\NotFoundException;

$malipopay = new Malipopay('your-api-key');
$phone = '255712345678';

// 1. Check if the customer already exists
try {
    $existing = $malipopay->customers->getByPhone($phone);
    echo "Welcome back, " . $existing['firstname'] . "!\n";
    $customerId = $existing['_id'];
} catch (NotFoundException $e) {
    // 2. New customer -- verify their phone first
    try {
        $verification = $malipopay->customers->verify($phone);
        echo "We found you as: " . $verification['name'] . "\n";
    } catch (MalipopayException $e) {
        echo "Could not verify phone number.\n";
    }

    // 3. Create the customer record
    $customer = $malipopay->customers->create([
        'firstname'        => 'Juma',
        'lastname'        => 'Hamisi',
        'phoneNumber' => $phone,
        'email'       => 'juma@example.com',
    ]);

    $customerId = $customer['_id'];
    echo "Customer created: " . $customer['customerNo'] . "\n";
}

// 4. Now collect a payment from this customer
$payment = $malipopay->payments->collect([
    'amount'   => 10000,
    'phoneNumber' => $phone,
    'provider' => 'Vodacom',
]);
```
