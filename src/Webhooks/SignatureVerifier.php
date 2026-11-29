<?php

declare(strict_types=1);

namespace Whappy\Webhooks;

use Whappy\Exceptions\SignatureVerificationException;

/**
 * Verificação da assinatura de webhooks do Whappy.
 *
 * O Whappy assina cada entrega com:
 *
 *     X-Webhook-Timestamp = unix seconds do envio (muda a cada tentativa)
 *     X-Webhook-Signature = hex( HMAC-SHA256( "{X-Webhook-Timestamp}.{corpo bruto}", secret ) )
 *
 * onde `secret` é o `whsec_…` do webhook e o corpo é exatamente os bytes
 * enviados. A verificação recomputa o HMAC sobre os bytes recebidos — NUNCA
 * re-serialize o JSON — e compara em tempo constante. Depois rejeita
 * timestamps fora da janela de tolerância (proteção contra replay), nos dois
 * sentidos (passado e futuro).
 *
 * Algoritmo deliberadamente simples, trivial de reimplementar em qualquer
 * linguagem.
 */
final class SignatureVerifier
{
    /** Header com a assinatura (hex minúsculo, 64 caracteres). */
    public const string SIGNATURE_HEADER = 'X-Webhook-Signature';

    /** Header com o timestamp (unix seconds) usado na assinatura. */
    public const string TIMESTAMP_HEADER = 'X-Webhook-Timestamp';

    /** Tolerância padrão do timestamp, em segundos (5 minutos). */
    public const int DEFAULT_TOLERANCE = 300;

    /**
     * Calcula a assinatura esperada — o mesmo cálculo feito pelo Whappy no envio.
     */
    public static function sign(string $payload, string|int $timestamp, string $secret): string
    {
        return hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
    }

    /**
     * Verifica a assinatura. Não lança se válida.
     *
     * @param string     $payload   Corpo bruto da requisição (bytes exatos recebidos).
     * @param string     $signature Header `X-Webhook-Signature`.
     * @param string|int $timestamp Header `X-Webhook-Timestamp` (unix seconds).
     * @param string     $secret    Segredo do webhook (`whsec_…`).
     * @param int        $tolerance Janela do timestamp em segundos; `0` desliga a checagem.
     * @param int|null   $now       Instante de referência (para testes); default `time()`.
     *
     * @throws SignatureVerificationException
     */
    public static function verify(
        string $payload,
        string $signature,
        string|int $timestamp,
        string $secret,
        int $tolerance = self::DEFAULT_TOLERANCE,
        ?int $now = null,
    ): void {
        $signature = strtolower(trim($signature));
        $timestamp = trim((string) $timestamp);

        if ($signature === '') {
            throw new SignatureVerificationException('Header ' . self::SIGNATURE_HEADER . ' ausente.');
        }

        if ($timestamp === '' || !ctype_digit($timestamp)) {
            throw new SignatureVerificationException('Header ' . self::TIMESTAMP_HEADER . ' ausente ou inválido.');
        }

        // Usa o timestamp EXATAMENTE como recebido na string assinada (byte a byte).
        if (!hash_equals(self::sign($payload, $timestamp, $secret), $signature)) {
            throw new SignatureVerificationException(
                'Assinatura inválida: o corpo não confere com ' . self::SIGNATURE_HEADER . ' (payload adulterado ou segredo errado).',
            );
        }

        if ($tolerance > 0) {
            $age = ($now ?? time()) - (int) $timestamp;

            if (abs($age) > $tolerance) {
                throw new SignatureVerificationException(
                    "Timestamp fora da tolerância ({$age}s, limite ±{$tolerance}s): possível replay.",
                );
            }
        }
    }

    /** Versão booleana, sem exceção. */
    public static function isValid(
        string $payload,
        string $signature,
        string|int $timestamp,
        string $secret,
        int $tolerance = self::DEFAULT_TOLERANCE,
        ?int $now = null,
    ): bool {
        try {
            self::verify($payload, $signature, $timestamp, $secret, $tolerance, $now);

            return true;
        } catch (SignatureVerificationException) {
            return false;
        }
    }
}
