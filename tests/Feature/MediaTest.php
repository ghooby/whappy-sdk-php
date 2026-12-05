<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\TestCase;
use Whappy\Exceptions\GoneException;

final class MediaTest extends TestCase
{
    public function test_download(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['file' => [
            'id'        => 'fil_01j9x8k2m3n4p5q6r7s8t9v0w1',
            'name'      => 'foto.jpg',
            'mime'      => 'image/jpeg',
            'extension' => 'jpg',
            'size'      => 48213,
            'sha256'    => 'abc',
            'url'       => 'https://files.whappy.dev/foto.jpg',
            'width'     => 1280,
            'height'    => 720,
            'duration'  => null,
            'pages'     => null,
        ]]]);

        $file = $this->whappy()->media->download('image/jpeg', 'jpg', 'abc', 'def', '/v/t62/xyz', 'key==');

        $this->assertLastRequest('POST', '/media/download', [
            'mime'        => 'image/jpeg',
            'extension'   => 'jpg',
            'sha256'      => 'abc',
            'sha256_enc'  => 'def',
            'direct_path' => '/v/t62/xyz',
            'media_key'   => 'key==',
        ]);
        self::assertSame('fil_01j9x8k2m3n4p5q6r7s8t9v0w1', $file->id);
        self::assertSame(48213, $file->size);
        self::assertSame(1280, $file->width);
        self::assertNull($file->duration);
    }

    public function test_expired_media(): void
    {
        $this->transport->push(['code' => 'MEDIA_EXPIRED', 'message' => 'Media expired.'], 410);

        try {
            $this->whappy()->media->download('image/jpeg', 'jpg', 'a', 'b', 'c', 'd');
            self::fail('Esperava GoneException');
        } catch (GoneException $e) {
            self::assertSame('MEDIA_EXPIRED', $e->errorCode);
            self::assertSame(410, $e->status);
        }
    }
}
