<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\TestCase;
use Whappy\Enums\DisappearingDuration;
use Whappy\Enums\PrivacySetting;

final class ProfileTest extends TestCase
{
    /** @return array<string,mixed> */
    private static function profile(): array
    {
        return [
            'wid'      => '5514996123456@s.whatsapp.net',
            'jid'      => '5514996123456@s.whatsapp.net',
            'lid'      => '123456789012345@lid',
            'phone'    => '5514996123456',
            'about'    => 'Disponível',
            'picture'  => 'https://pps.whatsapp.net/v/abc',
            'business' => true,
        ];
    }

    /** @return array<string,mixed> */
    private static function privacy(): array
    {
        return [
            'last_seen'     => 'none',
            'online'        => 'match_last_seen',
            'profile'       => 'contacts',
            'status'        => 'contact_blacklist',
            'group_add'     => 'contacts',
            'read_receipts' => 'all',
            'call_add'      => 'known',
        ];
    }

    public function test_get_and_update(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['profile' => self::profile()]])->push(['code' => 'SUCCESS']);
        $whappy = $this->whappy();

        $profile = $whappy->profile->get();
        $this->assertLastRequest('GET', '/profile');
        self::assertSame('Disponível', $profile->about);
        self::assertTrue($profile->business);
        self::assertSame('123456789012345@lid', $profile->lid);

        $whappy->profile->update(about: '');
        $this->assertLastRequest('PATCH', '/profile', ['about' => '']);
    }

    public function test_photo_returns_picture_id(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['picture' => ['id' => '1724000000']]]);

        self::assertSame('1724000000', $this->whappy()->profile->photo('data:image/jpeg;base64,AAAA'));
        $this->assertLastRequest('PUT', '/profile/photo', ['photo' => 'data:image/jpeg;base64,AAAA']);
    }

    public function test_privacy_read_and_update(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['privacy' => self::privacy()]])
            ->push(['code' => 'SUCCESS', 'data' => ['privacy' => self::privacy()]]);
        $whappy = $this->whappy();

        $privacy = $whappy->profile->privacy();
        $this->assertLastRequest('GET', '/profile/privacy');
        self::assertSame(PrivacySetting::None, $privacy->lastSeen);
        self::assertSame(PrivacySetting::MatchLastSeen, $privacy->online);
        self::assertSame(PrivacySetting::ContactBlacklist, $privacy->status);
        self::assertSame(PrivacySetting::Known, $privacy->callAdd);

        $whappy->profile->updatePrivacy(lastSeen: PrivacySetting::None, groupAdd: PrivacySetting::Contacts);
        $this->assertLastRequest('PATCH', '/profile/privacy', ['last_seen' => 'none', 'group_add' => 'contacts']);
    }

    public function test_default_disappearing(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['duration' => '24h']]);

        self::assertSame('24h', $this->whappy()->profile->disappearing(DisappearingDuration::Day));
        $this->assertLastRequest('PUT', '/profile/disappearing', ['duration' => '24h']);
    }

    public function test_contact_profile_and_business(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['profile' => self::profile()]])
            ->push(['code' => 'SUCCESS', 'data' => ['business' => [
                'wid'             => '5514996123456@s.whatsapp.net',
                'address'         => 'Rua A, 1',
                'email'           => 'contato@exemplo.com',
                'categories'      => [['id' => '1', 'name' => 'Restaurante']],
                'options'         => ['commerce_experience' => 'catalog'],
                'hours_time_zone' => 'America/Sao_Paulo',
                'hours'           => [['day_of_week' => 'mon', 'mode' => 'specific_hours', 'open_time' => '540', 'close_time' => '1080']],
            ]]]);
        $whappy = $this->whappy();

        $whappy->profile->contact('5514996123456@s.whatsapp.net');
        $this->assertLastRequest('GET', '/contacts/5514996123456%40s.whatsapp.net/profile');

        $business = $whappy->profile->business('5514996123456@s.whatsapp.net');
        $this->assertLastRequest('GET', '/contacts/5514996123456%40s.whatsapp.net/business');
        self::assertSame('Restaurante', $business->categories[0]->name);
        self::assertSame(['commerce_experience' => 'catalog'], $business->options);
        self::assertSame('America/Sao_Paulo', $business->hoursTimeZone);
        self::assertSame('mon', $business->hours[0]->dayOfWeek);
        self::assertSame('1080', $business->hours[0]->closeTime);
    }
}
