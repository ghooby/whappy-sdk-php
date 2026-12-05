<?php

declare(strict_types=1);

namespace Whappy\Resources;

use Whappy\Http\Request;
use Whappy\Models\Picture;

/**
 * `/pictures/{wid}` — foto de perfil de contato, grupo ou comunidade, uma por
 * vez. Exige instância (`X-Instance-ID`).
 *
 * Sem foto: 404 `NO_PROFILE_PICTURE`. Foto escondida pela privacidade: 403
 * `HIDDEN_PROFILE_PICTURE`.
 */
final class Pictures extends Resource
{
    /**
     * URL da foto (do CDN do WhatsApp, expira logo). `GET /pictures/{wid}`
     *
     * @param bool $preview   Miniatura, bem menor (boa para listagens).
     * @param bool $community Obrigatório quando o WID é de uma comunidade.
     */
    public function get(string $wid, bool $preview = false, bool $community = false): Picture
    {
        return $this->fetch(Request::get('/pictures/' . self::segment($wid), requiresInstance: true, query: [
            'preview'   => $preview ? true : null,
            'community' => $community ? true : null,
        ]), Picture::class, 'picture');
    }
}
