<?php

declare(strict_types=1);

namespace Whappy\Webhooks;

use Whappy\Exceptions\SignatureVerificationException;

/**
 * Recebe e valida webhooks do Whappy, devolvendo um {@see Event} confiável.
 *
 * Guarda o segredo do webhook (`whsec_…`) e a tolerância — um handler por
 * webhook cadastrado (cada um tem seu segredo). Você passa o corpo bruto e os
 * headers explicitamente (nada de ler superglobais):
 *
 * ```php
 * $handler = new WebhookHandler('whsec_abc123');
 *
 * $event = $handler->constructEventFromHeaders($request->getContent(), $request->headers->all());
 *
 * match ($event->type) {
 *     EventType::MessageReceived => handleIncoming($event->payload),
 *     EventType::MessageStatus   => updateStatus($event->payload),
 *     default                    => null,
 * };
 * ```
 */
final class WebhookHandler
{
    /** Header com o número da tentativa de entrega (1, 2, …). */
    public const string ATTEMPT_HEADER = 'X-Webhook-Attempt';

    public function __construct(
        private readonly string $secret,
        private readonly int $tolerance = SignatureVerifier::DEFAULT_TOLERANCE,
    ) {}

    /** Cópia com outra tolerância (segundos; `0` desliga). */
    public function withTolerance(int $seconds): self
    {
        return new self($this->secret, $seconds);
    }

    /**
     * Valida a assinatura e constrói o {@see Event}.
     *
     * @param string     $payload   Corpo bruto da requisição.
     * @param string     $signature Header `X-Webhook-Signature`.
     * @param string|int $timestamp Header `X-Webhook-Timestamp`.
     * @param int|null   $attempt   Header `X-Webhook-Attempt` (opcional).
     * @param int|null   $now       Instante de referência (para testes); default `time()`.
     *
     * @throws SignatureVerificationException Se a assinatura/timestamp não conferem ou o corpo não é JSON.
     */
    public function constructEvent(
        string $payload,
        string $signature,
        string|int $timestamp,
        ?int $attempt = null,
        ?int $now = null,
    ): Event {
        SignatureVerifier::verify($payload, $signature, $timestamp, $this->secret, $this->tolerance, $now);

        $data = json_decode($payload, true);

        if (!is_array($data)) {
            throw new SignatureVerificationException('Corpo do webhook não é um JSON válido.');
        }

        /** @var array<string,mixed> $data */
        return Event::fromArray($data)->withAttempt($attempt);
    }

    /**
     * Constrói o evento a partir de um mapa de headers (framework-agnóstico).
     *
     * @param array<string,string|list<string>> $headers Nomes case-insensitive.
     *
     * @throws SignatureVerificationException
     */
    public function constructEventFromHeaders(string $payload, array $headers, ?int $now = null): Event
    {
        $normalized = [];

        foreach ($headers as $name => $value) {
            $normalized[strtolower((string) $name)] = is_array($value) ? (string) ($value[0] ?? '') : (string) $value;
        }

        $attempt = $normalized[strtolower(self::ATTEMPT_HEADER)] ?? null;

        return $this->constructEvent(
            $payload,
            $normalized[strtolower(SignatureVerifier::SIGNATURE_HEADER)] ?? '',
            $normalized[strtolower(SignatureVerifier::TIMESTAMP_HEADER)] ?? '',
            $attempt !== null && is_numeric($attempt) ? (int) $attempt : null,
            $now,
        );
    }
}
