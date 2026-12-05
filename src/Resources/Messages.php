<?php

declare(strict_types=1);

namespace Whappy\Resources;

use DateTimeInterface;
use Whappy\Enums\MessageContext;
use Whappy\Enums\MessageStatus;
use Whappy\Enums\MessageType;
use Whappy\Enums\PinDuration;
use Whappy\Http\Request;
use Whappy\Models\Message;
use Whappy\Models\MessagePin;
use Whappy\Models\Page;
use Whappy\Models\SendOptions;

/**
 * `/messages/*` — enviar, consultar e agir sobre mensagens. Exige instância
 * (`X-Instance-ID`).
 *
 * Envio (`text`, `image`, …, `reaction`): devolve a {@see Message}
 * recém-registrada (`queued`, ou `pending` se a mídia ainda está processando);
 * a entrega chega depois por webhook ou por {@see get()}. Exige o scope
 * `messages:write`; consultar ({@see list()}, {@see get()}) exige
 * `messages:read`.
 *
 * `$to` aceita telefone (`5511999999999`), JID (`…@s.whatsapp.net`, `…@g.us`)
 * ou LID. Mídia (`$image`, `$video`, …) aceita `file_id` (`fil_…`), URL
 * http(s) ou base64. `$mentioned` lista telefones/JIDs/LIDs citados com `@` no
 * texto/legenda; em grupo, `'*'` menciona todos os participantes (sem precisar
 * de `@` no texto). `$cache` reaproveita o processamento de mídia já feito
 * para a mesma origem.
 *
 * Editar, apagar, ler, favoritar e fixar agem na hora sobre uma mensagem que
 * já existe, identificada por `chat` + `wid` (serve também para mensagens
 * recebidas ou enviadas pelo celular). Com a instância offline, respondem 409
 * ({@see \Whappy\Exceptions\ConflictException}).
 *
 * ```php
 * $whappy->messages->text('5511999999999', 'Olá!');
 * $whappy->messages->image('5511999999999', 'https://exemplo.com/foto.jpg', caption: 'Olha só');
 * $whappy->messages->text('120363000000000000@g.us', 'Reunião em 10 minutos!', mentioned: ['*']);
 * ```
 *
 * @see https://docs.whappy.dev
 */
final class Messages extends Resource
{
    /**
     * Texto. `POST /messages/text`
     *
     * @param list<string> $mentioned
     */
    public function text(string $to, string $text, array $mentioned = [], ?SendOptions $options = null): Message
    {
        return $this->send('text', $options, [
            'to'        => $to,
            'text'      => $text,
            'mentioned' => $mentioned,
        ]);
    }

    /**
     * Imagem. `POST /messages/image`
     *
     * @param list<string> $mentioned
     */
    public function image(
        string $to,
        string $image,
        ?string $caption = null,
        ?bool $viewOnce = null,
        ?bool $cache = null,
        array $mentioned = [],
        ?SendOptions $options = null,
    ): Message {
        return $this->send('image', $options, [
            'to'        => $to,
            'image'     => $image,
            'caption'   => $caption,
            'view_once' => $viewOnce,
            'cache'     => $cache,
            'mentioned' => $mentioned,
        ]);
    }

    /**
     * Vídeo. `POST /messages/video`
     *
     * @param list<string> $mentioned
     */
    public function video(
        string $to,
        string $video,
        ?string $caption = null,
        ?bool $viewOnce = null,
        ?bool $cache = null,
        array $mentioned = [],
        ?SendOptions $options = null,
    ): Message {
        return $this->send('video', $options, [
            'to'        => $to,
            'video'     => $video,
            'caption'   => $caption,
            'view_once' => $viewOnce,
            'cache'     => $cache,
            'mentioned' => $mentioned,
        ]);
    }

    /** Áudio comum (arquivo de música, não nota de voz). `POST /messages/audio` */
    public function audio(string $to, string $audio, ?bool $cache = null, ?SendOptions $options = null): Message
    {
        return $this->send('audio', $options, [
            'to'    => $to,
            'audio' => $audio,
            'cache' => $cache,
        ]);
    }

