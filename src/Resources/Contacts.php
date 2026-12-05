<?php

declare(strict_types=1);

namespace Whappy\Resources;

use Whappy\Http\Request;
use Whappy\Models\Contact;
use Whappy\Models\PhoneStatus;

/**
 * `/contacts` — contatos da instância e verificação de números. Exige
 * instância (`X-Instance-ID`).
 *
 * {@see list()} e {@see get()} leem o que o WhatsApp já sincronizou (rápido,
 * sem foto — use `pictures->get()`). {@see check()} pergunta ao WhatsApp na
 * hora: verifique com moderação, só quem vai receber mensagem.
 *
 * Perfil e perfil comercial de um contato ficam em `profile->contact()` e
 * `profile->business()`.
 */
final class Contacts extends Resource
{
    /**
     * Contatos sincronizados. `GET /contacts`
     *
     * @return list<Contact>
     */
    public function list(): array
    {
        return $this->fetchList(Request::get('/contacts', requiresInstance: true), Contact::class, 'contacts');
    }

    /** Um contato. `GET /contacts/{wid}` */
    public function get(string $wid): Contact
    {
        return $this->fetch(Request::get('/contacts/' . self::segment($wid), requiresInstance: true), Contact::class, 'contact');
    }

    /**
     * Quais telefones têm WhatsApp (até 50 por chamada). `POST /contacts/check`
     *
     * @param list<string> $phones
     *
     * @return list<PhoneStatus>
     */
    public function check(array $phones): array
    {
        return $this->fetchList(
            Request::post('/contacts/check', ['phones' => array_values($phones)], requiresInstance: true),
            PhoneStatus::class,
            'results',
        );
    }
}
