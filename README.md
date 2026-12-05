# whappy-php

SDK PHP oficial da API pública do [Whappy](https://whappy.dev), a API de WhatsApp.

- Cobre as 87 rotas do OpenAPI ([docs.whappy.dev](https://docs.whappy.dev)): mensagens (envio, consulta e ações), status, pareamento, sessão e preferências, perfil e privacidade, bloqueio, contatos, fotos, mídia, chats, grupos, comunidades e gerenciamento de webhooks.
- Respostas viram models `readonly` tipados, e os valores fixos do OpenAPI viram enums.
- Erros saem como exceções tipadas por status, com o AppCode (`INSTANCE_NOT_FOUND`, …) em `errorCode`.
- A verificação de assinatura de webhook segue byte a byte o algoritmo com que o Whappy assina as entregas.
- O núcleo não depende do Guzzle, que fica isolado num único arquivo. O SDK foi desenhado para ser portado para TypeScript e Go.

Requer PHP 8.3+.

## Instalação

```bash
composer require whappy/whappy-php
```

## Início rápido

```php
use Whappy\Whappy;

$whappy = new Whappy('sua-api-key', instanceId: 'ins_01j9x8k2m3n4p5q6r7s8t9v0w1');

$message = $whappy->messages->text('5511999999999', 'Olá!');

echo $message->id;            // msg_…
echo $message->status->value; // queued
```

O envio é **assíncrono**. O que volta é o registro recém-criado (`queued`, ou `pending` se a mídia ainda está sendo processada), não a confirmação de entrega. O resultado real (`sent`, `delivered`, `failed`) chega depois por webhook.

## Configuração

```php
use Whappy\Config;
use Whappy\Whappy;

// Atalho: API Key + instância
$whappy = new Whappy('sua-api-key', instanceId: 'ins_…');

// Opções nomeadas
$whappy = Whappy::make('sua-api-key', [
    'instance_id'     => 'ins_…',
    'base_url'        => 'https://api.whappy.dev/v1', // default
    'timeout'         => 30.0,
    'connect_timeout' => 10.0,
    'max_retries'     => 2,
    'headers'         => ['X-Trace-Id' => 'abc'],
]);

// Config completo
$whappy = new Whappy(new Config(apiKey: 'sua-api-key', instanceId: 'ins_…'));
```

### Instâncias (`X-Instance-ID`)

Cada número de WhatsApp conectado é uma **instância** (`ins_…`). Quase todas as rotas exigem a instância no header `X-Instance-ID`. As exceções são `pairing->scan()` e `pairing->code()`, que criam a instância, e todo `webhooks->*`, porque webhook é da organização. Se a rota exige instância e ela não estiver configurada, o SDK lança `MissingInstanceException` antes de qualquer requisição.

O cliente é imutável. `withInstance()` devolve outro cliente, reaproveitando a API Key e o transporte:

```php
$vendas  = $whappy->withInstance('ins_vendas');
$suporte = $whappy->withInstance('ins_suporte');

$vendas->messages->text('5511999999999', 'Oi, aqui é do comercial!');
```

### Retry automático

O SDK tenta de novo até `max_retries` vezes, respeitando o `Retry-After`:

- **429:** em qualquer método. O throttle rejeita antes de processar, então reenviar não duplica nada.
- **5xx:** só em `GET`. Um `POST /messages/*` que deu 5xx pode já ter registrado a mensagem, e reenviar arriscaria mandar duas vezes. Nesses casos a exceção chega até você.

### Scopes

Cada API Key carrega scopes. Sem o scope, a API responde `403` (`MISSING_SCOPE`), que vira `PermissionException`.

| Scope | Libera |
|---|---|
| `messages:read` | `messages->list()` e `messages->get()` |
| `messages:write` | os demais `messages->*`, `status->text/image/video/voice/delete` e `files->upload/create/process/keep/delete` |
| `profile:write` | `profile->update/photo/updatePrivacy/disappearing` e `blocklist->block/unblock` |
| `session:write` | `pairing->*`, `session->connect/disconnect/unpair` e `preferences->update` |
| `groups:write` | escrita em `groups->*` e `communities->*` |
| `chats:write` | todo `chats->*` |
| `webhooks:read` | `webhooks->list/get/deliveries` |
| `webhooks:write` | `webhooks->create/update/delete/resend/rotateSecret` |

As outras leituras (sessão, perfis, bloqueados, grupos, contatos, fotos, público dos status, arquivos) funcionam com qualquer API Key válida.

## Mensagens: `$whappy->messages`

`$to` aceita telefone (`5511999999999`), JID (`…@s.whatsapp.net`, `…@g.us`) ou LID. Os campos de mídia aceitam `file_id` (`fil_…`), URL http(s) ou base64.

| Método | Rota | Parâmetros opcionais |
|---|---|---|
| `text($to, $text)` | `POST /messages/text` | `mentioned`, `options` |
| `image($to, $image)` | `POST /messages/image` | `caption`, `viewOnce`, `cache`, `mentioned`, `options` |
| `video($to, $video)` | `POST /messages/video` | `caption`, `viewOnce`, `cache`, `mentioned`, `options` |
| `audio($to, $audio)` | `POST /messages/audio` | `cache`, `options` |
| `voice($to, $voice)` | `POST /messages/voice` | `viewOnce`, `cache`, `options` |
| `document($to, $document)` | `POST /messages/document` | `caption`, `cache`, `mentioned`, `options` |
| `sticker($to, $sticker)` | `POST /messages/sticker` | `cache`, `options` |
| `location($to, $lat, $lng)` | `POST /messages/location` | `name`, `address`, `options` |
| `contact($to, $name, $phone)` | `POST /messages/contact` | `options` |
| `reaction($to, $message, $emoji)` | `POST /messages/reaction` | `sender` (`''` em `$emoji` remove a reação) |

Todos devolvem `Whappy\Models\Message`.

```php
use Whappy\Models\Quote;
use Whappy\Models\SendOptions;

$whappy->messages->image('5511999999999', 'https://exemplo.com/foto.jpg', caption: 'Olha só', viewOnce: true);

// Menção em grupo + resposta (quote) + tempo de "digitando…"
$whappy->messages->text(
    '120363000000000000@g.us',
    'Combinado, @5511888888888!',
    mentioned: ['5511888888888'],
    options: new SendOptions(
        delay: 0,         // ms antes de começar a digitar (sem valor: sorteado entre 0 e 5000)
        composing: 2000,  // ms mostrando "digitando…" (mínimo 1000; sem valor: calculado pelo tamanho)
        quoted: new Quote($anterior->wid, participant: '5511777777777@s.whatsapp.net'),
    ),
);
```

`SendOptions` reúne o que vale para todo envio (menos `reaction`): `delay`, `composing`, `quoted` e `forwarded`. Os campos específicos de cada tipo são parâmetros nomeados do próprio método.

```php
// Mencionar todo mundo do grupo (não precisa de @ no texto) e marcar como encaminhada
$whappy->messages->text('120363000000000000@g.us', 'Reunião em 10 minutos!', mentioned: ['*']);
$whappy->messages->text('5511999999999', 'Olha o que o fornecedor mandou', options: new SendOptions(forwarded: true));
```

`'*'` em `mentioned` vale nos envios com texto ou legenda (`text`, `image`, `video`, `document`) e só em grupo. A sua própria conexão fica de fora.

### Consultar e agir sobre mensagens

| Método | Rota | Retorno |
|---|---|---|
| `list(status:, type:, context:, start:, end:, search:, sort:, page:, limit:)` | `GET /messages` | `Page<Message>` |
| `get($id)` | `GET /messages/{id}` | `Message` |
| `edit($chat, $wid, $text)` | `PATCH /messages` | `void` |
| `delete($chat, $wid)` | `DELETE /messages` | `void` (apaga para todos) |
| `read($chat, $wids, sender:)` | `POST /messages/read` | `void` (até 50 por chamada) |
| `star($chat, $wid, starred: true, sender:)` | `POST /messages/star` | `bool` |
| `pin($chat, $wid, pinned: true, duration:, sender:)` | `POST /messages/pin` | `Models\MessagePin` |

`edit`, `delete`, `read`, `star` e `pin` falam com o WhatsApp na hora, sem fila. A mensagem é identificada por `chat` + `wid`, então funcionam também com mensagens recebidas ou enviadas pelo celular. Em grupo, `sender` (o autor) é obrigatório. Com a instância offline, a API responde `409` e o SDK lança `ConflictException`.

```php
use Whappy\Enums\MessageStatus;
use Whappy\Enums\PinDuration;

$page = $whappy->messages->list(status: [MessageStatus::Failed, MessageStatus::Canceled], start: '2026-08-01', limit: 50);

foreach ($page->items as $message) { /* … */ }
$page->meta->total;
$page->hasMore(); // então peça page: $page->meta->currentPage + 1

$whappy->messages->pin('120363000000000000@g.us', $message->wid, duration: PinDuration::Day, sender: 'self');
```

## Status: `$whappy->status`

Status (stories) do número. A postagem é ao vivo, não passa pela fila e não aparece em `messages->list()`. A mídia pode ser um `file_id` já processado ou uma URL http(s) pública (base64 não é aceito).

| Método | Rota | Retorno |
|---|---|---|
| `text($text, background:)` | `POST /status/text` | `Models\StatusPosted` |
| `image($image, caption:)` | `POST /status/image` | `Models\StatusPosted` |
| `video($video, caption:)` | `POST /status/video` | `Models\StatusPosted` |
| `voice($voice)` | `POST /status/voice` | `Models\StatusPosted` |
| `delete($wid)` | `DELETE /status/{wid}` | `void` |
| `audience()` | `GET /status/audience` | `Models\StatusAudience` |

```php
$status = $whappy->status->text('Promoção até sexta!', background: '#25D366');
$whappy->status->delete($status->wid);
```

## Pareamento: `$whappy->pairing`

`scan()` e `code()` **criam** a instância, por isso não precisam de `X-Instance-ID`.

```php
// Por QR: o QR chega assíncrono, então busque em seguida
$pairing  = $whappy->pairing->scan('Atendimento');   // Models\Pairing
$instance = $whappy->withInstance($pairing->instance->id);
$qr       = $instance->pairing->qr();                 // Models\Qr
echo $qr->code; // https://wa.me/settings/linked_devices#… → gere o QR com a lib que preferir

// Por código (digitado no celular em Aparelhos conectados)
$pairing = $whappy->pairing->code('5514996123456', 'Suporte');
echo $pairing->code; // 1XSK-QX5X
```

O WhatsApp gira o QR periodicamente. Chame `qr()` de novo para pegar o mais recente.

`scan()` e `code()` aceitam também as preferências iniciais da instância:

```php
use Whappy\Enums\DownloadMode;
use Whappy\Models\Preferences;

$whappy->pairing->scan('Atendimento', new Preferences(history: true, downloadMode: DownloadMode::Async));
```

## Sessão: `$whappy->session`

| Método | Rota | Retorno |
|---|---|---|
| `connect()` | `POST /connect` | `void` |
| `disconnect()` | `DELETE /disconnect` | `void` (mantém o pareamento) |
| `unpair()` | `DELETE /unpair` | `void` (desloga o WhatsApp) |
| `health()` | `GET /health` | `Models\Health` |
| `ping()` | `GET /ping` | `Models\Ping` |

```php
use Whappy\Enums\HealthState;

$health = $whappy->session->health();

$health->state;                 // HealthState::Ready, Syncing, Unstable, Disconnected, Unpaired, Banned
$health->isReady();             // true quando pode enviar
$health->can->send;
$health->connection->connected;
$health->sync->historyBlobsPending;
$health->session?->uptime;      // null fora de um episódio de conexão
$health->instance->status;      // InstanceStatus::Connected

$whappy->session->ping()->isConnected; // bool
```

## Preferências: `$whappy->preferences`

| Método | Rota | Retorno |
|---|---|---|
| `get()` | `GET /preferences` | `Models\Preferences` |
| `update(Preferences $changes)` | `PATCH /preferences` | `Models\Preferences` (completas, depois da mudança) |

Só os campos não nulos de `$changes` vão no corpo, e só eles mudam. As preferências ficam guardadas na Whappy, então dá para mudar com a instância desconectada.

```php
use Whappy\Enums\ReadMode;
use Whappy\Models\Preferences;

$whappy->preferences->update(new Preferences(callsReject: true, callsMessage: 'Não atendemos ligações.', readStatus: ReadMode::Off));
```

## Perfil: `$whappy->profile`

| Método | Rota | Retorno |
|---|---|---|
| `get()` | `GET /profile` | `Models\Profile` |
| `update(name:, about:)` | `PATCH /profile` | `void` |
| `photo($base64)` | `PUT /profile/photo` | `string` (id da foto) |
| `privacy()` | `GET /profile/privacy` | `Models\PrivacySettings` |
| `updatePrivacy(lastSeen:, online:, profile:, status:, groupAdd:, readReceipts:, callAdd:)` | `PATCH /profile/privacy` | `Models\PrivacySettings` |
| `disappearing(DisappearingDuration $d)` | `PUT /profile/disappearing` | `string` |
| `contact($wid)` | `GET /contacts/{wid}/profile` | `Models\Profile` |
| `business($wid)` | `GET /contacts/{wid}/business` | `Models\BusinessProfile` |

```php
use Whappy\Enums\PrivacySetting;

$whappy->profile->update(about: 'Atendimento das 9h às 18h');
$whappy->profile->updatePrivacy(lastSeen: PrivacySetting::None, groupAdd: PrivacySetting::Contacts);
```

## Bloqueio: `$whappy->blocklist`

`list()` (`GET /blocklist`), `block($wid)` (`PUT /blocklist/{wid}`) e `unblock($wid)` (`DELETE /blocklist/{wid}`). Os três devolvem a lista inteira de WIDs bloqueados (`list<string>`).

## Contatos: `$whappy->contacts`

| Método | Rota | Retorno |
|---|---|---|
| `list()` | `GET /contacts` | `list<Models\Contact>` |
| `get($wid)` | `GET /contacts/{wid}` | `Models\Contact` |
| `check($phones)` | `POST /contacts/check` | `list<Models\PhoneStatus>` (até 50 por chamada) |

```php
foreach ($whappy->contacts->list() as $contact) {
    echo $contact->displayName(); // name, depois notify, depois phone
}
```

## Arquivos: `$whappy->files`

Suba o arquivo uma vez e mande o `id` (`fil_…`) no lugar da URL nos envios, em vez de reenviar os bytes. Arquivo é da organização: não precisa de instância.

```php
use Whappy\Enums\UploadType;

// calcula tamanho e SHA-256, reserva, manda os bytes pra URL assinada e processa
$file = $whappy->files->upload(file_get_contents('catalogo.jpg'), 'catalogo.jpg', UploadType::Image, 'image/jpeg');

$whappy->messages->image('5514996123456', $file->id);

// figurinha e nota de voz: suba imagem/áudio e processe com o preset; o id da variante vai no envio
$voice = $whappy->files->upload($bytes, 'oi.ogg', UploadType::Audio, 'audio/ogg', preset: 'chat-voice');
$whappy->files->get($voice->id)->variants[0]->id; // quando o status for Ready

$whappy->files->keep('fil_…'); // mídia baixada de mensagem recebida deixa de expirar
```

`upload()` devolve o arquivo com status `Processing` ou `Ready`. Mandar um `id` que ainda está processando funciona: o envio espera o processamento. Também há `list()`, `create()` (só reservar), `process()` e `delete()`.

## Fotos e mídia: `$whappy->pictures`, `$whappy->media`

```php
// GET /pictures/{wid}. A URL é do CDN do WhatsApp e expira logo.
$url = $whappy->pictures->get('5511999999999@s.whatsapp.net', preview: true)->url;

// POST /media/download, com os seis campos exatamente como vieram no evento do webhook
$file = $whappy->media->download($m['mime'], $m['extension'], $m['sha256'], $m['sha256_enc'], $m['direct_path'], $m['media_key']);
$file->url; // arquivo salvo no storage da Whappy
```

Mídia que o WhatsApp já apagou responde `410` (`MEDIA_EXPIRED`) e vira `GoneException`.

## Chats: `$whappy->chats`

`PUT` liga e `DELETE` desliga. Cada par vira dois métodos:

| Método | Rota |
|---|---|
| `mute($wid, duration:)` / `unmute($wid)` | `PUT` / `DELETE /chats/{wid}/mute` (`duration` em segundos) |
| `pin($wid)` / `unpin($wid)` | `PUT` / `DELETE /chats/{wid}/pin` |
| `archive($wid)` / `unarchive($wid)` | `PUT` / `DELETE /chats/{wid}/archive` |
| `markRead($wid)` / `markUnread($wid)` | `PUT` / `DELETE /chats/{wid}/read` |
| `delete($wid, deleteMedia:)` | `DELETE /chats/{wid}` |
| `presence($wid, PresenceType $type, duration:)` | `POST /chats/{wid}/presence` (`duration` em ms, até 60000) |
| `disappearing($wid, DisappearingDuration $d)` | `PUT /chats/{wid}/disappearing` (devolve o tempo aplicado) |

## Grupos: `$whappy->groups`

| Método | Rota | Retorno |
|---|---|---|
| `list(participants: false)` | `GET /groups` | `list<Models\Group>` |
| `create($name, $participants)` | `POST /groups` | `Models\Group` |
| `get($wid, participants: false)` | `GET /groups/{wid}` | `Models\Group` |
| `update($wid, name:, topic:, description:)` | `PATCH /groups/{wid}` | `Models\Group` |
| `photo($wid, $base64)` / `removePhoto($wid)` | `PUT` / `DELETE /groups/{wid}/photo` | `string` / `void` |
| `setting($wid, GroupSetting, GroupPolicy)` | `PATCH /groups/{wid}/settings` | `void` |
| `ephemeral($wid, DisappearingDuration)` | `PATCH /groups/{wid}/ephemeral` | `void` |
| `participants($wid, ParticipantAction, $list)` | `POST /groups/{wid}/participants` | `list<Models\GroupParticipant>` |
| `requests($wid)` | `GET /groups/{wid}/requests` | `list<Models\GroupRequest>` |
| `resolveRequests($wid, RequestAction, $list)` | `POST /groups/{wid}/requests` | `void` |
| `invite($wid, refresh: false)` | `GET /groups/{wid}/invite` | `string` (link) |
| `leave($wid)` | `DELETE /groups/{wid}/membership` | `Models\Group` |
| `inviteInfo($code)` / `join($code)` | `GET` / `POST /groups/invites/{code}` | `Models\Group` |

```php
use Whappy\Enums\GroupPolicy;
use Whappy\Enums\GroupSetting;
use Whappy\Enums\ParticipantAction;

$group = $whappy->groups->create('Equipe', ['5511999999999', '5511888888888']);
$whappy->groups->participants($group->wid, ParticipantAction::Promote, ['5511999999999']);
$whappy->groups->setting($group->wid, GroupSetting::SendMessages, GroupPolicy::Admins);
```

Sem o papel certo no grupo, a API responde `403` (`GROUP_NOT_ADMIN`/`GROUP_NOT_MEMBER`). Listas de participantes aceitam até 50 itens por chamada.

## Comunidades: `$whappy->communities`

`create($name)` (`POST /communities`, devolve `Models\Group`), `link($wid, $groups)` e `unlink($wid, $groups)` (`POST`/`DELETE /communities/{wid}/groups`, devolvem `Models\CommunityLinkResult` com `succeeded` e `failed`, porque a operação não é tudo ou nada) e `participants($wid)` (`GET /communities/{wid}/participants`, devolve `list<Models\Person>`). Nome, foto, configurações e participantes da comunidade ficam em `groups`, com o WID dela.

## Gerenciar webhooks: `$whappy->webhooks`

Estas rotas não exigem instância, porque webhook é da organização.

| Método | Rota | Retorno |
|---|---|---|
| `list(page:, limit:)` | `GET /webhooks` | `Page<Models\Webhook>` |
| `create($name, $url, $events, enabled:, type:, instances:)` | `POST /webhooks` | `Models\Webhook` |
| `get($id)` | `GET /webhooks/{id}` | `Models\Webhook` |
| `update($id, name:, url:, events:, enabled:, type:, instances:)` | `PATCH /webhooks/{id}` | `Models\Webhook` |
| `delete($id)` | `DELETE /webhooks/{id}` | `void` |
| `deliveries($id, page:, limit:)` | `GET /webhooks/{id}/deliveries` | `Page<Models\Delivery>` |
| `resend($id, $eventIds)` | `POST /webhooks/{id}/resend` | `list<Models\EventReference>` |
| `rotateSecret($id)` | `POST /webhooks/{id}/secret` | `Models\Webhook` (com o secret novo) |

```php
use Whappy\Enums\EventTopic;

$admin   = new Whappy('sua-api-key'); // sem instância
$webhook = $admin->webhooks->create('Minha integração', 'https://exemplo.com/whappy', ['contact:new/*', EventTopic::WhappyMessageFailed]);
$webhook->secret; // whsec_… → guarde e use no WebhookHandler

$admin->webhooks->update($webhook->id, enabled: false); // pausa sem apagar

// Reenviar o que falhou enquanto seu servidor estava fora
$failed = array_filter($admin->webhooks->deliveries($webhook->id)->items, fn($d) => !$d->success);
$admin->webhooks->resend($webhook->id, array_values(array_map(fn($d) => $d->event->id, $failed)));
```

`$events` aceita `EventTopic` ou string, inclusive curingas (`group:*`, `group:new/*`, `*`).

## Erros

Toda exceção estende `Whappy\Exceptions\WhappyException`.

| Exceção | Quando |
|---|---|
| `ValidationException` | 400/422. `$e->errors` e `$e->errorsFor('to')` |
| `AuthenticationException` | 401: API Key inválida ou ausente (`INVALID_TOKEN`) |
| `PermissionException` | 403: a chave não tem o scope (`MISSING_SCOPE`) |
| `NotFoundException` | 404: instância ausente, inválida ou de outra conta (`INSTANCE_NOT_FOUND`), grupo/perfil/foto inexistente |
| `ConflictException` | 409: instância offline (`INSTANCE_NOT_CONNECTED`), mídia de status ainda processando (`STATUS_MEDIA_NOT_READY`) |
| `GoneException` | 410: mídia expirada (`MEDIA_EXPIRED`), convite revogado (`GROUP_INVITE_REVOKED`) |
| `RateLimitException` | 429: `$e->retryAfter`, `$e->limit`, `$e->remaining` (120 req/min por chave) |
| `ApiException` | Qualquer outro status ≥ 400. Base de todas as anteriores |
| `MissingInstanceException` | A rota exige instância e nenhuma foi configurada (sem requisição) |
| `TransportException` | Falha de rede: DNS, timeout, TLS |
| `SignatureVerificationException` | Webhook com assinatura, timestamp ou corpo inválido |

Toda `ApiException` traz `status`, `errorCode` (o AppCode estável do corpo de erro), `getMessage()` e a `response` crua.

```php
try {
    $whappy->messages->text('5511999999999', 'Oi');
} catch (\Whappy\Exceptions\NotFoundException $e) {
    if ($e->errorCode === 'INSTANCE_NOT_FOUND') { /* … */ }
}
```

## Webhooks

O Whappy assina cada entrega assim:

```
X-Webhook-Timestamp: 1796040000            (unix seconds do envio; muda a cada tentativa)
X-Webhook-Signature: hex(HMAC-SHA256("{X-Webhook-Timestamp}.{corpo bruto}", whsec_…))
X-Webhook-Attempt:   1
```

Junto vêm também `X-Webhook-Id`, `X-Webhook-Type`, `X-Webhook-Topic`, `X-Webhook-Environment` e `X-Webhook-Instance`.

```php
use Whappy\Enums\EventType;
use Whappy\Webhooks\WebhookHandler;

$handler = new WebhookHandler('whsec_…');               // tolerância padrão: ±300s

// Laravel: $request->getContent(), $request->headers->all()
$event = $handler->constructEventFromHeaders($rawBody, $headers);

match ($event->type) {
    EventType::MessageReceived => /* $event->payload */ null,
    EventType::MessageStatus   => null,
    default                    => null,
};

$event->topic;        // EventTopic::ContactNewText (granular), ou null se o SDK não conhecer
$event->topicString;  // 'contact:new/text' (sempre o valor cru)
$event->instance;     // 'ins_…' (null em eventos que não são de instância)
$event->environment;  // Environment::Live | Environment::Test
$event->attempt;      // 1, 2, …
```

- Verifique sempre o **corpo bruto**. O Whappy envia o JSON com `\/` e `\uXXXX` escapados, então re-serializar o JSON quebra a assinatura.
- O timestamp é aceito dentro de ±`tolerance` segundos, tanto no passado quanto no futuro. `withTolerance(0)` desliga a checagem.
- Também há o atalho estático `Whappy\Webhook::constructEvent($payload, $signature, $timestamp, $secret)`. Para reprocessar um payload já verificado e salvo, use `Webhook::constructFrom($stored)`, que não verifica a assinatura.
- `EventType` (32) e `EventTopic` (215) espelham o catálogo da plataforma. Valores novos não quebram: o enum vira `null` e o valor cru fica em `typeString`/`topicString`.

## Arquitetura

```
Whappy ── messages / status / pairing / session / preferences / profile / blocklist
   │       contacts / pictures / files / media / chats / groups / communities / webhooks
   │       (Resources: montam Request e hidratam Models)
   │
   └─ Http\Client ── auth, X-Instance-ID, JSON, retry, status → exceção
          │
          └─ Http\Transport (interface) ── GuzzleTransport  ← único arquivo que conhece Guzzle
```

Para trocar o cliente HTTP (ou testar sem rede), implemente `Whappy\Http\Transport` e passe no construtor: `new Whappy('key', transport: $meuTransport)`. Os testes usam um `FakeTransport` assim.

## Desenvolvimento

```bash
composer install
composer test   # PHPUnit, sem rede
composer lint   # php-cs-fixer --dry-run
composer fix
```

`tests/Fixtures/webhook-vectors.json` traz vetores de assinatura gerados pelo mesmo código que assina os webhooks no Whappy. Todo porte do SDK precisa passar neles.

Os enums `EventType`, `EventTopic` e `MessageType` espelham os enums de mesmo nome do backend da plataforma (`app/Enums`). Quando o catálogo ganhar tipos ou topics novos, atualize os enums e a contagem em `tests/Unit/ConfigTest.php`.

## Portando para TypeScript (ou Go)

Um porte precisa espelhar:

1. **Superfície:** `new Whappy(apiKey, { instanceId, baseUrl, timeout, maxRetries, headers })`, com as mesmas propriedades (`messages`, `status`, `pairing`, `session`, `preferences`, `profile`, `blocklist`, `contacts`, `pictures`, `media`, `chats`, `groups`, `communities`, `webhooks`; em Go, campos de `*Client`) e os mesmos nomes de método. Também `withInstance(id)`, que devolve um cliente novo.
2. **Parâmetros:** obrigatórios posicionais, opcionais num objeto (TS: `text(to, text, { mentioned, delay, composing, quoted })`; Go: struct `TextParams`). No corpo vão só os campos definidos (sem `null` nem lista vazia), em snake_case (`view_once`). Corpo vazio é `{}`. Segmentos de path (WID, id, código de convite) vão com URL-encode (`@` → `%40`). Booleanos na query viram `true`/`false`.
3. **HTTP:** headers `X-Api-Key`, `X-Instance-ID` (quando configurado), `Accept: application/json`, `Content-Type: application/json` (só com corpo) e `User-Agent: whappy-<lang>/<versão>`. Lançar `MissingInstanceException` localmente nas rotas que exigem instância. O transporte é uma interface (TS: `fetch` injetável; Go: `*http.Client`) que nunca lança erro por status.
4. **Retry:** 429 em qualquer método e 5xx só em GET, até `maxRetries`, com `Retry-After` ou backoff `min(0.5·2^n, 8)s`. Nunca reenviar POST que deu 5xx.
5. **Respostas:** hidratar `data` ou a chave interna dele (`data.health`, `data.group`, `data.preferences`, …). Listagens paginadas (`GET /messages`, `/webhooks`, `/webhooks/{id}/deliveries`) trazem `data` como lista, ao lado de `meta` e `links`, e viram `Page`, convertendo snake_case em camelCase e `ping.IsConnected` em `isConnected`. Datas ISO-8601 viram `Date`/`time.Time` (inválida vira `null`). Enum desconhecido vira `null` sem lançar erro, e campo desconhecido é ignorado.
6. **Erros:** mesma hierarquia (`ApiException` → `ValidationException` 400/422, `AuthenticationException` 401, `PermissionException` 403, `NotFoundException` 404, `ConflictException` 409, `GoneException` 410, `RateLimitException` 429), com `status`, `errorCode` (= `code` do corpo), `message` e, quando houver, `errors`, `retryAfter`, `limit` e `remaining`. Em Go: um `*APIError` com `errors.As`.
7. **Webhook:** `hex(HMAC-SHA256(timestamp + "." + rawBody, secret))` comparado em tempo constante (`crypto.timingSafeEqual` / `hmac.Equal`), assinatura com `trim` e minúsculas, timestamp só com dígitos e tolerância `|now − ts| ≤ 300`. Use o corpo bruto (`req.text()`, nunca `JSON.stringify(req.body)`). O porte precisa passar em `tests/Fixtures/webhook-vectors.json`, que serve como contrato entre as linguagens.
8. **Enums:** os mesmos valores (todos em `src/Enums`: `MessageType`, `MessageStatus`, `MessageContext`, `EventType`, `EventTopic`, `PrivacySetting`, `DisappearingDuration`, `GroupSetting`, …). Em TS, unions de string literal com fallback `string`.

## Licença

MIT
