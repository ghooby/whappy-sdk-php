<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Fixtures;
use Tests\Support\TestCase;
use Whappy\Enums\MessageContext;
use Whappy\Enums\MessageStatus;
use Whappy\Enums\MessageType;
use Whappy\Enums\PinDuration;
use Whappy\Exceptions\ConflictException;
use Whappy\Exceptions\MissingInstanceException;
use Whappy\Exceptions\PermissionException;
use Whappy\Models\SendOptions;
use Whappy\Whappy;

/**
 * Consulta e ações sobre mensagens existentes, e as opções novas de envio.
 */
final class MessageActionsTest extends TestCase
{
    public function test_forwarded_and_mention_everyone(): void
    {
        $this->transport->push(Fixtures::message('text'), 201);

        $this->whappy()->messages->text(
            '120363000000000000@g.us',
            'Reunião em 10 minutos!',
            mentioned: ['*', '5514996123456'],
            options: new SendOptions(composing: 1000, forwarded: true),
        );

        $this->assertLastRequest('POST', '/messages/text', [
            'to'        => '120363000000000000@g.us',
            'text'      => 'Reunião em 10 minutos!',
            'mentioned' => ['*', '5514996123456'],
            'composing' => 1000,
            'forwarded' => true,
        ]);
    }

    public function test_reaction(): void
    {
        $body = Fixtures::message('reaction');
        $this->transport->push($body, 201);

        $message = $this->whappy()->messages->reaction('120363000000000000@g.us', 'WID_X', '👍', sender: '5511888888888@s.whatsapp.net');

        $this->assertLastRequest('POST', '/messages/reaction', [
            'to'      => '120363000000000000@g.us',
            'message' => 'WID_X',
            'emoji'   => '👍',
            'sender'  => '5511888888888@s.whatsapp.net',
        ]);
        self::assertSame(MessageType::Reaction, $message->type);
    }

    public function test_empty_emoji_removes_reaction_and_is_sent(): void
    {
        $this->transport->push(Fixtures::message('reaction'), 201);

        $this->whappy()->messages->reaction('5511', 'WID_X', '');

        self::assertSame(['to' => '5511', 'message' => 'WID_X', 'emoji' => ''], $this->transport->lastBody());
    }

    public function test_list_with_filters_returns_page(): void
    {
        $this->transport->push(Fixtures::page([Fixtures::message('text', 'failed')['data']], '/messages', 1, 3));

        $page = $this->whappy()->messages->list(
            status: [MessageStatus::Failed, 'canceled'],
            type: MessageType::Text,
            context: MessageContext::Group,
            start: new \DateTimeImmutable('2026-08-01'),
            end: '2026-08-31',
            search: '5511',
            sort: '-date',
            page: 1,
            limit: 50,
        );

        $this->assertLastRequest(
            'GET',
            '/messages?status=failed%2Ccanceled&type=text&context=group&start=2026-08-01&end=2026-08-31&search=5511&sort=-date&page=1&limit=50',
        );
        self::assertCount(1, $page->items);
        self::assertSame(MessageStatus::Failed, $page->items[0]->status);
        self::assertSame(3, $page->meta->lastPage);
        self::assertTrue($page->hasMore());
        self::assertSame('https://api.whappy.dev/v1/messages?page=2', $page->links->next);
    }

    public function test_list_without_filters_has_no_query(): void
    {
        $this->transport->push(Fixtures::page([], '/messages'));

        $page = $this->whappy()->messages->list();

        $this->assertLastRequest('GET', '/messages');
        self::assertSame([], $page->items);
        self::assertFalse($page->hasMore());
        self::assertNull($page->meta->from);
    }

    public function test_get(): void
    {
        $this->transport->push(Fixtures::message('image', 'delivered'));

        $message = $this->whappy()->messages->get('msg_01j9x8k2m3n4p5q6r7s8t9v0w1');

        $this->assertLastRequest('GET', '/messages/msg_01j9x8k2m3n4p5q6r7s8t9v0w1');
        self::assertSame(MessageStatus::Delivered, $message->status);
    }

