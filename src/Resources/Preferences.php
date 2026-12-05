<?php

declare(strict_types=1);

namespace Whappy\Resources;

use Whappy\Http\Request;
use Whappy\Models\Preferences as PreferencesModel;

/**
 * `/preferences` — ler e mudar as preferências de uma instância já pareada,
 * sem parear de novo. Exige instância (`X-Instance-ID`).
 *
 * Só mexem no que está guardado, sem falar com o WhatsApp: funcionam com a
 * instância desconectada. Mudar exige o scope `session:write`.
 *
 * ```php
 * $whappy->preferences->update(new Preferences(callsReject: true, readStatus: ReadMode::Off));
 * ```
 */
final class Preferences extends Resource
{
    /** Preferências atuais. `GET /preferences` */
    public function get(): PreferencesModel
    {
        return $this->fetch(Request::get('/preferences', requiresInstance: true), PreferencesModel::class, 'preferences');
    }

    /**
     * Muda só os campos definidos em `$changes` e devolve as preferências
     * completas depois da mudança. `PATCH /preferences`
     */
    public function update(PreferencesModel $changes): PreferencesModel
    {
        return $this->fetch(
            Request::patch('/preferences', $changes->toArray(), requiresInstance: true),
            PreferencesModel::class,
            'preferences',
        );
    }
}
