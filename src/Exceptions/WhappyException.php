<?php

declare(strict_types=1);

namespace Whappy\Exceptions;

use Exception;

/**
 * Raiz de toda exceção lançada pelo SDK. Capture esta para pegar tudo.
 */
class WhappyException extends Exception {}
