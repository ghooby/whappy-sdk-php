<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Whappy\Config;
use Whappy\Enums\EventTopic;
use Whappy\Enums\EventType;

final class ConfigTest extends TestCase
{
    public function test_defaults(): void
    {
        $config = new Config('key');

        self::assertSame('https://api.whappy.dev/v1', $config->baseUrl);
        self::assertNull($config->instanceId);
        self::assertSame(2, $config->maxRetries);
    }

    public function test_with_methods_return_copies(): void
    {
        $config = new Config('key', 'ins_a', maxRetries: 5, headers: ['X-A' => '1']);

        $other = $config->withInstance('ins_b')->withBaseUrl('http://localhost/v1/');

        self::assertSame('ins_a', $config->instanceId);
        self::assertSame('ins_b', $other->instanceId);
        self::assertSame('http://localhost/v1', $other->baseUrl);
        self::assertSame(5, $other->maxRetries);
        self::assertSame(['X-A' => '1'], $other->headers);
    }

    public function test_event_enums_mirror_platform_catalog(): void
    {
        // Tamanho do catálogo da plataforma quando os enums foram gerados.
        // Se a plataforma ganhar tipos/topics, atualize os enums e esta contagem.
        self::assertCount(32, EventType::cases());
        self::assertCount(215, EventTopic::cases());
        self::assertSame(EventTopic::ContactNewText, EventTopic::from('contact:new/text'));
        self::assertSame(EventType::StatusUpdated, EventType::from('status.updated'));
        self::assertSame(EventTopic::WhappyStatusPosted, EventTopic::from('whappy:status/posted'));

        // Os topics `user:*` saíram do catálogo.
        foreach (EventTopic::cases() as $topic) {
            self::assertStringStartsNotWith('user:', $topic->value);
        }
    }
}
