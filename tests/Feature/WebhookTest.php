<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\Fixtures;
use Whappy\Enums\Environment;
use Whappy\Enums\EventTopic;
use Whappy\Enums\EventType;
use Whappy\Exceptions\SignatureVerificationException;
use Whappy\Webhook;
use Whappy\Webhooks\Event;
use Whappy\Webhooks\SignatureVerifier;
use Whappy\Webhooks\WebhookHandler;

/**
 * Os vetores em tests/Fixtures/webhook-vectors.json foram gerados executando
 * o mesmo código que assina os webhooks no Whappy. Um porte para outra linguagem
 * deve passar nesses mesmos vetores.
 */
final class WebhookTest extends TestCase
{
    /** @return array<string,array{0:array{name:string,secret:string,timestamp:string,attempt:string,payload:string,signature:string}}> */
    public static function vectors(): array
    {
        $cases = [];

        foreach (Fixtures::webhookVectors() as $vector) {
            $cases[$vector['name']] = [$vector];
        }

        return $cases;
    }

    /** @param array{name:string,secret:string,timestamp:string,attempt:string,payload:string,signature:string} $v */
    #[DataProvider('vectors')]
    public function test_platform_vectors_sign_identically(array $v): void
    {
        self::assertSame($v['signature'], SignatureVerifier::sign($v['payload'], $v['timestamp'], $v['secret']));
        self::assertTrue(SignatureVerifier::isValid($v['payload'], $v['signature'], $v['timestamp'], $v['secret'], now: (int) $v['timestamp']));
    }

