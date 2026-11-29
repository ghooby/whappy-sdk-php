<?php

declare(strict_types=1);

namespace Whappy\Resources;

use Whappy\Http\Request;
use Whappy\Models\Pairing as PairingResult;
use Whappy\Models\Qr;

/**
 * `/pairing/*` — criar uma instância e pareá-la com um WhatsApp.
 *
 * `scan` e `code` criam a instância, então NÃO exigem `X-Instance-ID`. `qr`
 * opera sobre uma instância existente e exige.
 *
 * ```php
 * $pairing = $whappy->pairing->scan('Atendimento');
 * $qr      = $whappy->withInstance($pairing->instance->id)->pairing->qr();
 * ```
 */
final class Pairing extends Resource
{
    /**
     * Inicia pareamento por QR. O QR chega de forma assíncrona: busque com
     * {@see qr()}. `POST /pairing/scan`
     *
     * @param string|null $name Nome de identificação da conexão (default da API: "Nova instância").
     */
    public function scan(?string $name = null): PairingResult
    {
        return $this->fetch(Request::post('/pairing/scan', self::body(['name' => $name])), PairingResult::class);
    }

    /**
     * Inicia pareamento por código: `->code` é o código a digitar no celular.
     * `POST /pairing/code`
     *
     * @param string $phone Telefone em formato internacional (E.164), ex.: `5511999999999`.
     */
    public function code(string $phone, ?string $name = null): PairingResult
    {
        return $this->fetch(
            Request::post('/pairing/code', self::body(['phone' => $phone, 'name' => $name])),
            PairingResult::class,
        );
    }

    /** QR atual da instância. Exige instância. `GET /pairing/qr` */
    public function qr(): Qr
    {
        return $this->fetch(Request::get('/pairing/qr', requiresInstance: true), Qr::class, 'qr');
    }
}
