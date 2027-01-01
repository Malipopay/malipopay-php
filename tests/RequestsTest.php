<?php

declare(strict_types=1);

namespace Malipopay {
    /**
     * Stands in for PHP's own function inside the SDK, to see how long a call
     * waits without waiting that long.
     *
     * @param array<int, mixed> $options
     */
    function curl_setopt_array(\CurlHandle $handle, array $options): bool
    {
        \Malipopay\Tests\RequestsTest::$waits[] = $options[CURLOPT_TIMEOUT];

        return \curl_setopt_array($handle, $options);
    }
}

namespace Malipopay\Tests {

    use Malipopay\Malipopay;
    use PHPUnit\Framework\TestCase;

    /**
     * Where a call goes, which filters it sends, and how long it waits.
     */
    class RequestsTest extends TestCase
    {
        /**
         * What the server answers on: /api/v<number>/<one of these>. Anything else
         * is a 404. Taken from its own list on 1 January 2027, less what no SDK calls.
         */
        private const MOUNTED = '#^/api/v\d+/(payment|customer|invoice|product|transactions|account|standard|sms)(/|$)#';

        /** @var list<int> */
        public static array $waits = [];

        /** @var resource */
        private static $server;
        private static string $log;
        private static string $url;

        public static function setUpBeforeClass(): void
        {
            self::$log = (string) tempnam(sys_get_temp_dir(), 'malipopay');
            self::$server = proc_open(
                [PHP_BINARY, __DIR__ . '/fixtures/stub-server.php', '200', self::$log],
                [1 => ['pipe', 'w']],
                $pipes
            );
            self::$url = 'http://' . trim((string) fgets($pipes[1]));
        }

        public static function tearDownAfterClass(): void
        {
            proc_terminate(self::$server);
            proc_close(self::$server);
            unlink(self::$log);
        }

        protected function setUp(): void
        {
            self::$waits = [];
        }

        /**
         * @param array<string, mixed> $options
         * @return array{string, array<string, string>} "GET /path" and its filters
         */
        private function sent(callable $call, array $options = []): array
        {
            $call(new Malipopay('test_key', ['base_url' => self::$url] + $options));
            $lines = file(self::$log) ?: [];
            [$method, $target] = explode(' ', (string) end($lines));
            parse_str((string) parse_url($target, PHP_URL_QUERY), $filters);

            return [$method . ' ' . parse_url($target, PHP_URL_PATH), $filters];
        }

        /**
         * @return array<string, array{string}>
         */
        public static function paths(): array
        {
            $paths = [];
            foreach (glob(__DIR__ . '/../src/Resources/*.php') ?: [] as $file) {
                preg_match_all("#'(/[^']*)'#", (string) file_get_contents($file), $found);
                foreach ($found[1] as $path) {
                    $paths[basename($file) . ' ' . $path] = [$path];
                }
            }

            return $paths;
        }

        /**
         * @dataProvider paths
         */
        public function testTheServerAnswersOnEveryPath(string $path): void
        {
            $this->assertMatchesRegularExpression(self::MOUNTED, $path);
        }

        public function testThePathsWereFound(): void
        {
            $this->assertGreaterThan(40, count(self::paths()));
        }

        /**
         * @return array<string, array{callable}>
         */
        public static function dated(): array
        {
            return [
                'payments.list' => [fn (Malipopay $c, array $p) => $c->payments->list($p)],
                'payments.search' => [fn (Malipopay $c, array $p) => $c->payments->search($p)],
                'customers.list' => [fn (Malipopay $c, array $p) => $c->customers->list($p)],
                'customers.search' => [fn (Malipopay $c, array $p) => $c->customers->search($p)],
                'transactions.paginate' => [fn (Malipopay $c, array $p) => $c->transactions->paginate($p)],
            ];
        }

