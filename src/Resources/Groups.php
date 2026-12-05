<?php

declare(strict_types=1);

namespace Whappy\Resources;

use Whappy\Enums\DisappearingDuration;
use Whappy\Enums\GroupPolicy;
use Whappy\Enums\GroupSetting;
use Whappy\Enums\ParticipantAction;
use Whappy\Enums\RequestAction;
use Whappy\Http\Request;
use Whappy\Models\Group;
use Whappy\Models\GroupParticipant;
use Whappy\Models\GroupRequest;

/**
 * `/groups/*` — criar e administrar grupos. Exige instância (`X-Instance-ID`)
 * e, para escrever, o scope `groups:write`.
 *
 * Ações ao vivo: a Whappy não guarda grupos. Editar, mexer em participantes,
 * aprovar pedidos ou gerar convite exige o papel certo no grupo (403
 * `GROUP_NOT_ADMIN`/`GROUP_NOT_MEMBER`). Listas de participantes aceitam até
 * 50 itens por chamada. Comunidades usam estes mesmos métodos para nome, foto,
 * configurações e participantes — passe o WID da comunidade.
 *
 * ```php
 * $group = $whappy->groups->create('Equipe', ['5511999999999', '5511888888888']);
 * $whappy->groups->participants($group->wid, ParticipantAction::Promote, ['5511999999999']);
 * ```
 */
final class Groups extends Resource
{
    /**
     * Grupos da instância. `GET /groups`
     *
     * @param bool $participants Inclui a lista de participantes de cada grupo.
     *
     * @return list<Group>
     */
    public function list(bool $participants = false): array
    {
        return $this->fetchList(
            Request::get('/groups', requiresInstance: true, query: ['participants' => $participants ? true : null]),
            Group::class,
            'groups',
        );
    }

    /**
     * Cria um grupo. `POST /groups`
     *
     * @param list<string> $participants Telefones, JIDs ou LIDs.
     */
    public function create(string $name, array $participants): Group
    {
        return $this->fetch(
            Request::post('/groups', ['name' => $name, 'participants' => array_values($participants)], requiresInstance: true),
            Group::class,
            'group',
        );
    }

    /** Um grupo. `GET /groups/{wid}` */
    public function get(string $wid, bool $participants = false): Group
    {
        return $this->fetch(
            Request::get($this->path($wid), requiresInstance: true, query: ['participants' => $participants ? true : null]),
            Group::class,
            'group',
        );
    }

    /**
     * Altera nome, tópico e/ou descrição (só os passados; ao menos um).
     * `''` em tópico ou descrição limpa o campo. `PATCH /groups/{wid}`
     */
    public function update(string $wid, ?string $name = null, ?string $topic = null, ?string $description = null): Group
    {
        return $this->fetch(Request::patch($this->path($wid), self::body([
            'name'        => $name,
            'topic'       => $topic,
            'description' => $description,
        ]), requiresInstance: true), Group::class, 'group');
    }

    /**
     * Troca a foto do grupo. Devolve o id da nova foto. `PUT /groups/{wid}/photo`
     */
    public function photo(string $wid, string $photo): string
    {
        $picture = $this->data(Request::put($this->path($wid, 'photo'), ['photo' => $photo], requiresInstance: true))['picture'] ?? [];

        return is_array($picture) ? (string) ($picture['id'] ?? '') : '';
    }

    /** Remove a foto do grupo. `DELETE /groups/{wid}/photo` */
    public function removePhoto(string $wid): void
    {
        $this->call(Request::delete($this->path($wid, 'photo'), requiresInstance: true));
    }

    /** Define quem pode fazer o quê no grupo. `PATCH /groups/{wid}/settings` */
    public function setting(string $wid, GroupSetting $setting, GroupPolicy $policy): void
    {
        $this->call(Request::patch($this->path($wid, 'settings'), [
            'setting' => $setting->value,
            'policy'  => $policy->value,
        ], requiresInstance: true));
    }

    /** Mensagens temporárias do grupo. `PATCH /groups/{wid}/ephemeral` */
    public function ephemeral(string $wid, DisappearingDuration $duration): void
    {
        $this->call(Request::patch($this->path($wid, 'ephemeral'), ['duration' => $duration->value], requiresInstance: true));
    }

    /**
     * Adiciona, remove, promove ou rebaixa participantes. Devolve os
     * participantes afetados. `POST /groups/{wid}/participants`
     *
     * @param list<string> $participants
     *
     * @return list<GroupParticipant>
     */
    public function participants(string $wid, ParticipantAction $action, array $participants): array
    {
        return $this->fetchList(Request::post($this->path($wid, 'participants'), [
            'action'       => $action->value,
            'participants' => array_values($participants),
        ], requiresInstance: true), GroupParticipant::class, 'participants');
    }

    /**
     * Pedidos de entrada pendentes. `GET /groups/{wid}/requests`
     *
     * @return list<GroupRequest>
     */
    public function requests(string $wid): array
    {
        return $this->fetchList(Request::get($this->path($wid, 'requests'), requiresInstance: true), GroupRequest::class, 'requests');
    }

    /**
     * Aprova ou rejeita pedidos de entrada. `POST /groups/{wid}/requests`
     *
     * @param list<string> $participants
     */
    public function resolveRequests(string $wid, RequestAction $action, array $participants): void
    {
        $this->call(Request::post($this->path($wid, 'requests'), [
            'action'       => $action->value,
            'participants' => array_values($participants),
        ], requiresInstance: true));
    }

    /**
     * Link de convite do grupo. `GET /groups/{wid}/invite`
     *
     * @param bool $refresh Revoga o link atual e gera outro.
     */
    public function invite(string $wid, bool $refresh = false): string
    {
        $data = $this->data(Request::get($this->path($wid, 'invite'), requiresInstance: true, query: ['refresh' => $refresh ? true : null]));

        return (string) ($data['link'] ?? '');
    }

    /** Sai do grupo. `DELETE /groups/{wid}/membership` */
    public function leave(string $wid): Group
    {
        return $this->fetch(Request::delete($this->path($wid, 'membership'), requiresInstance: true), Group::class, 'group');
    }

    /**
     * Dados do grupo de um convite, sem entrar. Convite inválido: 404
     * `GROUP_INVITE_INVALID`; revogado: 410 `GROUP_INVITE_REVOKED`.
     * `GET /groups/invites/{code}`
     */
    public function inviteInfo(string $code): Group
    {
        return $this->fetch(Request::get('/groups/invites/' . self::segment($code), requiresInstance: true), Group::class, 'group');
    }

    /** Entra no grupo pelo código do convite. `POST /groups/invites/{code}` */
    public function join(string $code): Group
    {
        return $this->fetch(Request::post('/groups/invites/' . self::segment($code), requiresInstance: true), Group::class, 'group');
    }

    private function path(string $wid, ?string $action = null): string
    {
        return '/groups/' . self::segment($wid) . ($action !== null ? '/' . $action : '');
    }
}
