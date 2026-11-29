<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Fixtures;
use Tests\Support\TestCase;
use Whappy\Enums\MessageStatus;
use Whappy\Enums\MessageType;
use Whappy\Exceptions\MissingInstanceException;
use Whappy\Models\Message;
use Whappy\Models\Quote;
use Whappy\Models\SendOptions;
use Whappy\Whappy;

final class MessagesTest extends TestCase
{
    /**
     * Cada rota de envio: chamada mínima (só obrigatórios) e corpo esperado.
     *
     * @return array<string,array{0:string,1:callable(Whappy):Message,2:array<string,mixed>}>
     */
    public static function minimalCalls(): array
    {
        $to = '5511999999999';

        return [
            'text'     => ['text', fn(Whappy $w) => $w->messages->text($to, 'Olá'), ['to' => $to, 'text' => 'Olá']],
            'image'    => ['image', fn(Whappy $w) => $w->messages->image($to, 'https://x.dev/a.jpg'), ['to' => $to, 'image' => 'https://x.dev/a.jpg']],
            'video'    => ['video', fn(Whappy $w) => $w->messages->video($to, 'fil_1'), ['to' => $to, 'video' => 'fil_1']],
            'audio'    => ['audio', fn(Whappy $w) => $w->messages->audio($to, 'fil_2'), ['to' => $to, 'audio' => 'fil_2']],
            'voice'    => ['voice', fn(Whappy $w) => $w->messages->voice($to, 'fil_3'), ['to' => $to, 'voice' => 'fil_3']],
            'document' => ['document', fn(Whappy $w) => $w->messages->document($to, 'fil_4'), ['to' => $to, 'document' => 'fil_4']],
            'sticker'  => ['sticker', fn(Whappy $w) => $w->messages->sticker($to, 'fil_5'), ['to' => $to, 'sticker' => 'fil_5']],
            'location' => ['location', fn(Whappy $w) => $w->messages->location($to, -23.5505, -46.6333), ['to' => $to, 'latitude' => -23.5505, 'longitude' => -46.6333]],
            'contact'  => ['contact', fn(Whappy $w) => $w->messages->contact($to, 'Suporte', '+5514996123456'), ['to' => $to, 'name' => 'Suporte', 'phone' => '+5514996123456']],
        ];
    }

    /**
     * @param callable(Whappy):Message $call
     * @param array<string,mixed>      $expectedBody
     */
    #[DataProvider('minimalCalls')]
    public function test_sends_each_type_to_its_route(string $type, callable $call, array $expectedBody): void
    {
        $this->transport->push(Fixtures::message($type), 201);

        $message = $call($this->whappy());

        $request = $this->transport->lastCall();
        self::assertSame('POST', $request['method']);
        self::assertSame('https://api.whappy.dev/v1/messages/' . $type, $request['url']);
        self::assertSame('ins_test', $request['headers']['X-Instance-ID']);
        self::assertSame('application/json', $request['headers']['Content-Type']);
        self::assertSame($expectedBody, $this->transport->lastBody());

        self::assertSame(MessageType::from($type), $message->type);
        self::assertSame(MessageStatus::Queued, $message->status);
        self::assertSame('ins_01j9x8k2m3n4p5q6r7s8t9v0w1', $message->instance?->id);
    }

    /**
     * @param callable(Whappy):Message $call
     */
    #[DataProvider('minimalCalls')]
    public function test_every_send_requires_an_instance(string $type, callable $call): void
    {
        $this->expectException(MissingInstanceException::class);

        try {
            $call($this->whappy(instanceId: null));
        } finally {
            self::assertSame([], $this->transport->calls, "/messages/{$type} não deveria chegar na rede");
        }
    }

    public function test_text_with_mentions_and_options(): void
    {
        $this->transport->push(Fixtures::message('text'), 201);

        $this->whappy()->messages->text(
            '120363000000000000@g.us',
            'Oi @5511999999999',
            mentioned: ['5511999999999'],
            options: new SendOptions(delay: 0, composing: 1500, quoted: new Quote('WID_X', '5511888888888@s.whatsapp.net')),
        );

        self::assertSame([
            'to'        => '120363000000000000@g.us',
            'text'      => 'Oi @5511999999999',
            'mentioned' => ['5511999999999'],
            'delay'     => 0,
            'composing' => 1500,
            'quoted'    => ['message' => 'WID_X', 'participant' => '5511888888888@s.whatsapp.net'],
        ], $this->transport->lastBody());
    }

    public function test_media_optional_fields_use_snake_case(): void
    {
        $this->transport->push(Fixtures::message('image', 'pending'), 201);

        $message = $this->whappy()->messages->image(
            '5511999999999',
            'data:image/png;base64,AAAA',
            caption: 'Legenda',
            viewOnce: true,
            cache: false,
        );

        self::assertSame([
            'to'        => '5511999999999',
            'image'     => 'data:image/png;base64,AAAA',
            'caption'   => 'Legenda',
            'view_once' => true,
            'cache'     => false,
        ], $this->transport->lastBody());
        self::assertSame(MessageStatus::Pending, $message->status);
    }

    public function test_voice_document_location_optional_fields(): void
    {
        $this->transport->push(Fixtures::message('voice'), 201)
            ->push(Fixtures::message('document'), 201)
            ->push(Fixtures::message('location'), 201);

        $whappy = $this->whappy();

        $whappy->messages->voice('5511', 'fil_v', viewOnce: true, options: new SendOptions(quoted: new Quote('WID_Q')));
        self::assertSame(['to' => '5511', 'voice' => 'fil_v', 'view_once' => true, 'quoted' => ['message' => 'WID_Q']], $this->transport->lastBody());

        $whappy->messages->document('5511', 'https://x.dev/a.pdf', caption: 'Contrato', mentioned: ['5512']);
        self::assertSame(['to' => '5511', 'document' => 'https://x.dev/a.pdf', 'caption' => 'Contrato', 'mentioned' => ['5512']], $this->transport->lastBody());

        $whappy->messages->location('5511', 1.5, 2.25, name: 'Escritório', address: 'Rua A, 1');
        self::assertSame(['to' => '5511', 'latitude' => 1.5, 'longitude' => 2.25, 'name' => 'Escritório', 'address' => 'Rua A, 1'], $this->transport->lastBody());
    }

    public function test_body_is_sent_with_unescaped_unicode(): void
    {
        $this->transport->push(Fixtures::message('text'), 201);

        $this->whappy()->messages->text('5511', 'ação 🚀 https://whappy.dev');

        self::assertSame('{"to":"5511","text":"ação 🚀 https://whappy.dev"}', $this->transport->lastCall()['body']);
    }
}
