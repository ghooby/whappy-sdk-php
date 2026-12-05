<?php

declare(strict_types=1);

namespace Whappy\Resources;

use Whappy\Http\Request;
use Whappy\Models\CommunityLinkResult;
use Whappy\Models\Group;
use Whappy\Models\Person;

/**
 * `/communities/*` — o que é exclusivo de comunidade: criar, vincular e
 * desvincular grupos e ver participantes. Exige instância (`X-Instance-ID`)
 * e, para escrever, o scope `groups:write`.
 *
 * Nome, foto, configurações e participantes da própria comunidade ficam em
 * `groups` (passe o WID da comunidade).
 */
final class Communities extends Resource
{
    /** Cria uma comunidade. `POST /communities` */
    public function create(string $name): Group
    {
        return $this->fetch(Request::post('/communities', ['name' => $name], requiresInstance: true), Group::class, 'community');
    }

    /**
     * Vincula grupos à comunidade. Não é tudo ou nada: veja `failed`.
     * `POST /communities/{wid}/groups`
     *
     * @param list<string> $groups WIDs dos grupos.
     */
    public function link(string $wid, array $groups): CommunityLinkResult
    {
        return $this->fetch(
            Request::post($this->path($wid, 'groups'), ['groups' => array_values($groups)], requiresInstance: true),
            CommunityLinkResult::class,
        );
    }

    /**
     * Desvincula grupos da comunidade. `DELETE /communities/{wid}/groups`
     *
     * @param list<string> $groups WIDs dos grupos.
     */
    public function unlink(string $wid, array $groups): CommunityLinkResult
    {
        return $this->fetch(
            Request::delete($this->path($wid, 'groups'), requiresInstance: true, body: ['groups' => array_values($groups)]),
            CommunityLinkResult::class,
        );
    }

    /**
     * Participantes da comunidade. `GET /communities/{wid}/participants`
     *
     * @return list<Person>
     */
    public function participants(string $wid): array
    {
        return $this->fetchList(Request::get($this->path($wid, 'participants'), requiresInstance: true), Person::class, 'participants');
    }

    private function path(string $wid, string $action): string
    {
        return '/communities/' . self::segment($wid) . '/' . $action;
    }
}
