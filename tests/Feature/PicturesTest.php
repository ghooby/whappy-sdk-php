<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\TestCase;
use Whappy\Exceptions\NotFoundException;

final class PicturesTest extends TestCase
{
    public function test_get_with_and_without_flags(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['picture' => ['url' => 'https://pps.whatsapp.net/a']]])
            ->push(['code' => 'SUCCESS', 'data' => ['picture' => ['url' => 'https://pps.whatsapp.net/b']]]);
        $whappy = $this->whappy();

        self::assertSame('https://pps.whatsapp.net/a', $whappy->pictures->get('5511@s.whatsapp.net')->url);
        $this->assertLastRequest('GET', '/pictures/5511%40s.whatsapp.net');

        $whappy->pictures->get('120363000000000000@g.us', preview: true, community: true);
        $this->assertLastRequest('GET', '/pictures/120363000000000000%40g.us?preview=true&community=true');
    }

    public function test_no_picture(): void
    {
        $this->transport->push(['code' => 'NO_PROFILE_PICTURE', 'message' => 'No profile picture.'], 404);

        $this->expectException(NotFoundException::class);

        $this->whappy()->pictures->get('5511');
    }
}
