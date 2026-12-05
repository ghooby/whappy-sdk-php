<?php

declare(strict_types=1);

namespace Whappy\Models;

use BackedEnum;
use DateTimeImmutable;
use Exception;

/**
 * Base dos DTOs do Whappy.
 *
 * Só fornece helpers de hidratação (`fromArray` fica em cada subclasse, tipado).
 * Nada de mágica de reflexão: cada model mapeia seus campos à mão (snake_case da
 * API → camelCase), o que deixa o SDK previsível e fácil de reescrever em outra
 * linguagem. Campos desconhecidos são ignorados; enums desconhecidos viram null.
 */
abstract class Model
{
    /**
     * Hidrata o DTO a partir do array cru da API.
     *
     * @param array<string,mixed> $data
     */
    abstract public static function fromArray(array $data): static;

    protected static function date(mixed $value): ?DateTimeImmutable
    {
        if (!is_string($value) || $value === '') {
            return null;
        }

        try {
            return new DateTimeImmutable($value);
        } catch (Exception) {
            return null;
        }
    }

    /**
     * @template T of BackedEnum
     *
     * @param class-string<T> $enum
     *
     * @return T|null
     */
    protected static function enum(string $enum, mixed $value): ?BackedEnum
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }

        return $enum::tryFrom($value);
    }

    protected static function str(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    protected static function int(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    protected static function bool(mixed $value): bool
    {
        return (bool) $value;
    }

    /**
     * Lista de strings (itens que não são string são descartados).
     *
     * @return list<string>
     */
    protected static function strings(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, 'is_string'));
    }

    /**
     * Hidrata uma lista de objetos crus num array de models.
     *
     * @template T of Model
     *
     * @param class-string<T> $model
     *
     * @return list<T>
     */
    protected static function many(string $model, mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $items = [];

        foreach ($value as $item) {
            if (is_array($item)) {
                /** @var array<string,mixed> $item */
                $items[] = $model::fromArray($item);
            }
        }

        return $items;
    }

    /**
     * @return array<string,mixed>
     */
    protected static function map(mixed $value): array
    {
        /** @var array<string,mixed> */
        return is_array($value) ? $value : [];
    }

    /**
     * @return array<string,mixed>|null
     */
    protected static function nullableMap(mixed $value): ?array
    {
        /** @var array<string,mixed>|null */
        return is_array($value) ? $value : null;
    }
}