    /** Nota de voz (PTT, com "gravando áudio…"). `POST /messages/voice` */
    public function voice(string $to, string $voice, ?bool $viewOnce = null, ?bool $cache = null, ?SendOptions $options = null): Message
    {
        return $this->send('voice', $options, [
            'to'        => $to,
            'voice'     => $voice,
            'view_once' => $viewOnce,
            'cache'     => $cache,
        ]);
    }

    /**
     * Documento. `POST /messages/document`
     *
     * @param list<string> $mentioned
     */
    public function document(
        string $to,
        string $document,
        ?string $caption = null,
        ?bool $cache = null,
        array $mentioned = [],
        ?SendOptions $options = null,
    ): Message {
        return $this->send('document', $options, [
            'to'        => $to,
            'document'  => $document,
            'caption'   => $caption,
            'cache'     => $cache,
            'mentioned' => $mentioned,
        ]);
    }

    /** Figurinha. `POST /messages/sticker` */
    public function sticker(string $to, string $sticker, ?bool $cache = null, ?SendOptions $options = null): Message
    {
        return $this->send('sticker', $options, [
            'to'      => $to,
            'sticker' => $sticker,
            'cache'   => $cache,
        ]);
    }

    /** Localização (latitude -90..90, longitude -180..180). `POST /messages/location` */
    public function location(
        string $to,
        float $latitude,
        float $longitude,
        ?string $name = null,
        ?string $address = null,
        ?SendOptions $options = null,
    ): Message {
        return $this->send('location', $options, [
            'to'        => $to,
            'latitude'  => $latitude,
            'longitude' => $longitude,
            'name'      => $name,
            'address'   => $address,
        ]);
    }

    /** Cartão de contato (vCard). `POST /messages/contact` */
    public function contact(string $to, string $name, string $phone, ?SendOptions $options = null): Message
    {
        return $this->send('contact', $options, [
            'to'    => $to,
            'name'  => $name,
            'phone' => $phone,
        ]);
    }

    /**
     * Reage com um emoji a uma mensagem (recebida ou enviada). Entra na fila
     * como os outros envios; não aceita {@see SendOptions}. `POST /messages/reaction`
     *
     * @param string      $to      Chat da mensagem reagida: WID ou telefone.
     * @param string      $message WID da mensagem reagida.
     * @param string      $emoji   Emoji; `''` remove a reação.
     * @param string|null $sender  Autor da mensagem reagida: opcional em chat individual, `'self'` para uma sua, obrigatório em grupo.
     */
    public function reaction(string $to, string $message, string $emoji, ?string $sender = null): Message
    {
        return $this->send('reaction', null, [
            'to'      => $to,
            'message' => $message,
            'emoji'   => $emoji,
            'sender'  => $sender,
        ]);
    }

    /**
     * Lista as mensagens enviadas pela instância, da mais recente para a mais
     * antiga (sem `$sort`). `GET /messages`
     *
     * `$status`, `$type` e `$context` aceitam um valor ou uma lista (vira
     * `failed,canceled` na query). `$start`/`$end` são datas `Y-m-d` em UTC
     * (`$end` inclusive). `$search` busca pelo destino. `$sort`: `date`,
     * `status` ou `id`, com `-` na frente para inverter (ex.: `-date`).
     *
     * @param MessageStatus|string|list<MessageStatus|string>|null   $status
     * @param MessageType|string|list<MessageType|string>|null       $type
     * @param MessageContext|string|list<MessageContext|string>|null $context
     *
     * @return Page<Message>
     */
    public function list(
        MessageStatus|string|array|null $status = null,
        MessageType|string|array|null $type = null,
        MessageContext|string|array|null $context = null,
        DateTimeInterface|string|null $start = null,
        DateTimeInterface|string|null $end = null,
        ?string $search = null,
        ?string $sort = null,
        ?int $page = null,
        ?int $limit = null,
    ): Page {
        return $this->fetchPage(new Request('GET', '/messages', requiresInstance: true, query: [
            'status'  => self::csv($status),
            'type'    => self::csv($type),
            'context' => self::csv($context),
            'start'   => self::day($start),
            'end'     => self::day($end),
            'search'  => $search,
            'sort'    => $sort,
            'page'    => $page,
            'limit'   => $limit,
        ]), Message::class);
    }

