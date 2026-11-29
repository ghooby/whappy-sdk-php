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
