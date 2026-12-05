<?php

declare(strict_types=1);

namespace Whappy\Exceptions;

/**
 * 410 — o recurso existiu, mas não está mais disponível.
 *
 * Ex.: mídia apagada dos servidores do WhatsApp (`MEDIA_EXPIRED`) ou convite
 * de grupo revogado (`GROUP_INVITE_REVOKED`).
 */
final class GoneException extends ApiException {}
