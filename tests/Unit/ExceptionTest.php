<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeTransport;
use Whappy\Exceptions\ApiException;
use Whappy\Exceptions\AuthenticationException;
use Whappy\Exceptions\NotFoundException;
use Whappy\Exceptions\PermissionException;
use Whappy\Exceptions\RateLimitException;
use Whappy\Exceptions\ValidationException;
use Whappy\Exceptions\WhappyException;

final class ExceptionTest extends TestCase
{
    /** @return array<string,array{0:int,1:class-string<ApiException>}> */
    public static function statuses(): array
    {
        return [
            '400' => [400, ValidationException::class],
            '401' => [401, AuthenticationException::class],
            '403' => [403, PermissionException::class],
            '404' => [404, NotFoundException::class],
            '409' => [409, ApiException::class],
            '422' => [422, ValidationException::class],
            '429' => [429, RateLimitException::class],
            '500' => [500, ApiException::class],
        ];
    }

    /** @param class-string<ApiException> $class */
    #[DataProvider('statuses')]
    public function test_maps_status_to_exception(int $status, string $class): void
    {
        $e = ApiException::fromResponse(FakeTransport::json($status, ['code' => 'SOME_CODE', 'message' => 'msg']));

        self::assertSame($class, $e::class);
        self::assertInstanceOf(WhappyException::class, $e);
        self::assertSame($status, $e->status);
        self::assertSame($status, $e->getCode());
        self::assertSame('SOME_CODE', $e->errorCode);
        self::assertSame('msg', $e->getMessage());
        self::assertSame($status, $e->response?->status);
    }

    public function test_validation_errors_are_normalized(): void
    {
        $e = ApiException::fromResponse(FakeTransport::json(422, [
            'code'   => 'VALIDATION_FAILED',
            'errors' => ['to' => ['The to field is required.'], 'text' => 'single'],
        ]));

        self::assertInstanceOf(ValidationException::class, $e);
        self::assertSame(['The to field is required.'], $e->errorsFor('to'));
        self::assertSame(['single'], $e->errorsFor('text'));
        self::assertSame([], $e->errorsFor('nope'));
        self::assertSame('A API Whappy respondeu com erro 422.', $e->getMessage());
    }
}
