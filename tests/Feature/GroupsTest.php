<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\Fixtures;
use Tests\Support\TestCase;
use Whappy\Enums\DisappearingDuration;
use Whappy\Enums\GroupPolicy;
use Whappy\Enums\GroupSetting;
use Whappy\Enums\GroupType;
use Whappy\Enums\ParticipantAction;
use Whappy\Enums\Participation;
use Whappy\Enums\PersonKind;
use Whappy\Enums\RequestAction;
use Whappy\Exceptions\GoneException;
use Whappy\Exceptions\PermissionException;

final class GroupsTest extends TestCase
{
    private const string WID  = '120363000000000000@g.us';
    private const string PATH = '/groups/120363000000000000%40g.us';

    public function test_list_hydrates_groups(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['groups' => [Fixtures::group()]]])
            ->push(['code' => 'SUCCESS', 'data' => ['groups' => []]]);
        $whappy = $this->whappy();

        $groups = $whappy->groups->list(participants: true);
        $this->assertLastRequest('GET', '/groups?participants=true');

        $group = $groups[0];
        self::assertSame(self::WID, $group->wid);
        self::assertSame(GroupType::Regular, $group->type);
        self::assertSame(Participation::Admin, $group->participation);
        self::assertSame(PersonKind::Contact, $group->owner?->kind);
        self::assertTrue($group->locked);
        self::assertTrue($group->approval);
        self::assertSame('7d', $group->messageExpiration?->duration);
        self::assertSame(604800, $group->messageExpiration->expiration);
        self::assertNull($group->parentWid);
        self::assertSame(Participation::Owner, $group->participants[0]->participation);
        self::assertSame('2026-08-12T23:35:50+00:00', $group->createdAt?->format(DATE_ATOM));

        $whappy->groups->list();
        $this->assertLastRequest('GET', '/groups');
    }

    public function test_create_get_update(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['group' => Fixtures::group()]], 201)
            ->push(['code' => 'SUCCESS', 'data' => ['group' => Fixtures::group()]])
            ->push(['code' => 'SUCCESS', 'data' => ['group' => Fixtures::group()]]);
        $whappy = $this->whappy();

        $whappy->groups->create('Equipe', ['5511999999999', '5511888888888']);
        $this->assertLastRequest('POST', '/groups', ['name' => 'Equipe', 'participants' => ['5511999999999', '5511888888888']]);

        $whappy->groups->get(self::WID);
        $this->assertLastRequest('GET', self::PATH);

        $group = $whappy->groups->update(self::WID, topic: '', description: 'Nova descrição');
        $this->assertLastRequest('PATCH', self::PATH, ['topic' => '', 'description' => 'Nova descrição']);
        self::assertSame('Equipe', $group->name);
    }

    public function test_photo_settings_ephemeral(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['picture' => ['id' => '99']]])
            ->push(['code' => 'SUCCESS'])
            ->push(['code' => 'SUCCESS'])
            ->push(['code' => 'SUCCESS']);
        $whappy = $this->whappy();

        self::assertSame('99', $whappy->groups->photo(self::WID, 'BASE64'));
        $this->assertLastRequest('PUT', self::PATH . '/photo', ['photo' => 'BASE64']);

        $whappy->groups->removePhoto(self::WID);
        $this->assertLastRequest('DELETE', self::PATH . '/photo');

        $whappy->groups->setting(self::WID, GroupSetting::SendMessages, GroupPolicy::Admins);
        $this->assertLastRequest('PATCH', self::PATH . '/settings', ['setting' => 'send_messages', 'policy' => 'admins']);

        $whappy->groups->ephemeral(self::WID, DisappearingDuration::Off);
        $this->assertLastRequest('PATCH', self::PATH . '/ephemeral', ['duration' => 'off']);
    }

    public function test_participants_and_requests(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['participants' => [Fixtures::participant('admin')]]])
            ->push(['code' => 'SUCCESS', 'data' => ['requests' => [['requester' => Fixtures::person(), 'requested_at' => '2026-08-12T23:35:50.000000Z']]]])
            ->push(['code' => 'SUCCESS']);
        $whappy = $this->whappy();

        $participants = $whappy->groups->participants(self::WID, ParticipantAction::Promote, ['5514996123456']);
        $this->assertLastRequest('POST', self::PATH . '/participants', ['action' => 'promote', 'participants' => ['5514996123456']]);
        self::assertSame(Participation::Admin, $participants[0]->participation);

        $requests = $whappy->groups->requests(self::WID);
        $this->assertLastRequest('GET', self::PATH . '/requests');
        self::assertSame('5514996123456', $requests[0]->requester?->phone);
        self::assertNotNull($requests[0]->requestedAt);

        $whappy->groups->resolveRequests(self::WID, RequestAction::Approve, ['5514996123456']);
        $this->assertLastRequest('POST', self::PATH . '/requests', ['action' => 'approve', 'participants' => ['5514996123456']]);
    }

    public function test_invite_leave_and_join(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['link' => 'https://chat.whatsapp.com/AbC123']])
            ->push(['code' => 'SUCCESS', 'data' => ['group' => Fixtures::group()]])
            ->push(['code' => 'SUCCESS', 'data' => ['group' => Fixtures::group()]])
            ->push(['code' => 'SUCCESS', 'data' => ['group' => Fixtures::group()]]);
        $whappy = $this->whappy();

        self::assertSame('https://chat.whatsapp.com/AbC123', $whappy->groups->invite(self::WID, refresh: true));
        $this->assertLastRequest('GET', self::PATH . '/invite?refresh=true');

        $whappy->groups->leave(self::WID);
        $this->assertLastRequest('DELETE', self::PATH . '/membership');

        $whappy->groups->inviteInfo('AbC123');
        $this->assertLastRequest('GET', '/groups/invites/AbC123');

        $whappy->groups->join('AbC123');
        $this->assertLastRequest('POST', '/groups/invites/AbC123');
    }

    public function test_errors(): void
    {
        $this->transport->push(['code' => 'GROUP_NOT_ADMIN', 'message' => 'Not admin.'], 403)
            ->push(['code' => 'GROUP_INVITE_REVOKED', 'message' => 'Revoked.'], 410);
        $whappy = $this->whappy();

        try {
            $whappy->groups->removePhoto(self::WID);
            self::fail('Esperava PermissionException');
        } catch (PermissionException $e) {
            self::assertSame('GROUP_NOT_ADMIN', $e->errorCode);
        }

        $this->expectException(GoneException::class);
        $whappy->groups->join('AbC123');
    }
}