        /**
         * @dataProvider dated
         */
        public function testTheDatesGoOutInTheNamesTheServerReads(callable $call): void
        {
            $wanted = ['dateFrom' => '2027-01-01', 'dateTo' => '2027-01-31', 'status' => 'PAID'];
            foreach ([['dateFrom', 'dateTo'], ['from', 'to'], ['startDate', 'endDate']] as [$from, $to]) {
                $mine = [$from => '2027-01-01', $to => '2027-01-31', 'status' => 'PAID'];
                $this->assertEquals($wanted, $this->sent(fn (Malipopay $c) => $call($c, $mine))[1], $from);
            }
            $both = ['from' => '2026-01-01', 'dateFrom' => '2027-01-01'];
            $this->assertSame(
                ['dateFrom' => '2027-01-01'],
                $this->sent(fn (Malipopay $c) => $call($c, $both))[1],
                'the new name wins'
            );
        }

        /**
         * @return array<string, array{callable}>
         */
        public static function paged(): array
        {
            return array_diff_key(self::dated(), ['transactions.paginate' => 1]) + [
                'invoices.list' => [fn (Malipopay $c, array $p) => $c->invoices->list($p)],
                'products.list' => [fn (Malipopay $c, array $p) => $c->products->list($p)],
                'transactions.search' => [fn (Malipopay $c, array $p) => $c->transactions->search($p)],
                'sms.list' => [fn (Malipopay $c, array $p) => $c->sms->list($p)],
                'sms.search' => [fn (Malipopay $c, array $p) => $c->sms->search($p)],
            ];
        }

        /**
         * @dataProvider paged
         */
        public function testPage2IsPage2(callable $call): void
        {
            $skip = fn (array $mine) => $this->sent(fn (Malipopay $c) => $call($c, $mine))[1]['skip'] ?? null;
            $this->assertSame('50', $skip(['page' => 3, 'limit' => 25]));
            $this->assertSame('10', $skip(['page' => 2]));
            $this->assertNull($skip(['page' => 1, 'limit' => 25]));
            $this->assertSame('7', $skip(['page' => 3, 'skip' => 7]), 'your own skip is left alone');
        }

        public function testTransactionsPaginateReadsThePageItself(): void
        {
            [, $filters] = $this->sent(fn (Malipopay $c) => $c->transactions->paginate(['page' => 3, 'limit' => 25]));
            $this->assertSame(['page' => '3', 'limit' => '25'], $filters);
        }

        public function testSmsKeepsFromAndToBecauseTheyArePeopleThere(): void
        {
            $mine = ['from' => 'MYSHOP', 'to' => '255700000000'];
            $this->assertSame($mine, $this->sent(fn (Malipopay $c) => $c->sms->list($mine))[1]);
        }

        public function testTariffsSendsWhatTheServerAsksFor(): void
        {
            $mine = ['amount' => '1000', 'provider' => 'Vodacom', 'category' => 'C2B', 'network' => 'on'];
            [$path, $filters] = $this->sent(fn (Malipopay $c) => $c->transactions->tariffs($mine));
            $this->assertSame('GET /api/v1/transactions/tariffs', $path);
            $this->assertSame($mine, $filters);
        }

        public function testAReadWaits30Seconds(): void
        {
            $this->sent(fn (Malipopay $c) => $c->payments->verify('ML00001'));
            $this->assertSame([30], self::$waits);
        }

        /**
         * @return array<string, array{callable}>
         */
        public static function sentOnce(): array
        {
            return [
                'payments.collect' => [fn (Malipopay $c) => $c->payments->collect(['amount' => 1000])],
                'payments.retry' => [fn (Malipopay $c) => $c->payments->retry('ML00001')],
                'invoices.update' => [fn (Malipopay $c) => $c->invoices->update('1', ['amount' => 1000])],
                'sms.send' => [fn (Malipopay $c) => $c->sms->send(['message' => 'Hello'])],
            ];
        }

        /**
         * @dataProvider sentOnce
         */
        public function testTheRestWaits65SecondsPastTheServersOwn60(callable $call): void
        {
            $this->sent($call);
            $this->assertSame([65], self::$waits);
        }

        public function testYourOwnTimeoutAppliesToBoth(): void
        {
            $this->sent(fn (Malipopay $c) => $c->payments->verify('ML00001'), ['timeout' => 9]);
            $this->sent(fn (Malipopay $c) => $c->payments->collect(['amount' => 1000]), ['timeout' => 9]);
            $this->assertSame([9, 9], self::$waits);
        }
    }
}
