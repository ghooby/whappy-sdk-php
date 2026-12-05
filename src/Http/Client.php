<?php

declare(strict_types=1);

namespace Whappy\Http;

use Whappy\Config;
use Whappy\Exceptions\ApiException;
use Whappy\Exceptions\MissingInstanceException;
use Whappy\Exceptions\WhappyException;

/**
 * Cola entre {@see Request} (intenção) e {@see Transport} (execução).
 *
 * Responsabilidades: montar URL absoluta, injetar auth/headers padrão,
 * serializar o corpo, aplicar retry e traduzir status HTTP em exceções de
 * domínio. Mantém o Guzzle escondido atrás do {@see Transport}.
 *
 * Política de retry (até `Config::$maxRetries` tentativas extras):
 *  - 429: sempre — o throttle rejeita antes de qualquer processamento, então
 *    reenviar não duplica nada.
 *  - 5xx: só em GET. Um POST /messages/* que deu 5xx pode já ter registrado a
 *    mensagem; reenviar automaticamente arriscaria mandar duas vezes.
 */
final class Client
{
    public function __construct(
        private readonly Config $config,
        private readonly Transport $transport,
    ) {}

    public function config(): Config
    {
        return $this->config;
    }

    /**
     * Executa a requisição e devolve a resposta de sucesso (2xx).
     *
     * @throws MissingInstanceException                Rota exige instância e nenhuma foi configurada.
     * @throws \Whappy\Exceptions\ApiException       Resposta 4xx/5xx.
     * @throws \Whappy\Exceptions\TransportException Falha de rede.
     */
    public function send(Request $request): Response
    {
        if ($request->requiresInstance && ($this->config->instanceId === null || $this->config->instanceId === '')) {
            throw MissingInstanceException::forPath($request->path);
        }

        $url     = $this->buildUrl($request);
        $headers = $this->buildHeaders($request);
        $body    = $this->encodeBody($request->body);

        $attempt = 0;

        while (true) {
            $response = $this->transport->send($request->method, $url, $headers, $body, $this->config);

            if ($response->successful()) {
                return $response;
            }

            if ($this->shouldRetry($request->method, $response->status, $attempt)) {
                $this->sleepBeforeRetry($response, $attempt);
                $attempt++;

                continue;
            }

            throw ApiException::fromResponse($response);
        }
    }

    /**
     * Serializa o corpo como objeto JSON. Corpo vazio vira `{}` (o
     * `json_encode([])` do PHP daria `[]`, que é uma lista).
     *
     * @param array<string,mixed>|null $body
     */
    /**
     * `PUT` dos bytes numa URL assinada do storage (`urls.upload` de
     * `POST /files`). Sem `X-Api-Key` — a assinatura está na URL — e sem
     * retry: a URL vale 15 minutos e um erro aqui quase sempre é URL vencida.
     *
     * @throws WhappyException
     */
    public function put(string $url, string $content, string $contentType): void
    {
        $response = $this->transport->send('PUT', $url, ['Content-Type' => $contentType], $content, $this->config);

        if (!$response->successful()) {
            throw new WhappyException('Falha ao enviar o arquivo pro storage (HTTP ' . $response->status . ').');
        }
    }

    private function encodeBody(?array $body): ?string
    {
        if ($body === null) {
            return null;
        }

        if ($body === []) {
            return '{}';
        }

        return json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private function buildUrl(Request $request): string
    {
        $url = rtrim($this->config->baseUrl, '/') . '/' . ltrim($request->path, '/');

        // Booleanos viram `true`/`false` (o `http_build_query` daria `1`/`0`);
        // nulos são omitidos.
        $query = array_map(
            static fn(mixed $value): mixed => is_bool($value) ? ($value ? 'true' : 'false') : $value,
            array_filter($request->query, static fn(mixed $value): bool => $value !== null),
        );

        if ($query !== []) {
            $url .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }

        return $url;
    }

    /**
     * @return array<string,string>
     */
    private function buildHeaders(Request $request): array
    {
        $headers = [
            'X-Api-Key'  => $this->config->apiKey,
            'Accept'     => 'application/json',
            'User-Agent' => $this->config->userAgent(),
        ];

        if ($this->config->instanceId !== null && $this->config->instanceId !== '') {
            $headers['X-Instance-ID'] = $this->config->instanceId;
        }

        if ($request->body !== null) {
            $headers['Content-Type'] = 'application/json';
        }

        return array_merge($headers, $this->config->headers);
    }

    private function shouldRetry(string $method, int $status, int $attempt): bool
    {
        if ($attempt >= $this->config->maxRetries) {
            return false;
        }

        return $status === 429 || ($status >= 500 && $method === 'GET');
    }

    private function sleepBeforeRetry(Response $response, int $attempt): void
    {
        $retryAfter = $response->header('retry-after');

        $seconds = $retryAfter !== null && is_numeric($retryAfter)
            ? (float) $retryAfter
            : min(2.0 ** $attempt * 0.5, 8.0); // backoff exponencial simples

        usleep((int) (min($seconds, 60.0) * 1_000_000));
    }
}
