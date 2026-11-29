<?php

declare(strict_types=1);

namespace Whappy\Exceptions;

/**
 * Falha de rede/conexão: nenhuma resposta HTTP chegou (DNS, timeout, TLS…).
 */
final class TransportException extends WhappyException {}
