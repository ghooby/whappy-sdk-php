<?php

declare(strict_types=1);

namespace Whappy\Exceptions;

/**
 * 403 — a API Key não tem o scope necessário (`MISSING_SCOPE`).
 */
final class PermissionException extends ApiException {}
