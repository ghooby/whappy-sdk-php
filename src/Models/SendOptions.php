<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * Opções comuns a todo envio (`POST /messages/*`).
 *
 * Ordem no Whappy: espera `delay` → mostra "digitando…" (ou "gravando áudio",
 * no voice) por `composing` → envia. Ambos em milissegundos e opcionais: sem
 * `delay`, é sorteado entre 0 e 5000; sem `composing`, é calculado pelo tamanho
 * da mensagem (no voice, acompanha a duração do áudio). `composing` mínimo 1000.
 */
final class SendOptions
{
    public function __construct(
        public readonly ?int $delay = null,
        public readonly ?int $composing = null,
        public readonly ?Quote $quoted = null,
    ) {}

    /**
     * Campos para mesclar no corpo da requisição (omite os nulos).
     *
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        $data = [];

        if ($this->delay !== null) {
            $data['delay'] = $this->delay;
        }

        if ($this->composing !== null) {
            $data['composing'] = $this->composing;
        }

        if ($this->quoted !== null) {
            $data['quoted'] = $this->quoted->toArray();
        }

        return $data;
    }
}
