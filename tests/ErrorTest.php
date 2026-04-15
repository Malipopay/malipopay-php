<?php

declare(strict_types=1);

namespace Malipopay\Tests;

use Malipopay\Exceptions\ApiException;
use Malipopay\Exceptions\AuthenticationException;
use Malipopay\Exceptions\ConnectionException;
use Malipopay\Exceptions\MalipopayException;
use Malipopay\Exceptions\NotFoundException;
use Malipopay\Exceptions\PermissionException;
use Malipopay\Exceptions\RateLimitException;
use Malipopay\Exceptions\ValidationException;
use PHPUnit\Framework\TestCase;

class ErrorTest extends TestCase
{
    public function testMalipopayExceptionProperties(): void
    {
        $e = new MalipopayException('test error', 500, 1001, 'some details');

        $this->assertSame('test error', $e->getMessage());
        $this->assertSame(500, $e->getStatusCode());
        $this->assertSame(1001, $e->getErrorCode());
        $this->assertSame('some details', $e->getDetails());
    }

    public function testAuthenticationException(): void
    {
        $e = new AuthenticationException();

        $this->assertSame('Invalid API key', $e->getMessage());
        $this->assertSame(401, $e->getStatusCode());
        $this->assertInstanceOf(MalipopayException::class, $e);
    }

    public function testAuthenticationExceptionCustomMessage(): void
    {
        $e = new AuthenticationException('Token expired');

        $this->assertSame('Token expired', $e->getMessage());
        $this->assertSame(401, $e->getStatusCode());
    }

    public function testPermissionException(): void
    {
        $e = new PermissionException();

        $this->assertSame('Insufficient permissions', $e->getMessage());
        $this->assertSame(403, $e->getStatusCode());
        $this->assertInstanceOf(MalipopayException::class, $e);
    }

    public function testNotFoundException(): void
    {
        $e = new NotFoundException();

        $this->assertSame('Resource not found', $e->getMessage());
        $this->assertSame(404, $e->getStatusCode());
        $this->assertInstanceOf(MalipopayException::class, $e);
    }

    public function testValidationException(): void
    {
        $fields = ['amount' => 'Amount is required', 'phone' => 'Invalid phone number'];
        $e = new ValidationException('Validation failed', $fields);

        $this->assertSame('Validation failed', $e->getMessage());
        $this->assertSame(422, $e->getStatusCode());
        $this->assertSame($fields, $e->getFields());
        $this->assertInstanceOf(MalipopayException::class, $e);
    }

    public function testValidationExceptionWithoutFields(): void
    {
        $e = new ValidationException('Validation failed');

        $this->assertNull($e->getFields());
    }

    public function testRateLimitException(): void
    {
        $e = new RateLimitException('Rate limit exceeded', 30);

        $this->assertSame('Rate limit exceeded', $e->getMessage());
        $this->assertSame(429, $e->getStatusCode());
        $this->assertSame(30, $e->getRetryAfter());
        $this->assertInstanceOf(MalipopayException::class, $e);
    }

    public function testRateLimitExceptionDefaults(): void
    {
        $e = new RateLimitException();

        $this->assertSame('Rate limit exceeded', $e->getMessage());
        $this->assertNull($e->getRetryAfter());
    }

    public function testApiException(): void
    {
        $e = new ApiException('Internal Server Error', 500, 5001);

        $this->assertSame('Internal Server Error', $e->getMessage());
        $this->assertSame(500, $e->getStatusCode());
        $this->assertSame(5001, $e->getErrorCode());
        $this->assertInstanceOf(MalipopayException::class, $e);
    }

    public function testConnectionException(): void
    {
        $e = new ConnectionException();

        $this->assertSame('Connection failed', $e->getMessage());
        $this->assertNull($e->getStatusCode());
        $this->assertInstanceOf(MalipopayException::class, $e);
    }

    public function testConnectionExceptionCustomMessage(): void
    {
        $e = new ConnectionException('Request timed out after 30000ms');

        $this->assertSame('Request timed out after 30000ms', $e->getMessage());
    }

    public function testExceptionHierarchy(): void
    {
        $this->assertInstanceOf(\Exception::class, new MalipopayException('test'));
        $this->assertInstanceOf(\Throwable::class, new MalipopayException('test'));
    }
}
