<?php

declare(strict_types=1);

namespace Malipopay\Tests;

use PHPUnit\Framework\TestCase;

/**
 * The guides show only calls an API key may make, with fields the server reads.
 * The other calls say in their own comment that a key cannot use them.
 */
class GuidesTest extends TestCase
{
    private const ROOT = __DIR__ . '/..';
    private const CLOSED = [
        'payments' => ['disburse', 'approve', 'confirmApproval', 'dashboard', 'report'],
        'customers' => ['create', 'list', 'search'],
        'invoices' => ['update', 'approveDraft', 'nextInvoiceNo', 'dashboard'],
        'products' => ['create', 'update'],
        'transactions' => ['list', 'get', 'search', 'paginate'],
        'account' => ['transactions', 'searchTransactions', 'getTransaction'],
    ];
    private const NOT_READ = '/\b(unitPrice|dueDate|taxRate|invoiceId|customerId|customerName|customer_name|callbackUrl|callback_url|redirectUrl|bankCode|MOBILE_MONEY|expiresIn|paymentUrl)\b/';

    public function testTheGuidesShowOnlyWhatAnApiKeyCanDo(): void
    {
        foreach ([self::ROOT . '/README.md', ...glob(self::ROOT . '/docs/*.md'), ...glob(self::ROOT . '/examples/*.php')] as $file) {
            $blocks = [file_get_contents($file)];
            if (str_ends_with($file, '.md')) {
                preg_match_all('/```\w+\n(.*?)```/s', $blocks[0], $found);
                $blocks = $found[1];
            }
            foreach ($blocks as $block) {
                foreach (self::CLOSED as $resource => $methods) {
                    $this->assertDoesNotMatchRegularExpression("/->{$resource}->(" . implode('|', $methods) . ')\(/', $block, basename($file));
                }
                $this->assertDoesNotMatchRegularExpression(self::NOT_READ, $block, basename($file));
                if (str_contains($block, '->collect(')) {
                    $this->assertDoesNotMatchRegularExpression('/\bprovider\b/', $block, basename($file));
                }
            }
        }
    }

    public function testAClosedCallSaysSoInItsComment(): void
    {
        $silent = [];
        foreach (self::CLOSED as $resource => $methods) {
            foreach ($methods as $method) {
                $comment = (new \ReflectionMethod('Malipopay\\Resources\\' . ucfirst($resource), $method))->getDocComment();
                str_contains((string) $comment, 'not open to API keys yet') || $silent[] = "{$resource}->{$method}";
            }
        }
        $this->assertSame([], $silent);
    }
}
