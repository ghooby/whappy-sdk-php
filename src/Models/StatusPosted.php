<?php

declare(strict_types=1);

namespace Whappy\Models;

use DateTimeImmutable;
use Whappy\Enums\StatusType;

/**
 * Status (story) recém-postado (`POST /status/*`).
 *
 * Guarde o `wid` para apagar o status depois (`status->delete($wid)`) ou casar
 * os eventos `whappy:status/*`.
 */
final class StatusPosted extends Model
{
    public function __construct(
        public readonly string $wid,
        public readonly ?StatusType $type,
        public readonly ?DateTimeImmutable $postedAt,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            wid: (string) ($data['wid'] ?? ''),
            type: self::enum(StatusType::class, $data['type'] ?? null),
            postedAt: self::date($data['posted_at'] ?? null),
        );
    }
}
