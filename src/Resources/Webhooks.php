<?php

declare(strict_types=1);

namespace Whappy\Resources;

use Whappy\Enums\EventTopic;
use Whappy\Enums\WebhookType;
use Whappy\Http\Request;
use Whappy\Models\Delivery;
use Whappy\Models\EventReference;
use Whappy\Models\Page;
use Whappy\Models\Webhook;

/**
 * `/webhooks/*` — cadastrar webhooks e acompanhar entregas pela API Key, como
 * o painel faz.
 *
 * Webhook é da organização, não de uma instância: estas rotas NÃO exigem
 * `X-Instance-ID`. Ler exige o scope `webhooks:read`; criar, editar, apagar,
 * reenviar e trocar o secret exigem `webhooks:write` (um não libera o outro).
 * Toda resposta com webhook traz o `secret` (`whsec_…`) para validar as
 * entregas (veja {@see \Whappy\Webhooks\WebhookHandler}).
 *
 * `$events` aceita topics do catálogo ({@see EventTopic}) e curingas em
 * string (`group:*`, `group:new/*`, `*`).
 *
 * ```php
 * $webhook = $whappy->webhooks->create('Minha integração', 'https://exemplo.com/whappy', ['contact:new/*', EventTopic::WhappyMessageFailed]);
 * $webhook->secret; // whsec_…
 * ```
 */
final class Webhooks extends Resource
{
    /**
     * Webhooks da organização. `GET /webhooks`
     *
     * @return Page<Webhook>
     */
    public function list(?int $page = null, ?int $limit = null): Page
    {
        return $this->fetchPage(Request::get('/webhooks', query: ['page' => $page, 'limit' => $limit]), Webhook::class);
    }

    /**
     * Cadastra um webhook. `POST /webhooks`
     *
     * @param string                   $url       URL pública https (endereços internos são recusados).
     * @param list<EventTopic|string>  $events
     * @param bool|null                $enabled   Padrão da API: `true`.
     * @param WebhookType|null         $type      Padrão da API: `Global`.
     * @param list<string>             $instances IDs `ins_…`; obrigatório quando `$type` é `Scoped`.
     */
    public function create(
        string $name,
        string $url,
        array $events,
        ?bool $enabled = null,
        ?WebhookType $type = null,
        array $instances = [],
    ): Webhook {
        return $this->fetch(Request::post('/webhooks', self::body([
            'name'      => $name,
            'url'       => $url,
            'events'    => self::events($events),
            'enabled'   => $enabled,
            'type'      => $type?->value,
            'instances' => array_values($instances),
        ])), Webhook::class);
    }

    /** Um webhook. `GET /webhooks/{id}` */
    public function get(string $id): Webhook
    {
        return $this->fetch(Request::get($this->path($id)), Webhook::class);
    }

    /**
     * Muda só os campos passados. Para pausar sem apagar: `enabled: false`.
     * `PATCH /webhooks/{id}`
     *
     * @param list<EventTopic|string>|null $events
     * @param list<string>|null            $instances
     */
    public function update(
        string $id,
        ?string $name = null,
        ?string $url = null,
        ?array $events = null,
        ?bool $enabled = null,
        ?WebhookType $type = null,
        ?array $instances = null,
    ): Webhook {
        $body = array_filter([
            'name'      => $name,
            'url'       => $url,
            'events'    => $events !== null ? self::events($events) : null,
            'enabled'   => $enabled,
            'type'      => $type?->value,
            'instances' => $instances !== null ? array_values($instances) : null,
        ], static fn(mixed $value): bool => $value !== null);

        return $this->fetch(Request::patch($this->path($id), $body), Webhook::class);
    }

    /** Apaga o webhook. `DELETE /webhooks/{id}` */
    public function delete(string $id): void
    {
        $this->call(Request::delete($this->path($id)));
    }

    /**
     * Tentativas de entrega, com o status que seu servidor respondeu.
     * `GET /webhooks/{id}/deliveries`
     *
     * @return Page<Delivery>
     */
    public function deliveries(string $id, ?int $page = null, ?int $limit = null): Page
    {
        return $this->fetchPage(
            Request::get($this->path($id, 'deliveries'), query: ['page' => $page, 'limit' => $limit]),
            Delivery::class,
        );
    }

    /**
     * Reenvia eventos (ids de `Delivery::$event`): cada um ganha uma entrega
     * nova, marcada como `manual`. `POST /webhooks/{id}/resend`
     *
     * @param list<string> $events IDs dos eventos.
     *
     * @return list<EventReference>
     */
    public function resend(string $id, array $events): array
    {
        $data = $this->client->send(Request::post($this->path($id, 'resend'), ['events' => array_values($events)]))->json()['data'] ?? [];

        $items = [];

        foreach (is_array($data) ? $data : [] as $item) {
            if (is_array($item)) {
                /** @var array<string,mixed> $item */
                $items[] = EventReference::fromArray($item);
            }
        }

        return $items;
    }

    /**
     * Gera um secret novo; o antigo para de valer na hora (inclusive para
     * novas tentativas de entregas antigas). `POST /webhooks/{id}/secret`
     */
    public function rotateSecret(string $id): Webhook
    {
        return $this->fetch(Request::post($this->path($id, 'secret')), Webhook::class);
    }

    /**
     * @param list<EventTopic|string> $events
     *
     * @return list<string>
     */
    private static function events(array $events): array
    {
        return array_values(array_map(
            static fn(EventTopic|string $event): string => $event instanceof EventTopic ? $event->value : $event,
            $events,
        ));
    }

    private function path(string $id, ?string $action = null): string
    {
        return '/webhooks/' . self::segment($id) . ($action !== null ? '/' . $action : '');
    }
}
