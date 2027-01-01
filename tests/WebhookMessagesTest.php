<?php

declare(strict_types=1);

namespace Malipopay\Tests;

use Malipopay\Exceptions\MalipopayException;
use Malipopay\Webhooks\WebhookVerifier;
use PHPUnit\Framework\TestCase;

/**
 * The messages Malipopay really sends, and the guides' own code run on them.
 */
class WebhookMessagesTest extends TestCase
{
    private const ROOT = __DIR__ . '/..';
    private const SECRET = 'whsec_your_webhook_secret'; // the made-up one in the guides

    /**
     * One body per line, exactly as the server builds it, with made-up values.
     *
     * @return array<string, array{string}>
     */
    public static function messages(): array
    {
        $messages = [];
        foreach (file(__DIR__ . '/fixtures/webhooks.jsonl', FILE_IGNORE_NEW_LINES) ?: [] as $body) {
            $messages[json_decode($body, true)['event']] = [$body];
        }

        return $messages;
    }

    public function testTheSixPaymentAndPayoutEventsAreCovered(): void
    {
        $this->assertSame(
            ['payment.confirmed', 'payment.failed', 'payment.refunded', 'payout.approved', 'payout.confirmed', 'payout.failed'],
            array_keys(self::messages())
        );
    }

    /**
     * @dataProvider messages
     */
    public function testItArrivesWholeWithNoDataField(string $body): void
    {
        $event = (new WebhookVerifier(self::SECRET))->constructEvent($body, WebhookVerifier::sign($body, self::SECRET));
        $this->assertSame(json_decode($body, true), $event);
        $this->assertArrayNotHasKey('data', $event);
    }

    /**
     * @dataProvider messages
     */
    public function testAChangedBodyIsRefused(string $body): void
    {
        $changed = preg_replace('/"amount":\d+/', '"amount":9999999', $body);
        $this->assertNotSame($body, $changed);
        $this->expectException(MalipopayException::class);
        (new WebhookVerifier(self::SECRET))->constructEvent($changed, WebhookVerifier::sign($body, self::SECRET));
    }

    /**
     * @dataProvider messages
     */
    public function testAWrongSecretIsRefused(string $body): void
    {
        $this->expectException(MalipopayException::class);
        (new WebhookVerifier(self::SECRET))->constructEvent($body, WebhookVerifier::sign($body, 'whsec_other'));
    }

    public function testAnEventThisVersionDoesNotKnowIsHandedOver(): void
    {
        $body = str_replace('payment.confirmed', 'payment.invented_later', self::messages()['payment.confirmed'][0]);
        $event = (new WebhookVerifier(self::SECRET))->constructEvent($body, WebhookVerifier::sign($body, self::SECRET));
        $this->assertSame('payment.invented_later', $event['event']);
    }

