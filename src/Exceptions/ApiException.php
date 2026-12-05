<?php

declare(strict_types=1);

namespace Whappy\Exceptions;

use Whappy\Http\Response;

/**
 * Erro devolvido pela API com corpo HTTP (status >= 400).
 *
 * O corpo de erro do Whappy é `{code, message, errors?}`: `code` é um AppCode
 * estável (ex.: `INSTANCE_NOT_FOUND`) e fica em {@see $errorCode}. Subclasses
 * especializam por status (400/422, 401, 403, 404, 409, 410, 429). Todas carregam a
 * {@see Response} crua para inspeção fina.
 */
class ApiException extends WhappyException
{
    public function __construct(
        string $message,
        public readonly int $status,
        public readonly ?string $errorCode = null,
        public readonly ?Response $response = null,
    ) {
        parent::__construct($message, $status);
    }

    /** Constrói a subclasse certa a partir da resposta de erro. */
    public static function fromResponse(Response $response): self
    {
        try {
            $json = $response->json();
        } catch (WhappyException) {
            $json = [];
        }

        $message = is_string($json['message'] ?? null) ? $json['message'] : self::defaultMessage($response->status);
        $code    = is_string($json['code'] ?? null) ? $json['code'] : null;

        return match ($response->status) {
            400, 422 => new ValidationException($message, $response->status, $code, $response),
            401      => new AuthenticationException($message, $response->status, $code, $response),
            403      => new PermissionException($message, $response->status, $code, $response),
            404      => new NotFoundException($message, $response->status, $code, $response),
            409      => new ConflictException($message, $response->status, $code, $response),
            410      => new GoneException($message, $response->status, $code, $response),
            429      => new RateLimitException($message, $response->status, $code, $response),
            default  => new self($message, $response->status, $code, $response),
        };
    }

    private static function defaultMessage(int $status): string
    {
        return $status >= 500
            ? 'Erro interno da API Whappy (' . $status . ').'
            : 'A API Whappy respondeu com erro ' . $status . '.';
    }
}
