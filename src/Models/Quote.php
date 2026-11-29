<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * Responder (quote) a uma mensagem existente — campo `quoted` do envio.
 *
 * `message` é o WID da mensagem citada (`Message::$wid`). `participant` (JID ou
 * LID de quem mandou a citada) só importa em grupo; em DM é resolvido sozinho.
 */
final class Quote
{
    public function __construct(
        public readonly string $message,
        public readonly ?string $participant = null,
    ) {}

    /**
     * @return array{message:string,participant?:string}
     */
    public function toArray(): array
    {
        $data = ['message' => $this->message];

        if ($this->participant !== null) {
            $data['participant'] = $this->participant;
        }

        return $data;
    }
}
