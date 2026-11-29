<?php

declare(strict_types=1);

namespace Whappy;

use Whappy\Http\Client;
use Whappy\Http\GuzzleTransport;
use Whappy\Http\Transport;
use Whappy\Resources\Messages;
use Whappy\Resources\Pairing;
use Whappy\Resources\Session;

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
 * Expõe os grupos de rotas como propriedades readonly (`messages`, `pairing`,
 * `session`). O cliente é imutável: {@see withInstance()} devolve outro cliente
 * apontando para outra instância, reaproveitando o mesmo transporte.
 */
final class Whappy
{
    public readonly Config $config;

    /** `/messages/*` — envio. Exige instância. */
    public readonly Messages $messages;

    /** `/pairing/*` — criar e parear instâncias. */
    public readonly Pairing $pairing;

    /** `/connect`, `/disconnect`, `/unpair`, `/health`, `/ping`. Exige instância. */
    public readonly Session $session;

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

        $this->messages = new Messages($client);
        $this->pairing  = new Pairing($client);
        $this->session  = new Session($client);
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
