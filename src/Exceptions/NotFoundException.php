<?php

declare(strict_types=1);

namespace Whappy\Exceptions;

/**
 * 404 — recurso inexistente; nas rotas de instância, `X-Instance-ID` ausente, inválido ou de outra conta (`INSTANCE_NOT_FOUND`).
 */
final class NotFoundException extends ApiException {}
