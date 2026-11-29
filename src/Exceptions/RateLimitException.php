<?php

declare(strict_types=1);

namespace Whappy\Exceptions;

use Whappy\Http\Response;

/**
 * 429 — limite de requisições da chave estourado (120/min por API Key).
 *
 * Traz `retryAfter` (segundos) e o teto atual quando presentes nos headers.
 */
final class RateLimitException extends ApiException
{
    public readonly ?int $retryAfter;

    public readonly ?int $limit;

    public readonly ?int $remaining;

    public function __construct(string $message, int $status, ?string $errorCode = null, ?Response $response = null)
    {
        parent::__construct($message, $status, $errorCode, $response);

        $this->retryAfter = self::intHeader($response, 'retry-after');
        $this->limit      = self::intHeader($response, 'x-ratelimit-limit');
        $this->remaining  = self::intHeader($response, 'x-ratelimit-remaining');
    }

    private static function intHeader(?Response $response, string $name): ?int
    {
        $value = $response?->header($name);

        return $value !== null && is_numeric($value) ? (int) $value : null;
    }
}
