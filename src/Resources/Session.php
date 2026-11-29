<?php

declare(strict_types=1);

namespace Whappy\Resources;

use Whappy\Http\Request;
use Whappy\Models\Health;
use Whappy\Models\Ping;

/**
 * Ações ao vivo sobre a sessão da instância (`/connect`, `/disconnect`,
 * `/unpair`, `/health`, `/ping`). Todas exigem instância (`X-Instance-ID`).
 */
final class Session extends Resource
{
    /** Conecta a instância (já pareada). Confirme o estado com {@see health()}. `POST /connect` */
    public function connect(): void
    {
        $this->call(Request::post('/connect', requiresInstance: true));
    }

    /** Desconecta a instância, mantendo o pareamento. `DELETE /disconnect` */
    public function disconnect(): void
    {
        $this->call(Request::delete('/disconnect', requiresInstance: true));
    }

    /** Desloga o WhatsApp da instância (desfaz o pareamento). `DELETE /unpair` */
    public function unpair(): void
    {
        $this->call(Request::delete('/unpair', requiresInstance: true));
    }

    /** Saúde consolidada da instância. `GET /health` */
    public function health(): Health
    {
        return $this->fetch(Request::get('/health', requiresInstance: true), Health::class, 'health');
    }

    /** Checagem rápida de conexão. `GET /ping` */
    public function ping(): Ping
    {
        return $this->fetch(Request::get('/ping', requiresInstance: true), Ping::class, 'ping');
    }
}
