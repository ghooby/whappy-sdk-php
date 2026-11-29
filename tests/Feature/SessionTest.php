<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Fixtures;
use Tests\Support\TestCase;
use Whappy\Enums\HealthState;
use Whappy\Enums\InstanceStatus;
use Whappy\Exceptions\MissingInstanceException;
use Whappy\Exceptions\NotFoundException;
use Whappy\Whappy;

final class SessionTest extends TestCase
{
    /** @return array<string,array{0:string,1:string,2:callable(Whappy):void}> */
    public static function actions(): array
    {
        return [
            'connect'    => ['POST', '/connect', fn(Whappy $w) => $w->session->connect()],
            'disconnect' => ['DELETE', '/disconnect', fn(Whappy $w) => $w->session->disconnect()],
            'unpair'     => ['DELETE', '/unpair', fn(Whappy $w) => $w->session->unpair()],
        ];
    }

    /** @param callable(Whappy):void $call */
    #[DataProvider('actions')]
    public function test_actions_hit_route_with_instance(string $method, string $path, callable $call): void
    {
        $this->transport->push(['code' => 'SUCCESS']);

        $call($this->whappy());

        $request = $this->transport->lastCall();
        self::assertSame($method, $request['method']);
        self::assertSame('https://api.whappy.dev/v1' . $path, $request['url']);
        self::assertSame('ins_test', $request['headers']['X-Instance-ID']);
        self::assertNull($request['body']);
        self::assertArrayNotHasKey('Content-Type', $request['headers']);
    }

    /** @param callable(Whappy):void $call */
    #[DataProvider('actions')]
    public function test_actions_require_instance(string $method, string $path, callable $call): void
    {
        $this->expectException(MissingInstanceException::class);

        $call($this->whappy(instanceId: null));
    }

    public function test_health_hydrates_nested_models(): void
    {
        $this->transport->push(Fixtures::health());

        $health = $this->whappy()->session->health();

        self::assertSame('https://api.whappy.dev/v1/health', $this->transport->lastCall()['url']);
        self::assertSame('GET', $this->transport->lastCall()['method']);
        self::assertSame(HealthState::Ready, $health->state);
        self::assertTrue($health->isReady());
        self::assertTrue($health->can->send);
        self::assertTrue($health->connection->connected);
        self::assertTrue($health->connection->paired);
        self::assertFalse($health->connection->unstable);
        self::assertFalse($health->sync->active);
        self::assertSame([], $health->sync->pending);
        self::assertSame('sess_01j9x8k2m3n4p5q6r7s8t9v0w1', $health->session?->id);
        self::assertSame(734521, $health->session->uptime);
        self::assertSame(42, $health->session->events['live']);
        self::assertSame(9, $health->session->messages['outgoing']);
        self::assertSame(InstanceStatus::Connected, $health->instance->status);
        self::assertSame('2026-07-01T14:22:10+00:00', $health->instance->pairedAt?->format(DATE_ATOM));
        self::assertNull($health->instance->bannedAt);
    }

    public function test_health_without_session(): void
    {
        $body                              = Fixtures::health();
        $body['data']['health']['state']   = 'disconnected';
        $body['data']['health']['session'] = null;
        $this->transport->push($body);

        $health = $this->whappy()->session->health();

        self::assertSame(HealthState::Disconnected, $health->state);
        self::assertFalse($health->isReady());
        self::assertNull($health->session);
    }

    public function test_ping_maps_pascal_case_field(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['ping' => ['IsConnected' => true]]]);

        self::assertTrue($this->whappy()->session->ping()->isConnected);
        self::assertSame('https://api.whappy.dev/v1/ping', $this->transport->lastCall()['url']);
    }

    public function test_instance_not_found(): void
    {
        $this->transport->push(['code' => 'INSTANCE_NOT_FOUND', 'message' => 'Instance not found.'], 404);

        try {
            $this->whappy()->session->ping();
            self::fail('Esperava NotFoundException');
        } catch (NotFoundException $e) {
            self::assertSame('INSTANCE_NOT_FOUND', $e->errorCode);
            self::assertSame('Instance not found.', $e->getMessage());
            self::assertSame(404, $e->status);
        }
    }
}
