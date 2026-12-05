<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * Corpos de resposta copiados dos exemplos do OpenAPI do Whappy.
 */
final class Fixtures
{
    /** @return array<string,mixed> */
    public static function message(string $type = 'text', string $status = 'queued'): array
    {
        return [
            'data' => [
                'id'           => 'msg_01j9x8k2m3n4p5q6r7s8t9v0w1',
                'object'       => 'message',
                'type'         => $type,
                'to'           => '5514996123456@s.whatsapp.net',
                'context'      => null,
                'status'       => $status,
                'code'         => null,
                'wid'          => 'WID_A1B2C3D4E5F6G7H8',
                'metadata'     => null,
                'expires_at'   => null,
                'ready_at'     => '2026-08-12T23:35:50.000000Z',
                'processed_at' => null,
                'queued_at'    => '2026-08-12T23:35:50.000000Z',
                'sending_at'   => null,
                'sent_at'      => null,
                'delivered_at' => null,
                'failed_at'    => null,
                'canceled_at'  => null,
                'created_at'   => '2026-08-12T23:35:50.000000Z',
                'updated_at'   => '2026-08-12T23:35:50.000000Z',
                'instance'     => ['id' => 'ins_01j9x8k2m3n4p5q6r7s8t9v0w1', 'object' => 'instance'],
            ],
            'code' => 'SUCCESS',
        ];
    }

    /** @return array<string,mixed> */
    public static function instance(): array
    {
        return [
            'id'              => 'ins_01j9x8k2m3n4p5q6r7s8t9v0w1',
            'object'          => 'instance',
            'name'            => 'Atendimento',
            'phone'           => null,
            'device'          => null,
            'jid'             => null,
            'lid'             => null,
            'profile_name'    => null,
            'profile_picture' => null,
            'type'            => 'personal',
            'status'          => 'created',
            'paired_at'       => null,
            'connected_at'    => null,
            'disconnected_at' => null,
            'banned_at'       => null,
            'ban_expires_at'  => null,
            'created_at'      => '2026-08-12T23:35:50.000000Z',
            'updated_at'      => '2026-08-12T23:35:50.000000Z',
        ];
    }

    /** @return array<string,mixed> */
    public static function health(): array
    {
        return [
            'code' => 'SUCCESS',
            'data' => [
                'health' => [
                    'state'      => 'ready',
                    'can'        => ['send' => true],
                    'connection' => ['connected' => true, 'paired' => true, 'unstable' => false],
                    'sync'       => ['active' => false, 'elapsed' => 0, 'pending' => [], 'history_blobs_pending' => 0],
                    'session'    => [
                        'id'       => 'sess_01j9x8k2m3n4p5q6r7s8t9v0w1',
                        'uptime'   => 734521,
                        'drops'    => 0,
                        'events'   => ['live' => 42, 'offline' => 3, 'history' => 0, 'resync' => 0],
                        'messages' => ['live' => 18, 'offline' => 1, 'history' => 0, 'outgoing' => 9],
                    ],
                    'instance' => [
                        'status'            => 'connected',
                        'paired_at'         => '2026-07-01T14:22:10.000000Z',
                        'last_connected_at' => '2026-08-12T22:10:03.000000Z',
                        'banned_at'         => null,
                        'ban_expires_at'    => null,
                    ],
                ],
            ],
        ];
    }

    /** @return array<string,mixed> */
    public static function person(string $phone = '5514996123456'): array
    {
        return [
            'wid'   => $phone . '@s.whatsapp.net',
            'jid'   => $phone . '@s.whatsapp.net',
            'lid'   => '123456789012345@lid',
            'phone' => $phone,
            'name'  => 'Maria',
            'kind'  => 'contact',
            'self'  => false,
        ];
    }

    /** @return array<string,mixed> */
    public static function participant(string $participation = 'member'): array
    {
        return [
            'jid'           => '5514996123456@s.whatsapp.net',
            'lid'           => '123456789012345@lid',
            'phone'         => '5514996123456',
            'name'          => 'Maria',
            'self'          => false,
            'participation' => $participation,
        ];
    }

    /** @return array<string,mixed> */
    public static function group(string $type = 'regular'): array
    {
        return [
            'wid'                => '120363000000000000@g.us',
            'owner'              => self::person(),
            'type'               => $type,
            'participation'      => 'admin',
            'name'               => 'Equipe',
            'description'        => 'Grupo da equipe',
            'announce'           => false,
            'hidden'             => false,
            'locked'             => true,
            'restricted'         => false,
            'approval'           => true,
            'message_expiration' => ['enabled' => true, 'expiration' => 604800, 'duration' => '7d'],
            'parent_wid'         => '',
            'created_at'         => '2026-08-12T23:35:50.000000Z',
            'participants'       => [self::participant('owner'), self::participant()],
        ];
    }

