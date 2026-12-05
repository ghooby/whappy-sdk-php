<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Whappy\Enums\EventTopic;
use Whappy\Models\Delivery;
use Whappy\Whappy;

// Gerenciar webhooks pela API Key: webhook é da organização, então não há
// instância (X-Instance-ID). Ler exige o scope webhooks:read; escrever,
// webhooks:write.
$whappy = new Whappy(getenv('WHAPPY_API_KEY') ?: 'sua-api-key');

// 1. Registrar a URL da integração (topics do catálogo ou curingas).
$webhook = $whappy->webhooks->create(
    'Minha integração',
    'https://exemplo.com/whappy/webhook',
    ['contact:new/*', 'group:new/*', EventTopic::WhappyMessageFailed],
);

echo "Webhook {$webhook->id} criado. Guarde o secret: {$webhook->secret}" . PHP_EOL;

// 2. Pausar sem apagar.
$whappy->webhooks->update($webhook->id, enabled: false);

// 3. Reenviar o que falhou enquanto o servidor estava fora do ar.
$page   = $whappy->webhooks->deliveries($webhook->id, limit: 100);
$failed = array_values(array_filter($page->items, static fn(Delivery $d): bool => !$d->success && $d->event !== null));

if ($failed !== []) {
    $events = $whappy->webhooks->resend($webhook->id, array_map(static fn(Delivery $d): string => (string) $d->event?->id, $failed));
    echo count($events) . ' evento(s) reenviado(s)' . PHP_EOL;
}

// 4. Secret vazou? Troque — o antigo para de valer na hora.
$rotated = $whappy->webhooks->rotateSecret($webhook->id);
echo "Novo secret: {$rotated->secret}" . PHP_EOL;
