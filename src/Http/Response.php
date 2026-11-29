<?php

declare(strict_types=1);

namespace Whappy\Http;

use Whappy\Exceptions\WhappyException;

/**
 * Resposta HTTP crua, independente de transporte.
 *
 * Guarda status, headers normalizados (nome em minúsculas) e o corpo bruto.
 * A decodificação JSON é preguiçosa e memoizada.
 */
final class Response
{
    /** @var array<string,mixed>|null */
    private ?array $decoded = null;

    /**
     * @param int                  $status  Código de status HTTP.
     * @param array<string,string> $headers Headers com o nome em minúsculas.
     * @param string               $body    Corpo bruto (JSON, tipicamente).
     */
    public function __construct(
        public readonly int $status,
        public readonly array $headers,
        public readonly string $body,
    ) {}

    /**
     * Corpo decodificado como array associativo (`[]` se vazio).
     *
     * @return array<string,mixed>
     *
     * @throws WhappyException Se o corpo não for JSON de objeto.
     */
    public function json(): array
    {
        if ($this->decoded !== null) {
            return $this->decoded;
        }

        if (trim($this->body) === '') {
            return $this->decoded = [];
        }

        $decoded = json_decode($this->body, true);

        if (!is_array($decoded)) {
            throw new WhappyException('Resposta da API não é um JSON válido: ' . substr($this->body, 0, 200));
        }

        /** @var array<string,mixed> $decoded */
        return $this->decoded = $decoded;
    }

    /**
     * O envelope `data` da resposta (`[]` quando a rota não devolve `data`,
     * como `/connect`).
     *
     * @return array<string,mixed>
     */
    public function data(): array
    {
        $data = $this->json()['data'] ?? [];

        /** @var array<string,mixed> */
        return is_array($data) ? $data : [];
    }

    /** O AppCode de nível superior (`SUCCESS`, `INVALID_TOKEN`, …), se veio. */
    public function code(): ?string
    {
        $code = $this->json()['code'] ?? null;

        return is_string($code) ? $code : null;
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function successful(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }
}
