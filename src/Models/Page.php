<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * Uma página de uma listagem (`GET /messages`, `GET /webhooks`,
 * `GET /webhooks/{id}/deliveries`).
 *
 * ```php
 * $page = $whappy->messages->list(status: MessageStatus::Failed, limit: 50);
 *
 * foreach ($page->items as $message) { … }
 *
 * if ($page->hasMore()) {
 *     $next = $whappy->messages->list(status: MessageStatus::Failed, limit: 50, page: $page->meta->currentPage + 1);
 * }
 * ```
 *
 * @template T of Model
 */
final class Page
{
    /**
     * @param list<T> $items
     */
    public function __construct(
        public readonly array $items,
        public readonly PageMeta $meta,
        public readonly PageLinks $links,
    ) {}

    /**
     * Monta a página a partir do corpo completo da resposta (`data`, `meta`, `links`).
     *
     * @template M of Model
     *
     * @param array<string,mixed> $json
     * @param class-string<M>     $model
     *
     * @return self<M>
     */
    public static function fromResponse(array $json, string $model): self
    {
        $items = [];

        foreach (is_array($json['data'] ?? null) ? $json['data'] : [] as $item) {
            if (is_array($item)) {
                /** @var array<string,mixed> $item */
                $items[] = $model::fromArray($item);
            }
        }

        /** @var array<string,mixed> $meta */
        $meta = is_array($json['meta'] ?? null) ? $json['meta'] : [];
        /** @var array<string,mixed> $links */
        $links = is_array($json['links'] ?? null) ? $json['links'] : [];

        return new self($items, PageMeta::fromArray($meta), PageLinks::fromArray($links));
    }

    /** Há página seguinte. */
    public function hasMore(): bool
    {
        return $this->meta->currentPage < $this->meta->lastPage;
    }
}
