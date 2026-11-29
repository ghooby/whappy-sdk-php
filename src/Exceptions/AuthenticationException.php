<?php

declare(strict_types=1);

namespace Whappy\Exceptions;

/**
 * 401 — API Key inválida ou ausente (`INVALID_TOKEN`).
 */
final class AuthenticationException extends ApiException {}
