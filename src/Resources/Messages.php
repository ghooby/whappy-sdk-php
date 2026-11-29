<?php

declare(strict_types=1);

namespace Whappy\Resources;

use Whappy\Http\Request;
use Whappy\Models\Message;
use Whappy\Models\SendOptions;

/**
 * `/messages/*` — envio de mensagens. Exige instância (`X-Instance-ID`).
 *
 * Cada método devolve a {@see Message} recém-registrada (`queued`, ou `pending`
 * se a mídia ainda está processando); a entrega chega depois por webhook.
 *
 * `$to` aceita telefone (`5511999999999`), JID (`…@s.whatsapp.net`, `…@g.us`)
 * ou LID. Mídia (`$image`, `$video`, …) aceita `file_id` (`fil_…`), URL
 * http(s) ou base64. `$mentioned` lista telefones/JIDs/LIDs citados com `@` no
 * texto/legenda. `$cache` reaproveita o processamento de mídia já feito para a
 * mesma origem.
 *
 * ```php
 * $whappy->messages->text('5511999999999', 'Olá!');
 * $whappy->messages->image('5511999999999', 'https://exemplo.com/foto.jpg', caption: 'Olha só');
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
     * @param array<string,mixed> $fields
     */
    private function send(string $type, ?SendOptions $options, array $fields): Message
    {
        $body = array_merge(self::body($fields), $options?->toArray() ?? []);

        return $this->fetch(Request::post('/messages/' . $type, $body, requiresInstance: true), Message::class);
    }
}
