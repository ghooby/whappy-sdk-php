<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\Fixtures;
use Tests\Support\TestCase;
use Whappy\Config;
use Whappy\Exceptions\ApiException;
use Whappy\Exceptions\AuthenticationException;
use Whappy\Exceptions\RateLimitException;
use Whappy\Exceptions\TransportException;
use Whappy\Http\Response;
use Whappy\Whappy;

final class ClientTest extends TestCase
{
    public function test_default_headers(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['ping' => ['IsConnected' => false]]]);

        $this->whappy()->session->ping();

        $headers = $this->transport->lastCall()['headers'];
        self::assertSame('key_test', $headers['X-Api-Key']);
        self::assertSame('ins_test', $headers['X-Instance-ID']);
        self::assertSame('application/json', $headers['Accept']);
        self::assertStringStartsWith('whappy-php/' . Config::VERSION, $headers['User-Agent']);
    }

    public function test_api_key_shortcut_and_with_instance_are_immutable(): void
    {
        $this->transport->push(Fixtures::message(), 201)->push(Fixtures::message(), 201);

        $whappy = new Whappy('key_short', 'ins_a', $this->transport);
        $other  = $whappy->withInstance('ins_b');

        $whappy->messages->text('5511', 'a');
        self::assertSame('ins_a', $this->transport->lastCall()['headers']['X-Instance-ID']);

        $other->messages->text('5511', 'b');
        self::assertSame('ins_b', $this->transport->lastCall()['headers']['X-Instance-ID']);
        self::assertSame('key_short', $this->transport->lastCall()['headers']['X-Api-Key']);
        self::assertSame('ins_a', $whappy->config->instanceId);
    }

    public function test_make_with_custom_base_url_and_headers(): void
    {
        $this->transport->push(['code' => 'SUCCESS']);

        $whappy = Whappy::make('key', [
            'instance_id' => 'ins_x',
            'base_url'    => 'http://localhost:8000/v1/',
            'headers'     => ['X-Trace' => 'abc'],
        ], $this->transport);

        $whappy->session->connect();

        self::assertSame('http://localhost:8000/v1/connect', $this->transport->lastCall()['url']);
        self::assertSame('abc', $this->transport->lastCall()['headers']['X-Trace']);
    }

    public function test_authentication_error(): void
    {
        $this->transport->push(['code' => 'INVALID_TOKEN', 'message' => 'Unauthenticated.'], 401);

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('Unauthenticated.');

        $this->whappy()->session->ping();
    }

    public function test_retries_429_then_succeeds_even_on_post(): void
    {
        $this->transport
            ->push(['code' => 'RATE_LIMITED', 'message' => 'Too Many Attempts.'], 429, ['retry-after' => '0'])
            ->push(Fixtures::message(), 201);

        $message = $this->whappy(maxRetries: 2)->messages->text('5511', 'oi');

        self::assertCount(2, $this->transport->calls);
        self::assertSame('msg_01j9x8k2m3n4p5q6r7s8t9v0w1', $message->id);
    }

    public function test_gives_up_after_max_retries_with_rate_limit_details(): void
    {
        $headers = ['retry-after' => '0', 'x-ratelimit-limit' => '120', 'x-ratelimit-remaining' => '0'];
        $this->transport
            ->push(['code' => 'RATE_LIMITED', 'message' => 'Too Many Attempts.'], 429, $headers)
            ->push(['code' => 'RATE_LIMITED', 'message' => 'Too Many Attempts.'], 429, $headers);

        try {
            $this->whappy(maxRetries: 1)->session->ping();
            self::fail('Esperava RateLimitException');
        } catch (RateLimitException $e) {
            self::assertCount(2, $this->transport->calls);
            self::assertSame('RATE_LIMITED', $e->errorCode);
            self::assertSame(0, $e->retryAfter);
            self::assertSame(120, $e->limit);
            self::assertSame(0, $e->remaining);
        }
    }

    public function test_does_not_retry_5xx_on_post_to_avoid_duplicate_messages(): void
    {
        $this->transport->push(['code' => 'INTERNAL_ERROR', 'message' => 'Server Error'], 500);

        try {
            $this->whappy(maxRetries: 3)->messages->text('5511', 'oi');
            self::fail('Esperava ApiException');
        } catch (ApiException $e) {
            self::assertCount(1, $this->transport->calls);
            self::assertSame(500, $e->status);
            self::assertSame('INTERNAL_ERROR', $e->errorCode);
        }
    }

    public function test_retries_5xx_on_get(): void
    {
        $this->transport
            ->push(['message' => 'Bad Gateway'], 502, ['retry-after' => '0'])
            ->push(['code' => 'SUCCESS', 'data' => ['ping' => ['IsConnected' => true]]]);

        self::assertTrue($this->whappy(maxRetries: 1)->session->ping()->isConnected);
        self::assertCount(2, $this->transport->calls);
    }

    public function test_transport_failure_propagates(): void
    {
        $this->transport->fail(new TransportException('timeout'));

        $this->expectException(TransportException::class);

        $this->whappy(maxRetries: 3)->session->health();
    }

    public function test_non_json_error_body_falls_back_to_default_message(): void
    {
        // Corpo HTML, como um proxy na frente da API devolveria.
        $this->transport->pushRaw(new Response(503, [], '<html>down</html>'));

        try {
            $this->whappy()->messages->text('5511', 'oi');
            self::fail('Esperava ApiException');
        } catch (ApiException $e) {
            self::assertSame(503, $e->status);
            self::assertNull($e->errorCode);
            self::assertSame('Erro interno da API Whappy (503).', $e->getMessage());
        }
    }
}
