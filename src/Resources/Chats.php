<?php

declare(strict_types=1);

namespace Whappy\Resources;

use Whappy\Enums\DisappearingDuration;
use Whappy\Enums\PresenceType;
use Whappy\Http\Request;

/**
 * `/chats/{wid}/*` — a lista de conversas da instância, como no celular.
 * Exige instância (`X-Instance-ID`) e, para mudar, o scope `chats:write`.
 *
 * `PUT` liga e `DELETE` desliga (ex.: {@see pin()} / {@see unpin()}). `$wid`
 * é o do chat (`…@s.whatsapp.net`, `…@g.us`). Ações ao vivo: com a instância
 * offline respondem 409 `INSTANCE_NOT_CONNECTED`.
 */
final class Chats extends Resource
{
    /**
     * Silencia as notificações. `PUT /chats/{wid}/mute`
     *
     * @param int|null $duration Segundos; sem valor, silencia sem prazo.
     */
    public function mute(string $wid, ?int $duration = null): void
    {
        $this->call(Request::put($this->path($wid, 'mute'), $duration !== null ? ['duration' => $duration] : null, requiresInstance: true));
    }

    /** `DELETE /chats/{wid}/mute` */
    public function unmute(string $wid): void
    {
        $this->call(Request::delete($this->path($wid, 'mute'), requiresInstance: true));
    }

    /** `PUT /chats/{wid}/pin` */
    public function pin(string $wid): void
    {
        $this->call(Request::put($this->path($wid, 'pin'), requiresInstance: true));
    }

    /** `DELETE /chats/{wid}/pin` */
    public function unpin(string $wid): void
    {
        $this->call(Request::delete($this->path($wid, 'pin'), requiresInstance: true));
    }

    /** `PUT /chats/{wid}/archive` */
    public function archive(string $wid): void
    {
        $this->call(Request::put($this->path($wid, 'archive'), requiresInstance: true));
    }

    /** `DELETE /chats/{wid}/archive` */
    public function unarchive(string $wid): void
    {
        $this->call(Request::delete($this->path($wid, 'archive'), requiresInstance: true));
    }

    /** Marca o chat como lido. `PUT /chats/{wid}/read` */
    public function markRead(string $wid): void
    {
        $this->call(Request::put($this->path($wid, 'read'), requiresInstance: true));
    }

    /** Marca o chat como não lido. `DELETE /chats/{wid}/read` */
    public function markUnread(string $wid): void
    {
        $this->call(Request::delete($this->path($wid, 'read'), requiresInstance: true));
    }

    /**
     * Apaga o chat da lista. `DELETE /chats/{wid}`
     *
     * @param bool|null $deleteMedia Apagar também a mídia baixada (padrão da API: `false`).
     */
    public function delete(string $wid, ?bool $deleteMedia = null): void
    {
        $this->call(Request::delete(
            '/chats/' . self::segment($wid),
            requiresInstance: true,
            body: $deleteMedia !== null ? ['delete_media' => $deleteMedia] : null,
        ));
    }

    /**
     * Mostra "digitando…" (`Typing`) ou "gravando áudio…" (`Recording`), ou
     * apaga o indicador (`Paused`). Para envios não é preciso: `/messages/*`
     * já simula a digitação. `POST /chats/{wid}/presence`
     *
     * @param int|null $duration Milissegundos, até 60000.
     */
    public function presence(string $wid, PresenceType $type, ?int $duration = null): void
    {
        $this->call(Request::post($this->path($wid, 'presence'), self::body([
            'type'     => $type->value,
            'duration' => $duration,
        ]), requiresInstance: true));
    }

    /**
     * Liga (`24h`, `7d`, `90d`) ou desliga (`Off`) a mensagem temporária na
     * conversa. Devolve o tempo aplicado. `PUT /chats/{wid}/disappearing`
     */
    public function disappearing(string $wid, DisappearingDuration $duration): string
    {
        $data = $this->data(Request::put($this->path($wid, 'disappearing'), ['duration' => $duration->value], requiresInstance: true));

        return (string) ($data['duration'] ?? $duration->value);
    }

    private function path(string $wid, string $action): string
    {
        return '/chats/' . self::segment($wid) . '/' . $action;
    }
}
