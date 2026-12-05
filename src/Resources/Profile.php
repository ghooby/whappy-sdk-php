<?php

declare(strict_types=1);

namespace Whappy\Resources;

use Whappy\Enums\DisappearingDuration;
use Whappy\Enums\PrivacySetting;
use Whappy\Http\Request;
use Whappy\Models\BusinessProfile;
use Whappy\Models\PrivacySettings;
use Whappy\Models\Profile as ProfileModel;

/**
 * `/profile/*` e `/contacts/{wid}/profile|business` — ler e editar perfis.
 * Exige instância (`X-Instance-ID`). Ações ao vivo, sem fila.
 *
 * Ler não exige scope; mudar nome, recado, foto, privacidade e o tempo
 * padrão de mensagem temporária exige `profile:write`.
 *
 * ```php
 * $whappy->profile->update(about: 'Atendimento das 9h às 18h');
 * $whappy->profile->updatePrivacy(lastSeen: PrivacySetting::None, groupAdd: PrivacySetting::Contacts);
 * ```
 */
final class Profile extends Resource
{
    /** Perfil do número da instância. `GET /profile` */
    public function get(): ProfileModel
    {
        return $this->fetch(Request::get('/profile', requiresInstance: true), ProfileModel::class, 'profile');
    }

    /**
     * Muda nome e/ou recado; só os campos passados mudam. `about: ''` limpa o
     * recado; `name` não pode ficar vazio. `PATCH /profile`
     */
    public function update(?string $name = null, ?string $about = null): void
    {
        $this->call(Request::patch('/profile', self::body(['name' => $name, 'about' => $about]), requiresInstance: true));
    }

    /**
     * Troca a foto do perfil. Devolve o id da nova foto. `PUT /profile/photo`
     *
     * @param string $photo Imagem em base64, JPEG ou PNG entre 192 e 640 px de lado.
     */
    public function photo(string $photo): string
    {
        $picture = $this->data(Request::put('/profile/photo', ['photo' => $photo], requiresInstance: true))['picture'] ?? [];

        return is_array($picture) ? (string) ($picture['id'] ?? '') : '';
    }

    /** Quem vê o quê no número. `GET /profile/privacy` */
    public function privacy(): PrivacySettings
    {
        return $this->fetch(Request::get('/profile/privacy', requiresInstance: true), PrivacySettings::class, 'privacy');
    }

    /**
     * Muda uma ou mais configurações de privacidade (só as passadas) e devolve
     * todas depois da mudança. O WhatsApp aplica uma por vez; se uma falhar,
     * as anteriores já valeram. Valores aceitos por campo: {@see PrivacySetting}.
     * `PATCH /profile/privacy`
     */
    public function updatePrivacy(
        ?PrivacySetting $lastSeen = null,
        ?PrivacySetting $online = null,
        ?PrivacySetting $profile = null,
        ?PrivacySetting $status = null,
        ?PrivacySetting $groupAdd = null,
        ?PrivacySetting $readReceipts = null,
        ?PrivacySetting $callAdd = null,
    ): PrivacySettings {
        return $this->fetch(Request::patch('/profile/privacy', self::body([
            'last_seen'     => $lastSeen?->value,
            'online'        => $online?->value,
            'profile'       => $profile?->value,
            'status'        => $status?->value,
            'group_add'     => $groupAdd?->value,
            'read_receipts' => $readReceipts?->value,
            'call_add'      => $callAdd?->value,
        ]), requiresInstance: true), PrivacySettings::class, 'privacy');
    }

    /**
     * Tempo com que conversas NOVAS já começam temporárias (não muda as que
     * existem — para essas, `chats->disappearing()`). Devolve o tempo aplicado.
     * `PUT /profile/disappearing`
     */
    public function disappearing(DisappearingDuration $duration): string
    {
        $data = $this->data(Request::put('/profile/disappearing', ['duration' => $duration->value], requiresInstance: true));

        return (string) ($data['duration'] ?? $duration->value);
    }

    /** Perfil de um contato. `GET /contacts/{wid}/profile` */
    public function contact(string $wid): ProfileModel
    {
        return $this->fetch(
            Request::get('/contacts/' . self::segment($wid) . '/profile', requiresInstance: true),
            ProfileModel::class,
            'profile',
        );
    }

    /** Perfil comercial de um contato (endereço, e-mail, categorias, horários). `GET /contacts/{wid}/business` */
    public function business(string $wid): BusinessProfile
    {
        return $this->fetch(
            Request::get('/contacts/' . self::segment($wid) . '/business', requiresInstance: true),
            BusinessProfile::class,
            'business',
        );
    }
}
