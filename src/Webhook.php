<?php

declare(strict_types=1);

namespace Whappy;

use Whappy\Webhooks\Event;
use Whappy\Webhooks\SignatureVerifier;
use Whappy\Webhooks\WebhookHandler;

/**
 * Atalho estático para validar webhooks.
 *
 * ```php
 * use Whappy\Webhook;
 *
 * $event = Webhook::constructEvent(
 *     payload:   $request->getContent(),
 *     signature: $request->header('X-Webhook-Signature'),
 *     timestamp: $request->header('X-Webhook-Timestamp'),
 *     secret:    'whsec_...',
 * );
 * ```
 *
 * Para várias chamadas com o mesmo segredo, prefira um {@see WebhookHandler}.
 */
final class Webhook
{
    public const int DEFAULT_TOLERANCE = SignatureVerifier::DEFAULT_TOLERANCE;

    /**
     * Valida a assinatura e devolve o evento.
     *
     * @throws \Whappy\Exceptions\SignatureVerificationException
     */
    public static function constructEvent(
        string $payload,
        string $signature,
        string|int $timestamp,
        string $secret,
        int $tolerance = self::DEFAULT_TOLERANCE,
    ): Event {
        return (new WebhookHandler($secret, $tolerance))->constructEvent($payload, $signature, $timestamp);
    }

    /**
     * Reconstrói o evento de um payload já persistido, **sem** verificar assinatura.
     *
     * Use no worker que processa a fila: verifique e salve o corpo cru na
     * recepção (com {@see constructEvent()}) e reprocesse depois a partir dele.
     *
     * @param array<string,mixed>|string $payload
     */
    public static function constructFrom(array|string $payload): Event
    {
        return Event::constructFrom($payload);
    }
}
