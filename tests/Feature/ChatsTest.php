<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\TestCase;
use Whappy\Enums\DisappearingDuration;
use Whappy\Enums\PresenceType;
use Whappy\Exceptions\MissingInstanceException;
use Whappy\Whappy;

final class ChatsTest extends TestCase
{
    private const string WID = '5511@s.whatsapp.net';

    /** @return array<string,array{0:string,1:string,2:callable(Whappy):void}> */
    public static function toggles(): array
    {
        $wid = self::WID;

        return [
            'mute'       => ['PUT', '/mute', fn(Whappy $w) => $w->chats->mute($wid)],
            'unmute'     => ['DELETE', '/mute', fn(Whappy $w) => $w->chats->unmute($wid)],
            'pin'        => ['PUT', '/pin', fn(Whappy $w) => $w->chats->pin($wid)],
            'unpin'      => ['DELETE', '/pin', fn(Whappy $w) => $w->chats->unpin($wid)],
            'archive'    => ['PUT', '/archive', fn(Whappy $w) => $w->chats->archive($wid)],
            'unarchive'  => ['DELETE', '/archive', fn(Whappy $w) => $w->chats->unarchive($wid)],
            'markRead'   => ['PUT', '/read', fn(Whappy $w) => $w->chats->markRead($wid)],
            'markUnread' => ['DELETE', '/read', fn(Whappy $w) => $w->chats->markUnread($wid)],
            'delete'     => ['DELETE', '', fn(Whappy $w) => $w->chats->delete($wid)],
        ];
    }

    /** @param callable(Whappy):void $call */
    #[DataProvider('toggles')]
    public function test_toggles_hit_route_without_body(string $method, string $suffix, callable $call): void
    {
        $this->transport->push(['code' => 'SUCCESS']);

        $call($this->whappy());

        $this->assertLastRequest($method, '/chats/5511%40s.whatsapp.net' . $suffix);
    }

    /** @param callable(Whappy):void $call */
    #[DataProvider('toggles')]
    public function test_toggles_require_instance(string $method, string $suffix, callable $call): void
    {
        $this->expectException(MissingInstanceException::class);

        $call($this->whappy(instanceId: null));
    }

    public function test_mute_with_duration_and_delete_with_media(): void
    {
        $this->transport->push(['code' => 'SUCCESS'])->push(['code' => 'SUCCESS']);
        $whappy = $this->whappy();

        $whappy->chats->mute(self::WID, duration: 3600);
        $this->assertLastRequest('PUT', '/chats/5511%40s.whatsapp.net/mute', ['duration' => 3600]);

        $whappy->chats->delete(self::WID, deleteMedia: true);
        $this->assertLastRequest('DELETE', '/chats/5511%40s.whatsapp.net', ['delete_media' => true]);
    }

    public function test_presence_and_disappearing(): void
    {
        $this->transport->push(['code' => 'SUCCESS'])->push(['code' => 'SUCCESS', 'data' => ['duration' => '7d']]);
        $whappy = $this->whappy();

        $whappy->chats->presence(self::WID, PresenceType::Typing, duration: 5000);
        $this->assertLastRequest('POST', '/chats/5511%40s.whatsapp.net/presence', ['type' => 'typing', 'duration' => 5000]);

        self::assertSame('7d', $whappy->chats->disappearing('120363000000000000@g.us', DisappearingDuration::Week));
        $this->assertLastRequest('PUT', '/chats/120363000000000000%40g.us/disappearing', ['duration' => '7d']);
    }
}
