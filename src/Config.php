<?php

declare(strict_types=1);

namespace Whappy;

/**
 * Configuração imutável do cliente Whappy.
 *
 * É um value object puro — não conhece HTTP nem Guzzle. Portar para outra
 * linguagem é copiar estes campos (e os dois `with*`, que devolvem cópias).
 */
final class Config
{
    public const string DEFAULT_BASE_URL = 'https://api.whappy.dev/v1';

    public const string VERSION = '0.3.0';

    /**
     * @param string               $apiKey         Chave de API gerada no painel (header `X-Api-Key`).
     * @param string|null          $instanceId     Instância (`ins_…`) usada nas rotas que exigem `X-Instance-ID`.
     * @param string               $baseUrl        URL base da API (sem barra final).
     * @param float                $timeout        Timeout total da requisição, em segundos.
     * @param float                $connectTimeout Timeout de conexão, em segundos.
     * @param int                  $maxRetries     Tentativas automáticas extras (ver {@see Http\Client}); `0` desliga.
     * @param array<string,string> $headers        Headers extras enviados em toda requisição.
     */
    public function __construct(
        public readonly string $apiKey,
        public readonly ?string $instanceId = null,
        public readonly string $baseUrl = self::DEFAULT_BASE_URL,
        public readonly float $timeout = 30.0,
        public readonly float $connectTimeout = 10.0,
        public readonly int $maxRetries = 2,
        public readonly array $headers = [],
    ) {}

    /** Cópia apontando para outra instância (`ins_…`). */
    public function withInstance(?string $instanceId): self
    {
        return new self($this->apiKey, $instanceId, $this->baseUrl, $this->timeout, $this->connectTimeout, $this->maxRetries, $this->headers);
    }

    /** Cópia com outra URL base (ex.: ambiente local). */
    public function withBaseUrl(string $baseUrl): self
    {
        return new self($this->apiKey, $this->instanceId, rtrim($baseUrl, '/'), $this->timeout, $this->connectTimeout, $this->maxRetries, $this->headers);
    }

    /** User-Agent enviado em toda requisição. */
    public function userAgent(): string
    {
        return 'whappy-php/' . self::VERSION . ' (php ' . PHP_VERSION . ')';
    }
}
