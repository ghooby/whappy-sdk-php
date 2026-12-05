<?php

declare(strict_types=1);

namespace Whappy\Exceptions;

/**
 * 409 — o estado atual não permite a ação.
 *
 * Os casos mais comuns: instância offline (`INSTANCE_NOT_CONNECTED`) nas ações
 * ao vivo (chats, perfil, status, editar/apagar mensagem…) e mídia de status
 * ainda em processamento (`STATUS_MEDIA_NOT_READY`, tente de novo em alguns
 * segundos).
 */
final class ConflictException extends ApiException {}
