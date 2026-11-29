<?php

declare(strict_types=1);

namespace Whappy\Http;

use Whappy\Config;

/**
 * A ÚNICA fronteira acoplada à biblioteca HTTP concreta.
 *
 * Recebe uma requisição já totalmente resolvida (URL absoluta, headers de auth
 * inclusos, corpo serializado) e devolve uma {@see Response} crua. Status 4xx/5xx
 * NÃO viram exceção aqui — só falha de rede. Para portar, implemente esta
 * interface com o cliente HTTP local (fetch, net/http, …).
 */
interface Transport
{
    /**
     * @param string               $method  Verbo HTTP.
     * @param string               $url     URL absoluta (com query string, se houver).
     * @param array<string,string> $headers Headers completos (auth, content-type, …).
     * @param string|null          $body    Corpo serializado (JSON) ou null.
     *
     * @throws \Whappy\Exceptions\TransportException Em falha de rede/conexão.
     */
    public function send(string $method, string $url, array $headers, ?string $body, Config $config): Response;
}
