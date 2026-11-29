<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Whappy\Enums\EventType;
use Whappy\Exceptions\SignatureVerificationException;
use Whappy\Webhooks\WebhookHandler;

// Endpoint que recebe webhooks do Whappy (PHP puro; em Laravel use
// $request->getContent() e $request->headers->all()).
$handler = new WebhookHandler(getenv('WHAPPY_WEBHOOK_SECRET') ?: 'whsec_…');

$payload = (string) file_get_contents('php://input'); // corpo BRUTO — não re-serialize
$headers = function_exists('getallheaders') ? getallheaders() : [];

try {
    $event = $handler->constructEventFromHeaders($payload, $headers);
} catch (SignatureVerificationException $e) {
    http_response_code(400);
    exit($e->getMessage());
}

// Responda 2xx rápido; processe pesado numa fila (Webhook::constructFrom() no worker).
match ($event->type) {
    EventType::MessageReceived => error_log("Nova mensagem em {$event->instance}: " . json_encode($event->payload)),
    EventType::MessageStatus   => error_log("Status ({$event->topicString}) tentativa {$event->attempt}"),
    EventType::SessionUpdated  => error_log('Sessão mudou: ' . $event->topicString),
    default                    => null,
};

http_response_code(204);