    /**
     * @param array<string,mixed> $overrides
     *
     * @return array<string,mixed>
     */
    public static function storedFile(array $overrides = []): array
    {
        return [
            'id'           => 'fil_01k9x2q8m4n6p7r3s5t2v8w0yz',
            'object'       => 'file',
            'name'         => 'catalogo.jpg',
            'type'         => 'image',
            'preset'       => 'original',
            'mime'         => 'image/jpeg',
            'extension'    => 'jpg',
            'size'         => 3,
            'hash'         => 'ba7816bf8f01cfea414140de5dae2223b00361a396177a9cb410ff61f20015ad',
            'source'       => 'upload',
            'status'       => 'pending',
            'url'          => null,
            'properties'   => null,
            'thumbnail'    => null,
            'variants'     => [],
            'expires_at'   => null,
            'processed_at' => null,
            'created_at'   => '2026-12-05T14:01:58.000000Z',
            ...$overrides,
        ];
    }

    /** @return array<string,mixed> */
    public static function webhook(): array
    {
        return [
            'id'         => 'whk_01j9x8k2m3n4p5q6r7s8t9v0w1',
            'object'     => 'webhook',
            'name'       => 'Minha integração',
            'url'        => 'https://exemplo.com/whappy',
            'events'     => ['contact:new/*', 'whappy:message/failed'],
            'secret'     => 'whsec_abc123',
            'enabled'    => true,
            'type'       => 'scoped',
            'instances'  => ['ins_01j9x8k2m3n4p5q6r7s8t9v0w1'],
            'created_at' => '2026-08-12T23:35:50.000000Z',
            'updated_at' => '2026-08-12T23:35:50.000000Z',
        ];
    }

    /** @return array<string,mixed> */
    public static function delivery(): array
    {
        return [
            'id'            => 'dlv_01j9x8k2m3n4p5q6r7s8t9v0w1',
            'object'        => 'delivery',
            'source'        => 'automatic',
            'code'          => 500,
            'success'       => false,
            'duration'      => 231,
            'attempt'       => 2,
            'error'         => null,
            'response_body' => 'Internal Server Error',
            'event'         => ['id' => 'evt_01j9x8k2m3n4p5q6r7s8t9v0w1', 'type' => 'message.received', 'topic' => 'contact:new/text'],
            'created_at'    => '2026-08-12T23:35:50.000000Z',
            'updated_at'    => '2026-08-12T23:35:51.000000Z',
        ];
    }

    /**
     * Envelope paginado (`data` lista + `meta` + `links`).
     *
     * @param list<array<string,mixed>> $items
     *
     * @return array<string,mixed>
     */
    public static function page(array $items, string $path, int $currentPage = 1, int $lastPage = 1): array
    {
        return [
            'code' => 'SUCCESS',
            'data' => $items,
            'meta' => [
                'current_page' => $currentPage,
                'last_page'    => $lastPage,
                'per_page'     => 24,
                'total'        => count($items),
                'from'         => $items === [] ? null : 1,
                'to'           => $items === [] ? null : count($items),
                'path'         => 'https://api.whappy.dev/v1' . $path,
            ],
            'links' => [
                'first' => 'https://api.whappy.dev/v1' . $path . '?page=1',
                'last'  => 'https://api.whappy.dev/v1' . $path . '?page=' . $lastPage,
                'prev'  => null,
                'next'  => $currentPage < $lastPage ? 'https://api.whappy.dev/v1' . $path . '?page=' . ($currentPage + 1) : null,
            ],
        ];
    }

    /** @return array<string,mixed> */
    public static function preferences(): array
    {
        return [
            'history'      => true,
            'history_full' => false,
            'download'     => ['mode' => 'async'],
            'online'       => ['enabled' => false],
            'read'         => ['messages' => 'on_demand', 'status' => 'off'],
            'calls'        => ['reject' => true, 'message' => 'Não atendemos ligações.'],
        ];
    }

    /**
     * Vetores de assinatura gerados pelo mesmo código que assina os webhooks
     * no Whappy (tests/Fixtures/webhook-vectors.json).
     *
     * @return list<array{name:string,secret:string,timestamp:string,attempt:string,payload:string,signature:string}>
     */
    public static function webhookVectors(): array
    {
        $json = json_decode((string) file_get_contents(__DIR__ . '/../Fixtures/webhook-vectors.json'), true);

        /** @var list<array{name:string,secret:string,timestamp:string,attempt:string,payload:string,signature:string}> */
        return $json['vectors'];
    }
}
