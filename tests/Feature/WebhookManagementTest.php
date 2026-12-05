<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\Fixtures;
use Tests\Support\TestCase;
use Whappy\Enums\DeliverySource;
use Whappy\Enums\EventTopic;
use Whappy\Enums\WebhookType;
use Whappy\Exceptions\NotFoundException;
use Whappy\Exceptions\ValidationException;

/**
 * `/webhooks/*` — gerenciamento pela API Key. Nenhuma rota exige instância.
 */
final class WebhookManagementTest extends TestCase
{
    private const string ID = 'whk_01j9x8k2m3n4p5q6r7s8t9v0w1';

    public function test_works_without_instance(): void
    {
        $this->transport->push(Fixtures::page([Fixtures::webhook()], '/webhooks'));

        $page = $this->whappy(instanceId: null)->webhooks->list(page: 2, limit: 10);

        $this->assertLastRequest('GET', '/webhooks?page=2&limit=10', withInstance: false);
        $webhook = $page->items[0];
        self::assertSame(self::ID, $webhook->id);
        self::assertSame('whsec_abc123', $webhook->secret);
        self::assertSame(WebhookType::Scoped, $webhook->type);
        self::assertSame(['contact:new/*', 'whappy:message/failed'], $webhook->events);
        self::assertSame(['ins_01j9x8k2m3n4p5q6r7s8t9v0w1'], $webhook->instances);
        self::assertTrue($webhook->enabled);
    }

    public function test_create_accepts_topics_and_wildcards(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => Fixtures::webhook()], 201);

        $webhook = $this->whappy(instanceId: null)->webhooks->create(
            'Minha integração',
            'https://exemplo.com/whappy',
            ['contact:new/*', EventTopic::WhappyMessageFailed],
            type: WebhookType::Scoped,
            instances: ['ins_01j9x8k2m3n4p5q6r7s8t9v0w1'],
        );

        $this->assertLastRequest('POST', '/webhooks', [
            'name'      => 'Minha integração',
            'url'       => 'https://exemplo.com/whappy',
            'events'    => ['contact:new/*', 'whappy:message/failed'],
            'type'      => 'scoped',
            'instances' => ['ins_01j9x8k2m3n4p5q6r7s8t9v0w1'],
        ], withInstance: false);
        self::assertSame('2026-08-12T23:35:50+00:00', $webhook->createdAt?->format(DATE_ATOM));
    }

    public function test_get_update_delete_rotate(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => Fixtures::webhook()])
            ->push(['code' => 'SUCCESS', 'data' => Fixtures::webhook()])
            ->push(['code' => 'SUCCESS', 'data' => null])
            ->push(['code' => 'SUCCESS', 'data' => ['secret' => 'whsec_new'] + Fixtures::webhook()]);
        $whappy = $this->whappy();

        $whappy->webhooks->get(self::ID);
        $this->assertLastRequest('GET', '/webhooks/' . self::ID, withInstance: true);

        $whappy->webhooks->update(self::ID, enabled: false, instances: []);
        $this->assertLastRequest('PATCH', '/webhooks/' . self::ID, ['enabled' => false, 'instances' => []]);

        $whappy->webhooks->delete(self::ID);
        $this->assertLastRequest('DELETE', '/webhooks/' . self::ID);

        $rotated = $whappy->webhooks->rotateSecret(self::ID);
        $this->assertLastRequest('POST', '/webhooks/' . self::ID . '/secret');
        self::assertSame('whsec_new', $rotated->secret);
    }

    public function test_deliveries_and_resend(): void
    {
        $this->transport->push(Fixtures::page([Fixtures::delivery()], '/webhooks/' . self::ID . '/deliveries'))
            ->push(['code' => 'SUCCESS', 'data' => [['id' => 'evt_01j9x8k2m3n4p5q6r7s8t9v0w1', 'type' => 'message.received', 'topic' => 'contact:new/text']]]);
        $whappy = $this->whappy(instanceId: null);

        $page = $whappy->webhooks->deliveries(self::ID, limit: 100);
        $this->assertLastRequest('GET', '/webhooks/' . self::ID . '/deliveries?limit=100', withInstance: false);

        $delivery = $page->items[0];
        self::assertSame(DeliverySource::Automatic, $delivery->source);
        self::assertSame(500, $delivery->code);
        self::assertFalse($delivery->success);
        self::assertSame(231, $delivery->duration);
        self::assertSame(2, $delivery->attempt);
        self::assertSame('Internal Server Error', $delivery->responseBody);
        self::assertSame('evt_01j9x8k2m3n4p5q6r7s8t9v0w1', $delivery->event?->id);
        self::assertSame('contact:new/text', $delivery->event->topic);

        $events = $whappy->webhooks->resend(self::ID, ['evt_01j9x8k2m3n4p5q6r7s8t9v0w1']);
        $this->assertLastRequest('POST', '/webhooks/' . self::ID . '/resend', ['events' => ['evt_01j9x8k2m3n4p5q6r7s8t9v0w1']], withInstance: false);
        self::assertSame('message.received', $events[0]->type);
    }

    public function test_errors(): void
    {
        $this->transport->push(['code' => 'WEBHOOK_LIMIT_EXCEEDED', 'message' => 'Limit exceeded.'], 422)
            ->push(['code' => 'NOT_FOUND', 'message' => 'Not found.'], 404);
        $whappy = $this->whappy(instanceId: null);

        try {
            $whappy->webhooks->create('x', 'https://x.dev', ['*']);
            self::fail('Esperava ValidationException');
        } catch (ValidationException $e) {
            self::assertSame('WEBHOOK_LIMIT_EXCEEDED', $e->errorCode);
        }

        $this->expectException(NotFoundException::class);
        $whappy->webhooks->get('whk_outra_org');
    }
}
