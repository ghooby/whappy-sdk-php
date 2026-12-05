<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * Perfil comercial de um contato (`GET /contacts/{wid}/business`).
 */
final class BusinessProfile extends Model
{
    /**
     * @param list<BusinessCategory> $categories
     * @param array<string,string>   $options
     * @param list<BusinessHours>    $hours
     */
    public function __construct(
        public readonly string $wid,
        public readonly string $address,
        public readonly string $email,
        public readonly array $categories,
        public readonly array $options,
        public readonly string $hoursTimeZone,
        public readonly array $hours,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            wid: (string) ($data['wid'] ?? ''),
            address: (string) ($data['address'] ?? ''),
            email: (string) ($data['email'] ?? ''),
            categories: self::many(BusinessCategory::class, $data['categories'] ?? null),
            options: array_map('strval', array_filter(self::map($data['options'] ?? null), 'is_scalar')),
            hoursTimeZone: (string) ($data['hours_time_zone'] ?? ''),
            hours: self::many(BusinessHours::class, $data['hours'] ?? null),
        );
    }
}