    /**
     * @return list<string>
     */
    private static function blocks(string $file): array
    {
        preg_match_all('/```php\n(.*?)```/s', (string) file_get_contents(self::ROOT . '/' . $file), $found);

        return $found[1];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function examples(): array
    {
        $examples = ['examples/webhook-handler.php' => [(string) file_get_contents(self::ROOT . '/examples/webhook-handler.php')]];
        foreach (['README.md', 'docs/webhooks.md'] as $file) {
            foreach (self::blocks($file) as $number => $code) {
                if (str_contains($code, 'HTTP_X_MALIPOPAY_SIGNATURE') || str_contains($code, 'X-Malipopay-Signature')) {
                    $examples["{$file} {$number}"] = [$code];
                }
            }
        }

        return $examples;
    }

    public function testTheExamplesWereFound(): void
    {
        $this->assertCount(6, self::examples());
    }

    /** The check the guide prints once and its examples use. */
    private static function check(): string
    {
        foreach (self::blocks('docs/webhooks.md') as $code) {
            if (str_contains($code, "\nfunction paidInFull(")) {
                return $code;
            }
        }

        return '';
    }

    /**
     * @return array<string, array{string}>
     */
    public static function acting(): array
    {
        return array_filter(self::examples(), fn (array $example) => str_contains($example[0], "case 'payment.confirmed'"));
    }

    /**
     * A payment of the order of 45,000, and whether it pays the whole order.
     *
     * @return array<string, array{array<string, mixed>, bool}>
     */
    public static function payments(): array
    {
        return [
            'the whole amount' => [[], true],
            'the whole amount, PAID' => [['status' => 'PAID'], true],
            'more than the order costs' => [['amount' => 50000], true],
            'a part' => [['status' => 'PARTIAL', 'amount' => 20000], false],
            'PARTIAL with the whole amount' => [['status' => 'PARTIAL'], false],
            'one shilling short' => [['amount' => 44999], false],
            'no order' => [['customerReference' => null], false],
            'an unknown order' => [['customerReference' => 'ORDER-9999'], false],
        ];
    }

    /**
     * @param array<string, mixed> $fields
     */
    private static function payment(array $fields): string
    {
        return (string) json_encode($fields + json_decode(self::messages()['payment.confirmed'][0], true));
    }

    public function testTheExamplesThatActOnAPaymentWereFound(): void
    {
        $this->assertCount(3, self::acting());
        $this->assertNotSame('', self::check());
    }

    /**
     * @dataProvider acting
     */
    public function testOnlyAWholePaymentCountsAsPaid(string $code): void
    {
        $this->serve($code, function (callable $send): void {
            foreach (self::payments() as $name => [$fields, $whole]) {
                $body = self::payment($fields);
                [$status, $said] = $send($body, WebhookVerifier::sign($body, self::SECRET));
                $this->assertSame(200, $status, $name);
                $this->assertStringContainsString(($whole ? 'Paid in full' : 'Not paid in full') . ': ML00001', $said, $name);
                $this->assertStringNotContainsString($whole ? 'Not paid in full' : 'Paid in full', $said, $name);
            }
        });
    }

    /**
     * @dataProvider payments
     *
     * @param array<string, mixed> $fields
     */
    public function testTheJobInTheGuideMarksOnlyAWholePayment(array $fields, bool $whole): void
    {
        require_once __DIR__ . '/fixtures/job.php';
        if (!class_exists('App\Jobs\HandlePaymentConfirmed', false)) {
            foreach (self::blocks('docs/webhooks.md') as $code) {
                str_contains($code, 'class HandlePaymentConfirmed') && eval(substr($code, strlen('<?php')));
            }
        }
        $job = 'App\Jobs\HandlePaymentConfirmed';
        \App\Models\Order::$updates = [];
        (new $job(json_decode(self::payment($fields), true)))->handle();
        $this->assertSame($whole ? ['paid'] : [], array_column(\App\Models\Order::$updates, 'status'));
    }

    /**
     * @dataProvider examples
     */
    public function testTheGuidesExampleRunsOnARealMessage(string $code): void
    {
        $this->serve($code, function (callable $send): void {
            foreach (self::messages() as $name => [$body]) {
                [$status, $said] = $send($body, WebhookVerifier::sign($body, self::SECRET));
                $this->assertSame(200, $status, $name . ': ' . $said);
                $changed = str_replace('"amount":', '"amount":1', $body);
                [$status, $said] = $send($changed, WebhookVerifier::sign($body, self::SECRET));
                $this->assertSame(401, $status, $name . ': ' . $said);
            }
            $paid = self::messages()['payment.confirmed'][0];
            [, $said] = $send($paid, WebhookVerifier::sign($paid, self::SECRET));
            $this->assertStringContainsString('ML00001', $said);
            $this->assertStringNotContainsString('Warning', $said);
        });
    }

    /**
     * Runs an example in a web server. $test gets a function that sends it one
     * message and gives back the status, and what the example answered and logged.
     */
    private function serve(string $code, callable $test): void
    {
        $folder = sys_get_temp_dir() . '/malipopay-' . bin2hex(random_bytes(4));
        mkdir($folder);
        $autoload = var_export((string) realpath(self::ROOT . '/vendor/autoload.php'), true);
        $code = (string) preg_replace("#__DIR__ \. '[./]*/vendor/autoload\.php'#", $autoload, $code);
        if (!str_starts_with($code, '<?php')) {
            $code = "<?php\nrequire {$autoload};\n\$client = new \\Malipopay\\Malipopay('k', ['webhook_secret' => '"
                . self::SECRET . "']);\n" . $code;
        }
        file_put_contents($folder . '/example.php', $code);
        // The merchant's own records, and the guide's check where the example uses it.
        file_put_contents($folder . '/shop.php', "<?php\nfunction orderTotal(?string \$reference): ?int\n{\n"
            . "    return ['ORDER-1001' => 45000][\$reference ?? ''] ?? null;\n}\n"
            . (str_contains($code, 'function paidInFull(') ? '' : self::check()));
        $framework = str_contains($code, 'namespace App\\');
        file_put_contents($folder . '/index.php', $framework
            ? str_replace("require __DIR__ . '/example.php'", "require {$autoload};\n    require __DIR__ . '/example.php'", (string) file_get_contents(__DIR__ . '/fixtures/framework.php'))
            : "<?php require __DIR__ . '/shop.php'; require __DIR__ . '/example.php';");

        $free = stream_socket_server('tcp://127.0.0.1:0');
        $address = (string) stream_socket_get_name($free, false);
        fclose($free);
        $server = proc_open(
            [PHP_BINARY, '-d', 'log_errors=1', '-d', 'error_log=', '-S', $address, $folder . '/index.php'],
            [1 => ['file', $folder . '/log', 'a'], 2 => ['file', $folder . '/log', 'a']],
            $pipes
        );

        try {
            for ($i = 0; $i < 100 && !@stream_socket_client('tcp://' . $address); $i++) {
                usleep(50_000);
            }
            $send = function (string $body, string $signature) use ($address, $folder): array {
                $before = (int) filesize($folder . '/log');
                $handle = curl_init("http://{$address}/");
                curl_setopt_array($handle, [
                    CURLOPT_POSTFIELDS => $body,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HTTPHEADER => ['Content-Type: application/json', "X-Malipopay-Signature: {$signature}"],
                ]);
                $said = (string) curl_exec($handle);
                clearstatcache();
                $log = (string) file_get_contents($folder . '/log', false, null, $before);

                return [curl_getinfo($handle, CURLINFO_HTTP_CODE), $said . $log];
            };
            $test($send);
        } finally {
            proc_terminate($server);
            proc_close($server);
            array_map('unlink', glob($folder . '/*') ?: []);
            rmdir($folder);
        }
    }

    /**
     * The guides only name classes and calls that exist.
     */
    public function testTheGuidesNameOnlyWhatExists(): void
    {
        $missing = [];
        foreach (['README.md', ...array_map(fn ($f) => 'docs/' . basename($f), glob(self::ROOT . '/docs/*.md') ?: [])] as $file) {
            $code = implode("\n", self::blocks($file));
            preg_match_all('/^use (Malipopay\\\\[\w\\\\]+);/m', $code, $classes);
            foreach ($classes[1] as $class) {
                class_exists($class) || $missing[] = "{$file}: {$class}";
            }
            preg_match_all('/->(payments|customers|invoices|products|transactions|account|sms|references|webhooks)->(\w+)\(/', $code, $calls, PREG_SET_ORDER);
            foreach ($calls as [, $resource, $method]) {
                $class = $resource === 'webhooks' ? WebhookVerifier::class : 'Malipopay\\Resources\\' . ucfirst($resource);
                method_exists($class, $method) || $missing[] = "{$file}: {$resource}->{$method}";
            }
        }
        $this->assertSame([], array_values(array_unique($missing)));
    }
}
