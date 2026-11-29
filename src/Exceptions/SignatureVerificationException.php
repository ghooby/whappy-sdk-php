<?php

declare(strict_types=1);

namespace Whappy\Exceptions;

/**
 * Webhook recebido não passou na verificação (assinatura, timestamp ou corpo).
 */
final class SignatureVerificationException extends WhappyException {}
