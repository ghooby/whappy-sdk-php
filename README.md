# whappy-php

SDK PHP oficial da API pública do [Whappy](https://whappy.dev), a API de WhatsApp.

- Cobre as 17 rotas autenticadas por API Key do OpenAPI ([docs.whappy.dev](https://docs.whappy.dev)): envio de mensagens, pareamento e sessão.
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

Cada número de WhatsApp conectado é uma **instância** (`ins_…`). As rotas de mensagens e de sessão, e também `GET /pairing/qr`, exigem a instância no header `X-Instance-ID`. Se ela não estiver configurada, o SDK lança `MissingInstanceException` antes de qualquer requisição.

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

`SendOptions` reúne o que vale para todo envio: `delay`, `composing` e `quoted`. Os campos específicos de cada tipo são parâmetros nomeados do próprio método.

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

## Erros

Toda exceção estende `Whappy\Exceptions\WhappyException`.

| Exceção | Quando |
|---|---|
| `ValidationException` | 400/422. `$e->errors` e `$e->errorsFor('to')` |
| `AuthenticationException` | 401: API Key inválida ou ausente (`INVALID_TOKEN`) |
| `PermissionException` | 403: a chave não tem o scope (`MISSING_SCOPE`) |
| `NotFoundException` | 404: instância ausente, inválida ou de outra conta (`INSTANCE_NOT_FOUND`) |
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
- `EventType` (28) e `EventTopic` (180) espelham o catálogo da plataforma. Valores novos não quebram: o enum vira `null` e o valor cru fica em `typeString`/`topicString`.

## Arquitetura

```
Whappy ── messages / pairing / session  (Resources: montam Request e hidratam Models)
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

Os enums `EventType` e `EventTopic` espelham o catálogo da plataforma. Quando ele ganhar tipos ou topics novos, atualize os enums e a contagem em `tests/Unit/ConfigTest.php`.

## Portando para TypeScript (ou Go)

Um porte precisa espelhar:

1. **Superfície:** `new Whappy(apiKey, { instanceId, baseUrl, timeout, maxRetries, headers })`, com `messages`, `pairing` e `session` como propriedades (em Go, campos de `*Client`) e os mesmos nomes de método (`text`, `image`, …, `scan`, `code`, `qr`, `connect`, `disconnect`, `unpair`, `health`, `ping`). Também `withInstance(id)`, que devolve um cliente novo.
2. **Parâmetros:** obrigatórios posicionais, opcionais num objeto (TS: `text(to, text, { mentioned, delay, composing, quoted })`; Go: struct `TextParams`). No corpo vão só os campos definidos (sem `null` nem lista vazia), em snake_case (`view_once`). Corpo vazio é `{}`.
3. **HTTP:** headers `X-Api-Key`, `X-Instance-ID` (quando configurado), `Accept: application/json`, `Content-Type: application/json` (só com corpo) e `User-Agent: whappy-<lang>/<versão>`. Lançar `MissingInstanceException` localmente nas rotas que exigem instância. O transporte é uma interface (TS: `fetch` injetável; Go: `*http.Client`) que nunca lança erro por status.
4. **Retry:** 429 em qualquer método e 5xx só em GET, até `maxRetries`, com `Retry-After` ou backoff `min(0.5·2^n, 8)s`. Nunca reenviar POST que deu 5xx.
5. **Respostas:** hidratar `data` (em `health`, `ping` e `qr`, a chave interna `data.health`, `data.ping`, `data.qr`), convertendo snake_case em camelCase e `ping.IsConnected` em `isConnected`. Datas ISO-8601 viram `Date`/`time.Time` (inválida vira `null`). Enum desconhecido vira `null` sem lançar erro, e campo desconhecido é ignorado.
6. **Erros:** mesma hierarquia (`ApiException` → `ValidationException` 400/422, `AuthenticationException` 401, `PermissionException` 403, `NotFoundException` 404, `RateLimitException` 429), com `status`, `errorCode` (= `code` do corpo), `message` e, quando houver, `errors`, `retryAfter`, `limit` e `remaining`. Em Go: um `*APIError` com `errors.As`.
7. **Webhook:** `hex(HMAC-SHA256(timestamp + "." + rawBody, secret))` comparado em tempo constante (`crypto.timingSafeEqual` / `hmac.Equal`), assinatura com `trim` e minúsculas, timestamp só com dígitos e tolerância `|now − ts| ≤ 300`. Use o corpo bruto (`req.text()`, nunca `JSON.stringify(req.body)`). O porte precisa passar em `tests/Fixtures/webhook-vectors.json`, que serve como contrato entre as linguagens.
8. **Enums:** os mesmos valores (`MessageType`, `MessageStatus`, `MessageContext`, `HealthState`, `InstanceStatus`, `InstanceType`, `Environment`, `EventType`, `EventTopic`). Em TS, unions de string literal com fallback `string`.

## Licença

MIT