    public function test_edit_delete_and_read(): void
    {
        $this->transport->push(['code' => 'SUCCESS'])->push(['code' => 'SUCCESS'])->push(['code' => 'SUCCESS']);
        $whappy = $this->whappy();

        $whappy->messages->edit('5511@s.whatsapp.net', 'WID_A', 'Texto novo');
        $this->assertLastRequest('PATCH', '/messages', ['chat' => '5511@s.whatsapp.net', 'wid' => 'WID_A', 'text' => 'Texto novo']);

        $whappy->messages->delete('5511@s.whatsapp.net', 'WID_A');
        $this->assertLastRequest('DELETE', '/messages', ['chat' => '5511@s.whatsapp.net', 'wid' => 'WID_A']);

        $whappy->messages->read('120363000000000000@g.us', ['WID_1', 'WID_2'], sender: '5511@s.whatsapp.net');
        $this->assertLastRequest('POST', '/messages/read', [
            'chat'   => '120363000000000000@g.us',
            'wids'   => ['WID_1', 'WID_2'],
            'sender' => '5511@s.whatsapp.net',
        ]);
    }

    public function test_star_and_unstar(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['starred' => true]])
            ->push(['code' => 'SUCCESS', 'data' => ['starred' => false]]);
        $whappy = $this->whappy();

        self::assertTrue($whappy->messages->star('5511', 'WID_A', sender: 'self'));
        $this->assertLastRequest('POST', '/messages/star', ['chat' => '5511', 'wid' => 'WID_A', 'sender' => 'self', 'starred' => true]);

        self::assertFalse($whappy->messages->star('5511', 'WID_A', starred: false));
        $this->assertLastRequest('POST', '/messages/star', ['chat' => '5511', 'wid' => 'WID_A', 'starred' => false]);
    }

    public function test_pin_and_unpin(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['pinned' => true, 'duration' => '24h']])
            ->push(['code' => 'SUCCESS', 'data' => ['pinned' => false, 'duration' => null]]);
        $whappy = $this->whappy();

        $pin = $whappy->messages->pin('120363000000000000@g.us', 'WID_A', duration: PinDuration::Day, sender: '5511@s.whatsapp.net');
        $this->assertLastRequest('POST', '/messages/pin', [
            'chat'     => '120363000000000000@g.us',
            'wid'      => 'WID_A',
            'sender'   => '5511@s.whatsapp.net',
            'pinned'   => true,
            'duration' => '24h',
        ]);
        self::assertTrue($pin->pinned);
        self::assertSame('24h', $pin->duration);

        $unpin = $whappy->messages->pin('5511', 'WID_A', pinned: false);
        self::assertSame(['chat' => '5511', 'wid' => 'WID_A', 'pinned' => false], $this->transport->lastBody());
        self::assertFalse($unpin->pinned);
        self::assertNull($unpin->duration);
    }

    public function test_offline_instance_raises_conflict(): void
    {
        $this->transport->push(['code' => 'INSTANCE_NOT_CONNECTED', 'message' => 'Instance is not connected.'], 409);

        $this->expectException(ConflictException::class);

        $this->whappy()->messages->edit('5511', 'WID_A', 'x');
    }

    public function test_missing_read_scope(): void
    {
        $this->transport->push(['code' => 'MISSING_SCOPE', 'message' => 'Missing scope.'], 403);

        try {
            $this->whappy()->messages->list();
            self::fail('Esperava PermissionException');
        } catch (PermissionException $e) {
            self::assertSame('MISSING_SCOPE', $e->errorCode);
        }
    }

    /** @return array<string,array{0:callable(Whappy):mixed}> */
    public static function instanceCalls(): array
    {
        return [
            'reaction' => [fn(Whappy $w) => $w->messages->reaction('5511', 'W', '👍')],
            'list'     => [fn(Whappy $w) => $w->messages->list()],
            'get'      => [fn(Whappy $w) => $w->messages->get('msg_1')],
            'edit'     => [fn(Whappy $w) => $w->messages->edit('5511', 'W', 'x')],
            'delete'   => [fn(Whappy $w) => $w->messages->delete('5511', 'W')],
            'read'     => [fn(Whappy $w) => $w->messages->read('5511', ['W'])],
            'star'     => [fn(Whappy $w) => $w->messages->star('5511', 'W')],
            'pin'      => [fn(Whappy $w) => $w->messages->pin('5511', 'W')],
        ];
    }

    /** @param callable(Whappy):mixed $call */
    #[DataProvider('instanceCalls')]
    public function test_require_instance(callable $call): void
    {
        $this->expectException(MissingInstanceException::class);

        try {
            $call($this->whappy(instanceId: null));
        } finally {
            self::assertSame([], $this->transport->calls);
        }
    }
}
