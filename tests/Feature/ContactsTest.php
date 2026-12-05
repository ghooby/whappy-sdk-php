<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\TestCase;

final class ContactsTest extends TestCase
{
    /** @return array<string,mixed> */
    private static function contact(string $name = 'Maria Silva'): array
    {
        return [
            'wid'          => '5514996123456@s.whatsapp.net',
            'jid'          => '5514996123456@s.whatsapp.net',
            'lid'          => '123456789012345@lid',
            'phone'        => '5514996123456',
            'name'         => $name,
            'short'        => 'Maria',
            'notify'       => 'Mari',
            'organization' => '',
            'self'         => false,
            'hidden'       => false,
        ];
    }

    public function test_list_and_get(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['contacts' => [self::contact(), self::contact('')]]])
            ->push(['code' => 'SUCCESS', 'data' => ['contact' => self::contact()]]);
        $whappy = $this->whappy();

        $contacts = $whappy->contacts->list();
        $this->assertLastRequest('GET', '/contacts');
        self::assertCount(2, $contacts);
        self::assertSame('Maria Silva', $contacts[0]->displayName());
        self::assertSame('Mari', $contacts[1]->displayName());

        $contact = $whappy->contacts->get('5514996123456@s.whatsapp.net');
        $this->assertLastRequest('GET', '/contacts/5514996123456%40s.whatsapp.net');
        self::assertSame('Maria', $contact->short);
    }

    public function test_check(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['results' => [
            ['original' => '+55 14 99612-3456', 'jid' => '5514996123456@s.whatsapp.net', 'phone' => '5514996123456', 'exists' => true, 'is_business' => true, 'verified_name' => 'Loja'],
            ['original' => '5511000000000', 'jid' => '', 'phone' => '5511000000000', 'exists' => false, 'is_business' => false, 'verified_name' => null],
        ]]]);

        $results = $this->whappy()->contacts->check(['+55 14 99612-3456', '5511000000000']);

        $this->assertLastRequest('POST', '/contacts/check', ['phones' => ['+55 14 99612-3456', '5511000000000']]);
        self::assertTrue($results[0]->exists);
        self::assertTrue($results[0]->isBusiness);
        self::assertSame('Loja', $results[0]->verifiedName);
        self::assertFalse($results[1]->exists);
        self::assertNull($results[1]->verifiedName);
    }
}
