<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tests\Support\Fixtures;
use Whappy\Enums\InstanceStatus;
use Whappy\Enums\MessageContext;
use Whappy\Enums\MessageStatus;
use Whappy\Models\Instance;
use Whappy\Models\Message;
use Whappy\Models\Ping;
use Whappy\Models\Quote;
use Whappy\Models\SendOptions;

final class ModelHydrationTest extends TestCase
{
    public function test_message_maps_snake_case_and_dates(): void
    {
        $data              = Fixtures::message()['data'];
        $data['context']   = 'group';
        $data['status']    = 'failed';
        $data['code']      = 'CHAT_INVALID_WID';
        $data['failed_at'] = '2026-08-12T23:36:00.000000Z';
        $data['metadata']  = ['origin' => 'crm'];

        $message = Message::fromArray($data);

        self::assertSame('msg_01j9x8k2m3n4p5q6r7s8t9v0w1', $message->id);
        self::assertSame('message', $message->object);
        self::assertSame(MessageContext::Group, $message->context);
        self::assertSame(MessageStatus::Failed, $message->status);
        self::assertSame('CHAT_INVALID_WID', $message->code);
        self::assertSame('WID_A1B2C3D4E5F6G7H8', $message->wid);
        self::assertSame(['origin' => 'crm'], $message->metadata);
        self::assertSame('2026-08-12T23:36:00+00:00', $message->failedAt?->format(DATE_ATOM));
        self::assertNull($message->sentAt);
        self::assertSame('instance', $message->instance?->object);
    }

    public function test_unknown_enum_values_become_null_instead_of_throwing(): void
    {
        $data           = Fixtures::message()['data'];
        $data['type']   = 'hologram';
        $data['status'] = 'read';

        $message = Message::fromArray($data);

        self::assertNull($message->type);
        self::assertNull($message->status);
    }

    public function test_invalid_date_becomes_null(): void
    {
        $data               = Fixtures::message()['data'];
        $data['created_at'] = 'não é data';

        self::assertNull(Message::fromArray($data)->createdAt);
    }

    public function test_instance_banned(): void
    {
        $data                   = Fixtures::instance();
        $data['status']         = 'temporary_banned';
        $data['banned_at']      = '2026-08-12T23:35:50.000000Z';
        $data['ban_expires_at'] = '2026-08-13T23:35:50.000000Z';
        $data['profile_name']   = 'Loja';

        $instance = Instance::fromArray($data);

        self::assertSame(InstanceStatus::TemporaryBanned, $instance->status);
        self::assertSame('Loja', $instance->profileName);
        self::assertNotNull($instance->banExpiresAt);
    }

    public function test_ping_defaults_to_false(): void
    {
        self::assertFalse(Ping::fromArray([])->isConnected);
    }

    public function test_send_options_omit_nulls(): void
    {
        self::assertSame([], (new SendOptions())->toArray());
        self::assertSame(['composing' => 1000], (new SendOptions(composing: 1000))->toArray());
        self::assertSame(['message' => 'WID'], (new Quote('WID'))->toArray());
    }
}
