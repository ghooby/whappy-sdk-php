<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\Fixtures;
use Tests\Support\TestCase;
use Whappy\Enums\DownloadMode;
use Whappy\Enums\InstanceStatus;
use Whappy\Enums\InstanceType;
use Whappy\Exceptions\MissingInstanceException;
use Whappy\Exceptions\ValidationException;
use Whappy\Models\Preferences;

final class PairingTest extends TestCase
{
    public function test_scan_creates_instance_without_instance_header(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['instance' => Fixtures::instance()]]);

        $pairing = $this->whappy(instanceId: null)->pairing->scan('Atendimento');

        $request = $this->transport->lastCall();
        self::assertSame('POST', $request['method']);
        self::assertSame('https://api.whappy.dev/v1/pairing/scan', $request['url']);
        self::assertArrayNotHasKey('X-Instance-ID', $request['headers']);
        self::assertSame(['name' => 'Atendimento'], $this->transport->lastBody());

        self::assertNull($pairing->code);
        self::assertSame('ins_01j9x8k2m3n4p5q6r7s8t9v0w1', $pairing->instance->id);
        self::assertSame(InstanceStatus::Created, $pairing->instance->status);
        self::assertSame(InstanceType::Personal, $pairing->instance->type);
    }

    public function test_scan_without_name_sends_empty_object(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['instance' => Fixtures::instance()]]);

        $this->whappy(instanceId: null)->pairing->scan();

        self::assertSame('{}', $this->transport->lastCall()['body']);
    }

    public function test_code_returns_pairing_code(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['code' => '1XSK-QX5X', 'instance' => Fixtures::instance()]]);

        $pairing = $this->whappy(instanceId: null)->pairing->code('5514996123456', 'Comercial');

        self::assertSame('https://api.whappy.dev/v1/pairing/code', $this->transport->lastCall()['url']);
        self::assertSame(['phone' => '5514996123456', 'name' => 'Comercial'], $this->transport->lastBody());
        self::assertSame('1XSK-QX5X', $pairing->code);
    }

    public function test_pairing_accepts_initial_preferences(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['instance' => Fixtures::instance()]])
            ->push(['code' => 'SUCCESS', 'data' => ['code' => '1XSK-QX5X', 'instance' => Fixtures::instance()]]);
        $whappy = $this->whappy(instanceId: null);

        $whappy->pairing->scan('Atendimento', new Preferences(history: true, downloadMode: DownloadMode::Sync));
        self::assertSame(
            ['name' => 'Atendimento', 'preferences' => ['history' => true, 'download' => ['mode' => 'sync']]],
            $this->transport->lastBody(),
        );
        self::assertArrayNotHasKey('X-Instance-ID', $this->transport->lastCall()['headers']);

        $whappy->pairing->code('5514996123456', preferences: new Preferences(onlineEnabled: true));
        self::assertSame(
            ['phone' => '5514996123456', 'preferences' => ['online' => ['enabled' => true]]],
            $this->transport->lastBody(),
        );
    }

    public function test_code_validation_error(): void
    {
        $this->transport->push([
            'code'    => 'VALIDATION_FAILED',
            'message' => 'The given data was invalid.',
            'errors'  => ['phone' => ['The phone field is required.']],
        ], 422);

        try {
            $this->whappy(instanceId: null)->pairing->code('');
            self::fail('Esperava ValidationException');
        } catch (ValidationException $e) {
            self::assertSame('VALIDATION_FAILED', $e->errorCode);
            self::assertSame(['The phone field is required.'], $e->errorsFor('phone'));
        }
    }

    public function test_qr_uses_instance_and_unwraps_code(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['qr' => ['code' => 'https://wa.me/settings/linked_devices#2@abc']]]);

        $qr = $this->whappy(instanceId: null)->withInstance('ins_new')->pairing->qr();

        $request = $this->transport->lastCall();
        self::assertSame('GET', $request['method']);
        self::assertSame('https://api.whappy.dev/v1/pairing/qr', $request['url']);
        self::assertSame('ins_new', $request['headers']['X-Instance-ID']);
        self::assertNull($request['body']);
        self::assertSame('https://wa.me/settings/linked_devices#2@abc', $qr->code);
    }

    public function test_qr_requires_instance(): void
    {
        $this->expectException(MissingInstanceException::class);

        $this->whappy(instanceId: null)->pairing->qr();
    }
}
