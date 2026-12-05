<?php

declare(strict_types=1);

namespace Whappy\Resources;

use Whappy\Http\Request;
use Whappy\Models\StatusAudience;
use Whappy\Models\StatusPosted;

/**
 * `/status/*` — postar e apagar status (stories) do número. Exige instância
 * (`X-Instance-ID`).
 *
 * Status não é mensagem: a postagem é ao vivo (sem fila), não aparece em
 * `/messages` e não aceita campos de conversa. A mídia é um `file_id` já
 * processado ou uma URL http(s) pública — base64 não é aceito. `file_id`
 * ainda em processamento responde 409 `STATUS_MEDIA_NOT_READY`
 * ({@see \Whappy\Exceptions\ConflictException}): tente de novo em alguns
 * segundos. Postar e apagar exigem o scope `messages:write`.
 *
 * ```php
 * $status = $whappy->status->text('Promoção até sexta!', background: '#25D366');
 * $whappy->status->delete($status->wid);
 * ```
 */
final class Status extends Resource
{
    /**
     * Status de texto (até 700 caracteres, texto branco). `POST /status/text`
     *
     * @param string|null $background Cor de fundo `#RRGGBB` (default da API: `#128C7E`).
     */
    public function text(string $text, ?string $background = null): StatusPosted
    {
        return $this->post('text', ['text' => $text, 'background' => $background]);
    }

    /** Status de imagem. `POST /status/image` */
    public function image(string $image, ?string $caption = null): StatusPosted
    {
        return $this->post('image', ['image' => $image, 'caption' => $caption]);
    }

    /** Status de vídeo. `POST /status/video` */
    public function video(string $video, ?string $caption = null): StatusPosted
    {
        return $this->post('video', ['video' => $video, 'caption' => $caption]);
    }

    /** Status de voz (OGG/Opus, sem legenda). `POST /status/voice` */
    public function voice(string $voice): StatusPosted
    {
        return $this->post('voice', ['voice' => $voice]);
    }

    /** Apaga um status para todos que o receberam. `DELETE /status/{wid}` */
    public function delete(string $wid): void
    {
        $this->call(Request::delete('/status/' . self::segment($wid), requiresInstance: true));
    }

    /** Regra de privacidade dos status e quem receberia um status agora. `GET /status/audience` */
    public function audience(): StatusAudience
    {
        return $this->fetch(Request::get('/status/audience', requiresInstance: true), StatusAudience::class, 'audience');
    }

    /** @param array<string,mixed> $fields */
    private function post(string $type, array $fields): StatusPosted
    {
        return $this->fetch(
            Request::post('/status/' . $type, self::body($fields), requiresInstance: true),
            StatusPosted::class,
            'status',
        );
    }
}
