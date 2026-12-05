<?php

declare(strict_types=1);

namespace Whappy\Models;

use Whappy\Enums\DownloadMode;
use Whappy\Enums\ReadMode;

/**
 * Preferências da instância: lidas em `GET /preferences` e enviadas no
 * pareamento (`pairing->scan()`/`code()`) ou em `PATCH /preferences`.
 *
 * Na escrita, só os campos não nulos vão no corpo — e só eles mudam:
 *
 * ```php
 * $whappy->preferences->update(new Preferences(callsReject: true, readStatus: ReadMode::Off));
 * ```
 *
 * Quando passa a valer: `downloadMode`, `readMessages`, `readStatus`,
 * `callsReject` e `callsMessage` na hora; `onlineEnabled` na próxima conexão;
 * `history` e `historyFull` no próximo pareamento.
 */
final class Preferences extends Model
{
    /**
     * @param bool|null         $history       Importa o histórico de conversas.
     * @param bool|null         $historyFull   Histórico completo em vez do recente (só junto com `history`).
     * @param DownloadMode|null $downloadMode  Download automático de mídia recebida.
     * @param bool|null         $onlineEnabled Aparece online para os contatos.
     * @param ReadMode|null     $readMessages  Quando marcar mensagens recebidas como lidas.
     * @param ReadMode|null     $readStatus    Quando marcar status como vistos (sem `OnDemand`).
     * @param bool|null         $callsReject   Recusa sozinho toda chamada individual.
     * @param string|null       $callsMessage  Texto enviado a quem ligou depois da recusa (`''` não envia nada).
     */
    public function __construct(
        public readonly ?bool $history = null,
        public readonly ?bool $historyFull = null,
        public readonly ?DownloadMode $downloadMode = null,
        public readonly ?bool $onlineEnabled = null,
        public readonly ?ReadMode $readMessages = null,
        public readonly ?ReadMode $readStatus = null,
        public readonly ?bool $callsReject = null,
        public readonly ?string $callsMessage = null,
    ) {}

    public static function fromArray(array $data): static
    {
        $download = self::map($data['download'] ?? null);
        $online   = self::map($data['online'] ?? null);
        $read     = self::map($data['read'] ?? null);
        $calls    = self::map($data['calls'] ?? null);

        return new self(
            history: isset($data['history']) ? self::bool($data['history']) : null,
            historyFull: isset($data['history_full']) ? self::bool($data['history_full']) : null,
            downloadMode: self::enum(DownloadMode::class, $download['mode'] ?? null),
            onlineEnabled: isset($online['enabled']) ? self::bool($online['enabled']) : null,
            readMessages: self::enum(ReadMode::class, $read['messages'] ?? null),
            readStatus: self::enum(ReadMode::class, $read['status'] ?? null),
            callsReject: isset($calls['reject']) ? self::bool($calls['reject']) : null,
            callsMessage: self::str($calls['message'] ?? null),
        );
    }

    /**
     * Corpo aninhado da API, só com os campos definidos.
     *
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'history'      => $this->history,
            'history_full' => $this->historyFull,
            'download'     => array_filter(['mode' => $this->downloadMode?->value], self::isSet(...)),
            'online'       => array_filter(['enabled' => $this->onlineEnabled], self::isSet(...)),
            'read'         => array_filter([
                'messages' => $this->readMessages?->value,
                'status'   => $this->readStatus?->value,
            ], self::isSet(...)),
            'calls' => array_filter([
                'reject'  => $this->callsReject,
                'message' => $this->callsMessage,
            ], self::isSet(...)),
        ], static fn(mixed $value): bool => $value !== null && $value !== []);
    }

    private static function isSet(mixed $value): bool
    {
        return $value !== null;
    }
}
