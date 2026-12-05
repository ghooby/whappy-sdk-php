<?php

declare(strict_types=1);

namespace Whappy;

use Whappy\Http\Client;
use Whappy\Http\GuzzleTransport;
use Whappy\Http\Transport;
use Whappy\Resources\Blocklist;
use Whappy\Resources\Chats;
use Whappy\Resources\Communities;
use Whappy\Resources\Contacts;
use Whappy\Resources\Files;
use Whappy\Resources\Groups;
use Whappy\Resources\Media;
use Whappy\Resources\Messages;
use Whappy\Resources\Pairing;
use Whappy\Resources\Pictures;
use Whappy\Resources\Preferences;
use Whappy\Resources\Profile;
use Whappy\Resources\Session;
use Whappy\Resources\Status;
use Whappy\Resources\Webhooks;

/**
 * Ponto de entrada do SDK.
 *
 * ```php
 * $whappy = new Whappy('sua-api-key', instanceId: 'ins_…');
 *
 * $message = $whappy->messages->text('5511999999999', 'Olá!');
 * $health  = $whappy->session->health();
 * ```
 *
 * Expõe os grupos de rotas como propriedades readonly (`messages`, `status`,
 * `pairing`, `session`, `preferences`, `profile`, `blocklist`, `contacts`,
 * `pictures`, `files`, `media`, `chats`, `groups`, `communities`, `webhooks`). O
 * cliente é imutável: {@see withInstance()} devolve outro cliente apontando
 * para outra instância, reaproveitando o mesmo transporte.
 */
final class Whappy
{
    public readonly Config $config;

    /** `/messages/*` — enviar, consultar, reagir, editar, apagar, ler, favoritar, fixar. Exige instância. */
    public readonly Messages $messages;

    /** `/status/*` — postar e apagar status (stories). Exige instância. */
    public readonly Status $status;

    /** `/pairing/*` — criar e parear instâncias. */
    public readonly Pairing $pairing;

    /** `/connect`, `/disconnect`, `/unpair`, `/health`, `/ping`. Exige instância. */
    public readonly Session $session;

    /** `/preferences` — preferências da instância. Exige instância. */
    public readonly Preferences $preferences;

    /** `/profile/*` e perfis de contatos — perfil, privacidade, mensagem temporária padrão. Exige instância. */
    public readonly Profile $profile;

    /** `/blocklist` — bloquear e desbloquear contatos. Exige instância. */
    public readonly Blocklist $blocklist;

    /** `/contacts` — contatos sincronizados e verificação de números. Exige instância. */
    public readonly Contacts $contacts;

    /** `/pictures/{wid}` — fotos de perfil. Exige instância. */
    public readonly Pictures $pictures;

    /** `/files/*` — storage da organização: suba uma vez, envie pelo `id`. NÃO exige instância. */
    public readonly Files $files;

    /** `/media/download` — baixar mídia recebida. Exige instância. */
    public readonly Media $media;

    /** `/chats/{wid}/*` — silenciar, fixar, arquivar, ler, presença, apagar. Exige instância. */
    public readonly Chats $chats;

    /** `/groups/*` — grupos. Exige instância. */
    public readonly Groups $groups;

    /** `/communities/*` — comunidades. Exige instância. */
    public readonly Communities $communities;

    /** `/webhooks/*` — gerenciar webhooks da organização. NÃO exige instância. */
    public readonly Webhooks $webhooks;

    private readonly Transport $transport;

    /**
     * @param string|Config  $config     A API Key (atalho) ou um {@see Config} completo.
     * @param string|null    $instanceId Instância (`ins_…`) — só usado quando `$config` é a API Key.
     * @param Transport|null $transport  Transporte HTTP; default {@see GuzzleTransport}.
     */
    public function __construct(string|Config $config, ?string $instanceId = null, ?Transport $transport = null)
    {
        $this->config    = is_string($config) ? new Config($config, $instanceId) : $config;
        $this->transport = $transport ?? new GuzzleTransport();

        $client = new Client($this->config, $this->transport);

        $this->messages    = new Messages($client);
        $this->status      = new Status($client);
        $this->pairing     = new Pairing($client);
        $this->session     = new Session($client);
        $this->preferences = new Preferences($client);
        $this->profile     = new Profile($client);
        $this->blocklist   = new Blocklist($client);
        $this->contacts    = new Contacts($client);
        $this->pictures    = new Pictures($client);
        $this->files       = new Files($client);
        $this->media       = new Media($client);
        $this->chats       = new Chats($client);
        $this->groups      = new Groups($client);
        $this->communities = new Communities($client);
        $this->webhooks    = new Webhooks($client);
    }

    /**
     * Fábrica com opções nomeadas.
     *
     * @param array{instance_id?:string|null,base_url?:string,timeout?:float,connect_timeout?:float,max_retries?:int,headers?:array<string,string>} $options
     */
    public static function make(string $apiKey, array $options = [], ?Transport $transport = null): self
    {
        return new self(new Config(
            apiKey: $apiKey,
            instanceId: $options['instance_id'] ?? null,
            baseUrl: rtrim($options['base_url'] ?? Config::DEFAULT_BASE_URL, '/'),
            timeout: $options['timeout'] ?? 30.0,
            connectTimeout: $options['connect_timeout'] ?? 10.0,
            maxRetries: $options['max_retries'] ?? 2,
            headers: $options['headers'] ?? [],
        ), transport: $transport);
    }

    /** Novo cliente apontando para a instância `$instanceId` (`ins_…`). */
    public function withInstance(string $instanceId): self
    {
        return new self($this->config->withInstance($instanceId), transport: $this->transport);
    }
}