    /** Uma mensagem enviada, com o status atual. `GET /messages/{id}` */
    public function get(string $id): Message
    {
        return $this->fetch(Request::get('/messages/' . self::segment($id), requiresInstance: true), Message::class);
    }

    /**
     * Troca o texto de uma mensagem enviada pela sua conexão. `PATCH /messages`
     *
     * @param string $chat WID do chat ou telefone.
     * @param string $wid  WID da mensagem.
     */
    public function edit(string $chat, string $wid, string $text): void
    {
        $this->call(Request::patch('/messages', ['chat' => $chat, 'wid' => $wid, 'text' => $text], requiresInstance: true));
    }

    /** Apaga uma mensagem para todos no chat. `DELETE /messages` */
    public function delete(string $chat, string $wid): void
    {
        $this->call(Request::delete('/messages', requiresInstance: true, body: ['chat' => $chat, 'wid' => $wid]));
    }

    /**
     * Marca mensagens recebidas como lidas (tiques azuis), de 1 a 50 por
     * chamada. `POST /messages/read`
     *
     * @param list<string> $wids
     * @param string|null  $sender Quem mandou as mensagens. Obrigatório em grupo.
     */
    public function read(string $chat, array $wids, ?string $sender = null): void
    {
        $this->call(Request::post('/messages/read', self::body([
            'chat'   => $chat,
            'wids'   => array_values($wids),
            'sender' => $sender,
        ]), requiresInstance: true));
    }

    /**
     * Favorita (`$starred = true`) ou desfavorita uma mensagem — só na sua
     * conta. Devolve o estado final. `POST /messages/star`
     *
     * @param string|null $sender Autor: em chat individual, ausente = do contato e `'self'` = sua; obrigatório em grupo.
     */
    public function star(string $chat, string $wid, bool $starred = true, ?string $sender = null): bool
    {
        $data = $this->data(Request::post('/messages/star', self::body([
            'chat'    => $chat,
            'wid'     => $wid,
            'sender'  => $sender,
            'starred' => $starred,
        ]), requiresInstance: true));

        return (bool) ($data['starred'] ?? $starred);
    }

    /**
     * Fixa (`$pinned = true`) ou desafixa uma mensagem para todos da conversa.
     * `$duration` só vale ao fixar (padrão da API: 7 dias). `POST /messages/pin`
     *
     * @param string|null $sender Autor, como em {@see star()}.
     */
    public function pin(
        string $chat,
        string $wid,
        bool $pinned = true,
        ?PinDuration $duration = null,
        ?string $sender = null,
    ): MessagePin {
        return $this->fetch(Request::post('/messages/pin', self::body([
            'chat'     => $chat,
            'wid'      => $wid,
            'sender'   => $sender,
            'pinned'   => $pinned,
            'duration' => $duration?->value,
        ]), requiresInstance: true), MessagePin::class);
    }

    /**
     * @param \BackedEnum|string|list<\BackedEnum|string>|null $value
     */
    private static function csv(\BackedEnum|string|array|null $value): ?string
    {
        if ($value === null || $value === []) {
            return null;
        }

        $values = array_map(
            static fn(\BackedEnum|string $item): string => $item instanceof \BackedEnum ? (string) $item->value : $item,
            is_array($value) ? $value : [$value],
        );

        return implode(',', $values);
    }

    private static function day(DateTimeInterface|string|null $value): ?string
    {
        return $value instanceof DateTimeInterface ? $value->format('Y-m-d') : $value;
    }

    /**
     * @param array<string,mixed> $fields
     */
    private function send(string $type, ?SendOptions $options, array $fields): Message
    {
        $body = array_merge(self::body($fields), $options?->toArray() ?? []);

        return $this->fetch(Request::post('/messages/' . $type, $body, requiresInstance: true), Message::class);
    }
}
