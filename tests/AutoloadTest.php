<?php

declare(strict_types=1);

namespace Malipopay\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Composer finds a class by its exact file name. On Linux the letter case
 * counts, on macOS and Windows it does not, so this compares names as text.
 * 1.1.0 kept Malipopay in MaliPoPay.php and could not be loaded on Linux.
 */
class AutoloadTest extends TestCase
{
    public function testEveryFileIsNamedAfterItsClass(): void
    {
        $src = dirname(__DIR__) . '/src';
        $wrong = [];
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($files as $file) {
            preg_match('/^(?:abstract |final )?(?:class|interface|trait) (\w+)/m', (string) file_get_contents((string) $file), $class);
            if (($class[1] ?? '') . '.php' !== $file->getFilename()) {
                $wrong[] = $file->getFilename();
            }
        }
        $this->assertSame([], $wrong);
    }
}
