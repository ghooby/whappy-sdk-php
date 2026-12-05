<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * Opções comuns a todo envio (`POST /messages/*`, menos `/messages/reaction`).
 *
 * Ordem no Whappy: espera `delay` → mostra "digitando…" (ou "gravando áudio",
 * no voice) por `composing` → envia. Ambos em milissegundos e opcionais: sem
 * `delay`, é sorteado entre 0 e 5000; sem `composing`, é calculado pelo tamanho
 * da mensagem (no voice, acompanha a duração do áudio). `composing` mínimo 1000.
 *
 * `forwarded: true` faz a mensagem chegar marcada como "Encaminhada" (o
 * contador fica em 1, nunca "encaminhada com frequência"). A Whappy não guarda
 * conteúdo, então encaminhar é reenviar o texto/mídia com essa marca.
 */
final class SendOptions
{
    public function __construct(
        public readonly ?int $delay = null,
        public readonly ?int $composing = null,
        public readonly ?Quote $quoted = null,
        public readonly ?bool $forwarded = null,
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

        if ($this->forwarded !== null) {
            $data['forwarded'] = $this->forwarded;
        }

        return $data;
    }
}
