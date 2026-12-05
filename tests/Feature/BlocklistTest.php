<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\TestCase;

final class BlocklistTest extends TestCase
{
    public function test_list_block_unblock_return_full_list(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['blocked' => []]])
            ->push(['code' => 'SUCCESS', 'data' => ['blocked' => ['5511@s.whatsapp.net']]])
            ->push(['code' => 'SUCCESS', 'data' => ['blocked' => []]]);
        $whappy = $this->whappy();

        self::assertSame([], $whappy->blocklist->list());
        $this->assertLastRequest('GET', '/blocklist');

        self::assertSame(['5511@s.whatsapp.net'], $whappy->blocklist->block('5511@s.whatsapp.net'));
        $this->assertLastRequest('PUT', '/blocklist/5511%40s.whatsapp.net');

        self::assertSame([], $whappy->blocklist->unblock('5511'));
        $this->assertLastRequest('DELETE', '/blocklist/5511');
    }
}