    /** @param array{name:string,secret:string,timestamp:string,attempt:string,payload:string,signature:string} $v */
    #[DataProvider('vectors')]
    public function test_platform_vectors_reject_tampering(array $v): void
    {
        $now = (int) $v['timestamp'];

        self::assertFalse(SignatureVerifier::isValid($v['payload'] . ' ', $v['signature'], $v['timestamp'], $v['secret'], now: $now), 'corpo alterado');
        self::assertFalse(SignatureVerifier::isValid($v['payload'], $v['signature'], (string) ($now + 1), $v['secret'], now: $now), 'timestamp alterado');
        self::assertFalse(SignatureVerifier::isValid($v['payload'], $v['signature'], $v['timestamp'], $v['secret'] . 'x', now: $now), 'segredo errado');
        // Re-serializar o JSON pode mudar os bytes (o Whappy escapa / e unicode): aí tem que falhar.
        $reencoded = (string) json_encode(json_decode($v['payload'], true), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($reencoded !== $v['payload']) {
            self::assertFalse(SignatureVerifier::isValid($reencoded, $v['signature'], $v['timestamp'], $v['secret'], now: $now), 'JSON re-serializado');
        }
    }

    public function test_construct_event_from_headers_with_contact_message(): void
    {
        $v = Fixtures::webhookVectors()[0];

        $event = (new WebhookHandler($v['secret']))->constructEventFromHeaders($v['payload'], [
            'x-webhook-signature' => [$v['signature']],
            'X-Webhook-Timestamp' => $v['timestamp'],
            'X-WEBHOOK-ATTEMPT'   => $v['attempt'],
        ], now: (int) $v['timestamp'] + 10);

        self::assertSame('evt_01jdx8k2m3n4p5q6r7s8t9v0w1', $event->id);
        self::assertSame(EventType::MessageReceived, $event->type);
        self::assertSame(EventTopic::ContactNewText, $event->topic);
        self::assertTrue($event->is(EventType::MessageReceived));
        self::assertTrue($event->isTopic('contact:new/text', EventTopic::GroupNewText));
        self::assertFalse($event->isTopic(EventTopic::GroupNewText));
        self::assertSame(Environment::Live, $event->environment);
        self::assertSame('ins_01j9x8k2m3n4p5q6r7s8t9v0w1', $event->instance);
        self::assertSame('2026-11-29T12:00:00+00:00', $event->occurredAt?->format(DATE_ATOM));
        self::assertSame(1795953600, $event->timestamp);
        self::assertSame(1, $event->attempt);
        self::assertSame('Olá, ação & reação — https://whappy.dev/docs 🚀', $event->payload['text']);
    }

    public function test_event_without_instance(): void
    {
        $v = Fixtures::webhookVectors()[1];

        $event = Webhook::constructEvent($v['payload'], $v['signature'], $v['timestamp'], $v['secret'], tolerance: 0);

        self::assertSame(EventType::InviteCreated, $event->type);
        self::assertSame(Environment::Test, $event->environment);
        self::assertNull($event->instance);
        self::assertNull($event->attempt);
        self::assertSame(['email' => 'pessoa@exemplo.com', 'roles' => ['admin']], $event->payload);
    }

    public function test_rejects_old_and_future_timestamps(): void
    {
        $v   = Fixtures::webhookVectors()[0];
        $now = (int) $v['timestamp'];

        $handler = new WebhookHandler($v['secret'], tolerance: 300);

        $handler->constructEvent($v['payload'], $v['signature'], $v['timestamp'], now: $now + 300);
        $handler->constructEvent($v['payload'], $v['signature'], $v['timestamp'], now: $now - 300);

        foreach ([$now + 301, $now - 301] as $instant) {
            try {
                $handler->constructEvent($v['payload'], $v['signature'], $v['timestamp'], now: $instant);
                self::fail('Esperava rejeição por timestamp em ' . $instant);
            } catch (SignatureVerificationException $e) {
                self::assertStringContainsString('tolerância', $e->getMessage());
            }
        }

        // tolerância 0 desliga a checagem
        $event = $handler->withTolerance(0)->constructEvent($v['payload'], $v['signature'], $v['timestamp'], now: $now + 86_400);
        self::assertSame('evt_01jdx8k2m3n4p5q6r7s8t9v0w1', $event->id);
    }

    public function test_accepts_uppercase_hex_and_surrounding_whitespace(): void
    {
        $v = Fixtures::webhookVectors()[0];

        self::assertTrue(SignatureVerifier::isValid($v['payload'], ' ' . strtoupper($v['signature']) . "\n", ' ' . $v['timestamp'], $v['secret'], tolerance: 0));
    }

    /** @return array<string,array{0:string,1:string,2:string}> */
    public static function badHeaders(): array
    {
        return [
            'assinatura vazia'     => ['', '1796040000', 'X-Webhook-Signature ausente'],
            'timestamp vazio'      => ['abc', '', 'X-Webhook-Timestamp ausente ou inválido'],
            'timestamp não-número' => ['abc', '17960400.5', 'X-Webhook-Timestamp ausente ou inválido'],
        ];
    }

    #[DataProvider('badHeaders')]
    public function test_rejects_missing_or_malformed_headers(string $signature, string $timestamp, string $message): void
    {
        $this->expectException(SignatureVerificationException::class);
        $this->expectExceptionMessage($message);

        SignatureVerifier::verify('{}', $signature, $timestamp, 'whsec_x');
    }

    public function test_rejects_validly_signed_non_json_body(): void
    {
        $ts  = '1796040000';
        $sig = SignatureVerifier::sign('not json', $ts, 'whsec_x');

        $this->expectException(SignatureVerificationException::class);
        $this->expectExceptionMessage('JSON');

        (new WebhookHandler('whsec_x'))->constructEvent('not json', $sig, $ts, now: 1796040000);
    }

    public function test_construct_from_stored_payload_without_signature(): void
    {
        $v = Fixtures::webhookVectors()[0];

        $fromString = Webhook::constructFrom($v['payload']);
        $fromArray  = Event::constructFrom((array) json_decode($v['payload'], true));

        self::assertSame($fromString->id, $fromArray->id);
        self::assertSame('contact:new/text', $fromString->topicString);
    }

    public function test_unknown_type_and_topic_are_preserved_as_strings(): void
    {
        $event = Event::fromArray(['id' => 'evt_1', 'type' => 'future.thing', 'topic' => 'future:thing', 'payload' => []]);

        self::assertNull($event->type);
        self::assertNull($event->topic);
        self::assertSame('future.thing', $event->typeString);
        self::assertSame('future:thing', $event->topicString);
        self::assertTrue($event->is('future.thing'));
    }
}
