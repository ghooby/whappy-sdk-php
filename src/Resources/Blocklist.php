<?php

declare(strict_types=1);

namespace Whappy\Resources;

use Whappy\Http\Request;

/**
 * `/blocklist` — lista de bloqueados da instância. Exige instância
 * (`X-Instance-ID`). Ações ao vivo, sem fila.
 *
 * Todos os métodos devolvem a lista inteira atualizada (WIDs). Listar não
 * exige scope; bloquear e desbloquear exigem `profile:write`.
 */
final class Blocklist extends Resource
{
    /**
     * WIDs bloqueados. `GET /blocklist`
     *
     * @return list<string>
     */
    public function list(): array
    {
        return $this->strings(Request::get('/blocklist', requiresInstance: true), 'blocked');
    }

    /**
     * Bloqueia um contato (WID ou telefone). `PUT /blocklist/{wid}`
     *
     * @return list<string>
     */
    public function block(string $wid): array
    {
        return $this->strings(Request::put('/blocklist/' . self::segment($wid), requiresInstance: true), 'blocked');
    }

    /**
     * Desbloqueia um contato (WID ou telefone). `DELETE /blocklist/{wid}`
     *
     * @return list<string>
     */
    public function unblock(string $wid): array
    {
        return $this->strings(Request::delete('/blocklist/' . self::segment($wid), requiresInstance: true), 'blocked');
    }
}
