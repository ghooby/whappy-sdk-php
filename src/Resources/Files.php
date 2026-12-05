<?php

declare(strict_types=1);

namespace Whappy\Resources;

use Whappy\Enums\UploadType;
use Whappy\Exceptions\WhappyException;
use Whappy\Http\Request;
use Whappy\Models\Page;
use Whappy\Models\StoredFile;

/**
 * `/files/*` — storage da organização. Suba o arquivo uma vez e mande o `id`
 * (`fil_…`) no lugar da URL nos envios, em vez de reenviar os bytes.
 *
 * Arquivo é da organização: estas rotas NÃO exigem `X-Instance-ID`. Ler é
 * livre; reservar, processar, manter e apagar exigem `messages:write`.
 *
 * ```php
 * $file = $whappy->files->upload(file_get_contents('catalogo.jpg'), 'catalogo.jpg', UploadType::Image, 'image/jpeg');
 * $whappy->messages->image('5514996123456', $file->id);
 * ```
 */
final class Files extends Resource
{
    /**
     * Arquivos da organização, paginados, sem miniaturas. `GET /files`
     *
     * @return Page<StoredFile>
     */
    public function list(?int $page = null, ?int $limit = null): Page
    {
        return $this->fetchPage(Request::get('/files', query: ['page' => $page, 'limit' => $limit]), StoredFile::class);
    }

    /** Um arquivo, com status, miniatura e variantes. `GET /files/{id}` */
    public function get(string $id): StoredFile
    {
        return $this->fetch(Request::get($this->path($id)), StoredFile::class);
    }

    /**
     * Passo 1: reserva o arquivo. Devolve o arquivo (`pending`) e a URL
     * assinada pro `PUT` dos bytes, válida por 15 minutos. `POST /files`
     *
     * @param string $hash SHA-256 do conteúdo, em hexadecimal.
     * @param int    $size Tamanho em bytes.
     *
     * @return array{file: StoredFile, upload_url: string}
     */
    public function create(string $name, UploadType $type, string $mime, string $extension, string $hash, int $size): array
    {
        $json = $this->client->send(Request::post('/files', [
            'name'      => $name,
            'type'      => $type->value,
            'mime'      => $mime,
            'extension' => $extension,
            'hash'      => $hash,
            'size'      => $size,
        ]))->json();

        /** @var array<string,mixed> $data */
        $data = is_array($json['data'] ?? null) ? $json['data'] : [];
        $urls = is_array($json['urls'] ?? null) ? $json['urls'] : [];

        return [
            'file'       => StoredFile::fromArray($data),
            'upload_url' => is_string($urls['upload'] ?? null) ? $urls['upload'] : '',
        ];
    }

    /**
     * Passo 3: mede o arquivo, gera a miniatura e, com `$preset`
     * (`chat-sticker`, `chat-voice`…), a variante. Volta `processing`
     * (acompanhe por {@see get()}) ou `ready`. `POST /files/{id}/process`
     */
    public function process(string $id, ?string $preset = null): StoredFile
    {
        return $this->fetch(
            Request::post($this->path($id) . '/process', $preset !== null ? ['preset' => $preset] : null),
            StoredFile::class,
        );
    }

    /** Tira a validade (`expiresAt` vira `null`). `POST /files/{id}/keep` */
    public function keep(string $id): StoredFile
    {
        return $this->fetch(Request::post($this->path($id) . '/keep'), StoredFile::class);
    }

    /** Apaga o arquivo, a miniatura e as variantes. `DELETE /files/{id}` */
    public function delete(string $id): void
    {
        $this->call(Request::delete($this->path($id)));
    }

    /**
     * Os três passos numa chamada: calcula tamanho e SHA-256, reserva, manda os
     * bytes pra URL assinada e pede o processamento. Devolve o arquivo
     * (`processing` ou `ready`); o `id` já pode ir no envio.
     *
     * @param string      $content   Bytes do arquivo (ex.: `file_get_contents(...)`).
     * @param string|null $extension Sai do nome quando omitida.
     * @param string|null $preset    Preset do `/process`. Padrão `original`.
     *
     * @throws WhappyException Quando o storage recusa o `PUT` (URL vencida, por exemplo).
     */
    public function upload(
        string $content,
        string $name,
        UploadType $type,
        string $mime,
        ?string $extension = null,
        ?string $preset = null,
    ): StoredFile {
        $reservation = $this->create(
            $name,
            $type,
            $mime,
            $extension ?? strtolower(pathinfo($name, PATHINFO_EXTENSION)),
            hash('sha256', $content),
            strlen($content),
        );

        $this->client->put($reservation['upload_url'], $content, $mime);

        return $this->process($reservation['file']->id, $preset);
    }

    private function path(string $id): string
    {
        return '/files/' . self::segment($id);
    }
}
