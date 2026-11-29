<?php

declare(strict_types=1);

namespace Whappy\Resources;

use Whappy\Http\Client;
use Whappy\Http\Request;
use Whappy\Models\Model;

/**
 * Base dos grupos de rotas (messages, pairing, session).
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
