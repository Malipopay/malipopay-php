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

    /**
     * @dataProvider examples
     */
    public function testTheGuidesExampleRunsOnARealMessage(string $code): void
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
        $framework = str_contains($code, 'namespace App\\');
        file_put_contents($folder . '/index.php', $framework
            ? str_replace("require __DIR__ . '/example.php'", "require {$autoload};\n    require __DIR__ . '/example.php'", (string) file_get_contents(__DIR__ . '/fixtures/framework.php'))
            : "<?php require __DIR__ . '/example.php';");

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
            $send = function (string $body, string $signature) use ($address): array {
                $handle = curl_init("http://{$address}/");
                curl_setopt_array($handle, [
                    CURLOPT_POSTFIELDS => $body,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HTTPHEADER => ['Content-Type: application/json', "X-Malipopay-Signature: {$signature}"],
                ]);
                $said = (string) curl_exec($handle);

                return [curl_getinfo($handle, CURLINFO_HTTP_CODE), $said];
            };

            foreach (self::messages() as $name => [$body]) {
                [$status, $said] = $send($body, WebhookVerifier::sign($body, self::SECRET));
                $this->assertSame(200, $status, $name . ': ' . $said . file_get_contents($folder . '/log'));
                $changed = str_replace('"amount":', '"amount":1', $body);
                [$status, $said] = $send($changed, WebhookVerifier::sign($body, self::SECRET));
                $this->assertSame(401, $status, $name . ': ' . $said);
            }
            $paid = self::messages()['payment.confirmed'][0];
            [, $said] = $send($paid, WebhookVerifier::sign($paid, self::SECRET));
            $log = (string) file_get_contents($folder . '/log');
            $this->assertStringContainsString('ML00001', $said . $log);
            $this->assertStringNotContainsString('Warning', $said . $log);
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
