<?php

declare(strict_types=1);

namespace Whappy\Resources;

use Whappy\Http\Request;
use Whappy\Models\File;

/**
 * `/media/download` — baixar a mídia de uma mensagem recebida. Exige
 * instância (`X-Instance-ID`).
 *
 * O evento de webhook traz os dados do arquivo, não o arquivo. Mande os seis
 * campos exatamente como chegaram no evento; a resposta é o arquivo já salvo
 * no storage da Whappy. Mídia apagada dos servidores do WhatsApp responde 410
 * `MEDIA_EXPIRED` ({@see \Whappy\Exceptions\GoneException}).
 */
final class Media extends Resource
{
    /** `POST /media/download` */
    public function download(
        string $mime,
        string $extension,
        string $sha256,
        string $sha256Enc,
        string $directPath,
        string $mediaKey,
    ): File {
        return $this->fetch(Request::post('/media/download', [
            'mime'        => $mime,
            'extension'   => $extension,
            'sha256'      => $sha256,
            'sha256_enc'  => $sha256Enc,
            'direct_path' => $directPath,
            'media_key'   => $mediaKey,
        ], requiresInstance: true), File::class, 'file');
    }
}
