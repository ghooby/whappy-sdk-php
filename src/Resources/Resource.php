<?php

declare(strict_types=1);

namespace Whappy\Resources;

use Whappy\Http\Client;
use Whappy\Http\Request;
use Whappy\Models\Model;
use Whappy\Models\Page;

/**
 * Base dos grupos de rotas (messages, pairing, session, groups, …).
 *
 * Concentra a mecânica repetida: executar a {@see Request} e hidratar o `data`
 * (ou uma chave dentro dele) num DTO. Cada resource concreta só declara seus
 * métodos de negócio.
 */
abstract class Resource
{
    public function __construct(
        protected readonly Client $client,
    ) {}

    /**
     * Executa a requisição e hidrata `data` (ou `data[$key]`) no model.
     *
     * @template T of Model
     *
     * @param class-string<T> $model
     *
     * @return T
     */
    protected function fetch(Request $request, string $model, ?string $key = null): Model
    {
        $data = $this->client->send($request)->data();

        if ($key !== null) {
            $data = is_array($data[$key] ?? null) ? $data[$key] : [];
        }

        /** @var array<string,mixed> $data */
        return $model::fromArray($data);
    }

    /**
     * Executa a requisição e hidrata a lista `data[$key]` em models.
     *
     * @template T of Model
     *
     * @param class-string<T> $model
     *
     * @return list<T>
     */
    protected function fetchList(Request $request, string $model, string $key): array
    {
        $items = [];

        foreach ($this->data($request)[$key] ?? [] as $item) {
            if (is_array($item)) {
                /** @var array<string,mixed> $item */
                $items[] = $model::fromArray($item);
            }
        }

        return $items;
    }

    /**
     * Executa uma listagem paginada (`data` é a lista; `meta` e `links` ao lado).
     *
     * @template T of Model
     *
     * @param class-string<T> $model
     *
     * @return Page<T>
     */
    protected function fetchPage(Request $request, string $model): Page
    {
        return Page::fromResponse($this->client->send($request)->json(), $model);
    }

    /**
     * Executa a requisição e devolve o `data` cru (para rotas que devolvem um
     * escalar ou uma lista de strings).
     *
     * @return array<string,mixed>
     */
    protected function data(Request $request): array
    {
        return $this->client->send($request)->data();
    }

    /**
     * `data[$key]` como lista de strings.
     *
     * @return list<string>
     */
    protected function strings(Request $request, string $key): array
    {
        $value = $this->data($request)[$key] ?? [];

        return is_array($value) ? array_values(array_filter($value, 'is_string')) : [];
    }

    /**
     * Codifica um segmento de path (WID, código de convite, id). O `@` vira
     * `%40`, que a API aceita.
     */
    protected static function segment(string $value): string
    {
        return rawurlencode($value);
    }

    /** Executa a requisição descartando o corpo (rotas que devolvem só `{code}`). */
    protected function call(Request $request): void
    {
        $this->client->send($request);
    }

    /**
     * Remove do corpo os campos nulos e listas vazias (opcionais não enviados).
     *
     * @param array<string,mixed> $fields
     *
     * @return array<string,mixed>
     */
    protected static function body(array $fields): array
    {
        return array_filter($fields, static fn(mixed $value): bool => $value !== null && $value !== []);
    }
}
