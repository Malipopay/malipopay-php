<?php

declare(strict_types=1);

namespace Malipopay\Tests;

use Malipopay\Exceptions\ApiException;
use Malipopay\Exceptions\ConnectionException;
use Malipopay\Exceptions\MalipopayException;
use Malipopay\Exceptions\RateLimitException;
use Malipopay\Malipopay;
use PHPUnit\Framework\TestCase;

/**
 * What reaches the server when an answer is an error or never comes. A real
 * local server counts the requests, because that is what a payer feels: each
 * extra request can be another payment prompt.
 */
class RetriesTest extends TestCase
{
    /** @var resource|null */
    private $server = null;
    private string $log = '';
    private string $url = '';

    protected function tearDown(): void
    {
        $this->stop();
    }

    private function stop(): void
    {
        if ($this->server !== null) {
            proc_terminate($this->server);
            proc_close($this->server);
            $this->server = null;
            unlink($this->log);
        }
    }

    private function serve(string $answer): void
    {
        $this->stop();
        $this->log = (string) tempnam(sys_get_temp_dir(), 'malipopay');
        $this->server = proc_open(
            [PHP_BINARY, __DIR__ . '/fixtures/stub-server.php', $answer, $this->log],
            [1 => ['pipe', 'w']],
            $pipes
        ) ?: null;
        $this->url = 'http://' . trim((string) fgets($pipes[1]));
    }

    private function received(): int
    {
        return count(file($this->log) ?: []);
    }

    /**
     * @param array<string, mixed> $options
     */
    private function failure(callable $call, array $options = []): MalipopayException
    {
        $client = new Malipopay('test_key', ['base_url' => $this->url, 'timeout' => 1] + $options);
        try {
            $call($client);
        } catch (MalipopayException $e) {
            return $e;
        }
        $this->fail('the call was expected to fail');
    }

    /**
     * Everything that creates, sends or changes something. Two are not POSTs:
     * createLinkV2 is a PUT that makes a payment, and retry is a GET that sends
     * the payer a new prompt.
     *
     * @return array<string, callable>
     */
    private static function sendsOnce(): array
    {
        return [
            'payments.initiate' => fn (Malipopay $c) => $c->payments->initiate(['amount' => 1]),
            'payments.collect' => fn (Malipopay $c) => $c->payments->collect(['amount' => 1]),
            'payments.disburse' => fn (Malipopay $c) => $c->payments->disburse(['amount' => 1]),
            'payments.payNow' => fn (Malipopay $c) => $c->payments->payNow(['amount' => 1]),
            'payments.approve' => fn (Malipopay $c) => $c->payments->approve(['reference' => 'X']),
            'payments.confirmApproval' => fn (Malipopay $c) => $c->payments->confirmApproval(['reference' => 'X']),
            'payments.createLink' => fn (Malipopay $c) => $c->payments->createLink(['amount' => 1]),
            'payments.createLinkV2' => fn (Malipopay $c) => $c->payments->createLinkV2(['amount' => 1]),
            'payments.retry' => fn (Malipopay $c) => $c->payments->retry('X'),
            'invoices.recordPayment' => fn (Malipopay $c) => $c->invoices->recordPayment(['amount' => 1]),
            'sms.send' => fn (Malipopay $c) => $c->sms->send(['message' => 'x']),
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function answers(): array
    {
        return ['502' => ['502'], '429' => ['429'], 'never' => ['never'], 'hang-up' => ['hang-up']];
    }

    /**
     * @dataProvider answers
     */
    public function testEverythingThatIsNotAReadIsSentOnce(string $answer): void
    {
        $this->assertSentOnce($answer, []);
    }

    /**
     * Our own guides once advised 2 and 3 for payments.
     *
     * @dataProvider answers
     */
    public function testTheRetriesSettingDoesNotChangeThat(string $answer): void
    {
        $this->assertSentOnce($answer, ['retries' => 3]);
    }

    /**
     * @param array<string, mixed> $options
     */
    private function assertSentOnce(string $answer, array $options): void
    {
        $counts = [];
        foreach (self::sendsOnce() as $name => $call) {
            $this->serve($answer);
            $this->failure($call, $options);
            $counts[$name] = $this->received();
        }
        $this->assertSame(array_fill_keys(array_keys($counts), 1), $counts);
    }

    /**
     * @dataProvider answers
     */
    public function testReadsAreStillRepeatedTwice(string $answer): void
    {
        $this->serve($answer);
        $this->failure(fn (Malipopay $c) => $c->payments->list());
        $this->assertSame(3, $this->received());
    }

    public function testTheRetriesSettingAppliesToReads(): void
    {
        foreach ([0, 1] as $retries) {
            $this->serve('502');
            $this->failure(fn (Malipopay $c) => $c->payments->list(), ['retries' => $retries]);
            $this->assertSame(1 + $retries, $this->received());
        }
    }

    public function testAnUnansweredPaymentSaysItMayExist(): void
    {
        foreach (['never', 'hang-up'] as $answer) {
            $this->serve($answer);
            $error = $this->failure(fn (Malipopay $c) => $c->payments->collect(['amount' => 1]));
            $this->assertInstanceOf(ConnectionException::class, $error);
            $this->assertStringContainsString('The payment may exist', $error->getMessage());
            $this->assertStringContainsString(
                'check its status by reference before trying again',
                $error->getMessage()
            );
        }
    }

    public function testAnUnansweredSmsDoesNotSpeakOfAPayment(): void
    {
        $this->serve('never');
        $error = $this->failure(fn (Malipopay $c) => $c->sms->send(['message' => 'x']));
        $this->assertStringContainsString('may have been carried out', $error->getMessage());
        $this->assertStringNotContainsStringIgnoringCase('payment', $error->getMessage());
    }

    public function testAnUnansweredReadGetsNoWarning(): void
    {
        $this->serve('never');
        $error = $this->failure(fn (Malipopay $c) => $c->payments->list(), ['retries' => 0]);
        $this->assertStringNotContainsString(' may ', $error->getMessage());
    }

    public function testAnswersThatArriveKeepTheirExceptionTypes(): void
    {
        $collect = fn (Malipopay $c) => $c->payments->collect(['amount' => 1]);
        $this->serve('502');
        $this->assertInstanceOf(ApiException::class, $this->failure($collect));
        $this->serve('429');
        $this->assertInstanceOf(RateLimitException::class, $this->failure($collect));
    }
}
