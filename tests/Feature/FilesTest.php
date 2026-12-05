<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\Fixtures;
use Tests\Support\TestCase;
use Whappy\Enums\FileStatus;
use Whappy\Enums\UploadType;
use Whappy\Exceptions\PermissionException;
use Whappy\Exceptions\WhappyException;
use Whappy\Http\Response;

/**
 * `/files/*` — storage da organização. Nenhuma rota exige instância.
 */
final class FilesTest extends TestCase
{
    private const string ID = 'fil_01k9x2q8m4n6p7r3s5t2v8w0yz';

    public function test_upload_reserves_puts_without_api_key_and_processes(): void
    {
        $this->transport
            ->push(['code' => 'SUCCESS', 'data' => Fixtures::storedFile(), 'urls' => ['upload' => 'https://storage.test/files/abc.jpg?sig=1']], 201)
            ->pushRaw(new Response(200, [], ''))
            ->push(['code' => 'SUCCESS', 'data' => Fixtures::storedFile(['status' => 'processing'])], 202);

        $file = $this->whappy(instanceId: null)->files->upload('abc', 'Catalogo.JPG', UploadType::Image, 'image/jpeg');

        [$reserve, $put, $process] = $this->transport->calls;
        self::assertSame('https://api.whappy.dev/v1/files', $reserve['url']);
        self::assertSame([
            'name'      => 'Catalogo.JPG',
            'type'      => 'image',
            'mime'      => 'image/jpeg',
            'extension' => 'jpg',
            'hash'      => 'ba7816bf8f01cfea414140de5dae2223b00361a396177a9cb410ff61f20015ad',
            'size'      => 3,
        ], json_decode((string) $reserve['body'], true));
        self::assertSame('PUT', $put['method']);
        self::assertSame('https://storage.test/files/abc.jpg?sig=1', $put['url']);
        self::assertSame(['Content-Type' => 'image/jpeg'], $put['headers']);
        self::assertSame('abc', $put['body']);
        self::assertSame('https://api.whappy.dev/v1/files/' . self::ID . '/process', $process['url']);
        self::assertNull($process['body']);
        self::assertSame(FileStatus::Processing, $file->status);
    }

    public function test_upload_forwards_preset(): void
    {
        $this->transport
            ->push(['code' => 'SUCCESS', 'data' => Fixtures::storedFile(), 'urls' => ['upload' => 'https://storage.test/put']], 201)
            ->pushRaw(new Response(200, [], ''))
            ->push(['code' => 'SUCCESS', 'data' => Fixtures::storedFile(['status' => 'ready'])]);

        $this->whappy(instanceId: null)->files->upload('abc', 'oi.ogg', UploadType::Audio, 'audio/ogg', preset: 'chat-voice');

        $this->assertLastRequest('POST', '/files/' . self::ID . '/process', ['preset' => 'chat-voice'], withInstance: false);
    }

    public function test_upload_fails_when_storage_refuses(): void
    {
        $this->transport
            ->push(['code' => 'SUCCESS', 'data' => Fixtures::storedFile(), 'urls' => ['upload' => 'https://storage.test/put']], 201)
            ->pushRaw(new Response(403, [], '<Error>expired</Error>'));

        try {
            $this->whappy(instanceId: null)->files->upload("\x01", 'a.pdf', UploadType::Document, 'application/pdf');
            self::fail('Esperava WhappyException');
        } catch (WhappyException $error) {
            self::assertStringContainsString('HTTP 403', $error->getMessage());
        }

        self::assertCount(2, $this->transport->calls);
    }

    public function test_routes(): void
    {
        $files = $this->whappy(instanceId: null)->files;

        $this->transport->push(Fixtures::page([Fixtures::storedFile()], '/files'));
        $page = $files->list(page: 2);
        $this->assertLastRequest('GET', '/files?page=2', withInstance: false);
        self::assertSame(self::ID, $page->items[0]->id);

        $this->transport->push(['code' => 'SUCCESS', 'data' => Fixtures::storedFile(), 'urls' => ['upload' => 'https://storage.test/put']], 201);
        $reservation = $files->create('a.jpg', UploadType::Image, 'image/jpeg', 'jpg', str_repeat('ab', 32), 10);
        $this->assertLastRequest('POST', '/files', [
            'name' => 'a.jpg', 'type' => 'image', 'mime' => 'image/jpeg', 'extension' => 'jpg', 'hash' => str_repeat('ab', 32), 'size' => 10,
        ], withInstance: false);
        self::assertSame('https://storage.test/put', $reservation['upload_url']);
        self::assertSame(FileStatus::Pending, $reservation['file']->status);

        $this->transport->push(['code' => 'SUCCESS', 'data' => Fixtures::storedFile()]);
        $files->get(self::ID);
        $this->assertLastRequest('GET', '/files/' . self::ID, withInstance: false);

        $this->transport->push(['code' => 'SUCCESS', 'data' => Fixtures::storedFile(['status' => 'processing'])], 202);
        $files->process(self::ID, 'chat-sticker');
        $this->assertLastRequest('POST', '/files/' . self::ID . '/process', ['preset' => 'chat-sticker'], withInstance: false);

        $this->transport->push(['code' => 'SUCCESS', 'data' => Fixtures::storedFile()]);
        $files->keep(self::ID);
        $this->assertLastRequest('POST', '/files/' . self::ID . '/keep', withInstance: false);

        $this->transport->push(['code' => 'SUCCESS', 'data' => null]);
        $files->delete(self::ID);
        $this->assertLastRequest('DELETE', '/files/' . self::ID, withInstance: false);
    }

    public function test_hydrates_thumbnail_variants_and_dates(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => Fixtures::storedFile([
            'status'       => 'ready',
            'url'          => 'https://files.test/a.jpg',
            'properties'   => ['width' => 10, 'height' => 20],
            'thumbnail'    => ['id' => 'fil_t', 'url' => 'https://files.test/t.jpg'],
            'variants'     => [['id' => 'fil_v', 'preset' => 'chat-sticker', 'url' => 'https://files.test/v.webp']],
            'expires_at'   => '2026-12-10T00:00:00.000000Z',
            'processed_at' => '2026-12-05T14:02:11.000000Z',
        ])]);

        $file = $this->whappy(instanceId: null)->files->get(self::ID);

        self::assertSame(FileStatus::Ready, $file->status);
        self::assertSame(['width' => 10, 'height' => 20], $file->properties);
        self::assertSame('fil_t', $file->thumbnail?->id);
        self::assertSame('fil_v', $file->variants[0]->id);
        self::assertSame('chat-sticker', $file->variants[0]->preset);
        self::assertSame('2026-12-10T00:00:00+00:00', $file->expiresAt?->format(DATE_ATOM));
    }

    public function test_missing_scope_is_permission_exception(): void
    {
        $this->transport->push(['code' => 'MISSING_SCOPE', 'message' => 'Missing scope.'], 403);

        $this->expectException(PermissionException::class);

        $this->whappy(instanceId: null)->files->keep(self::ID);
    }
}
