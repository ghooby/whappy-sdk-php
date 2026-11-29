<?php

declare(strict_types=1);

namespace Whappy\Exceptions;

use Whappy\Http\Response;

/**
 * 422 (ou 400) — corpo/parâmetros inválidos (`VALIDATION_FAILED`).
 *
 * Expõe o mapa `errors` (campo => lista de mensagens) do formato Laravel.
 */
final class ValidationException extends ApiException
{
    /** @var array<string,list<string>> */
    public readonly array $errors;

    public function __construct(string $message, int $status, ?string $errorCode = null, ?Response $response = null)
    {
        parent::__construct($message, $status, $errorCode, $response);

        $errors = [];

        try {
            $raw = $response?->json()['errors'] ?? [];
        } catch (WhappyException) {
            $raw = [];
        }

        if (is_array($raw)) {
            foreach ($raw as $field => $messages) {
                $errors[(string) $field] = array_values(array_map('strval', (array) $messages));
            }
        }

        $this->errors = $errors;
    }

    /**
     * Mensagens de erro de um campo específico.
     *
     * @return list<string>
     */
    public function errorsFor(string $field): array
    {
        return $this->errors[$field] ?? [];
    }
}
