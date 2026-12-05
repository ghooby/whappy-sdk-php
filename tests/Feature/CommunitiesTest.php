<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\Fixtures;
use Tests\Support\TestCase;
use Whappy\Enums\GroupType;

final class CommunitiesTest extends TestCase
{
    public function test_create(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['community' => Fixtures::group('community')]], 201);

        $community = $this->whappy()->communities->create('Bairro');

        $this->assertLastRequest('POST', '/communities', ['name' => 'Bairro']);
        self::assertSame(GroupType::Community, $community->type);
    }

    public function test_link_unlink_and_participants(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['linked' => ['1@g.us'], 'failed' => ['2@g.us']]])
            ->push(['code' => 'SUCCESS', 'data' => ['unlinked' => ['1@g.us'], 'failed' => []]])
            ->push(['code' => 'SUCCESS', 'data' => ['participants' => [Fixtures::person()]]]);
        $whappy = $this->whappy();

        $linked = $whappy->communities->link('120363111111111111@g.us', ['1@g.us', '2@g.us']);
        $this->assertLastRequest('POST', '/communities/120363111111111111%40g.us/groups', ['groups' => ['1@g.us', '2@g.us']]);
        self::assertSame(['1@g.us'], $linked->succeeded);
        self::assertSame(['2@g.us'], $linked->failed);

        $unlinked = $whappy->communities->unlink('120363111111111111@g.us', ['1@g.us']);
        $this->assertLastRequest('DELETE', '/communities/120363111111111111%40g.us/groups', ['groups' => ['1@g.us']]);
        self::assertSame(['1@g.us'], $unlinked->succeeded);
        self::assertSame([], $unlinked->failed);

        $participants = $whappy->communities->participants('120363111111111111@g.us');
        $this->assertLastRequest('GET', '/communities/120363111111111111%40g.us/participants');
        self::assertSame('Maria', $participants[0]->name);
    }
}
