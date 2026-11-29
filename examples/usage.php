<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Whappy\Enums\HealthState;
use Whappy\Exceptions\MissingInstanceException;
use Whappy\Exceptions\NotFoundException;
use Whappy\Exceptions\RateLimitException;
use Whappy\Exceptions\ValidationException;
use Whappy\Exceptions\WhappyException;
use Whappy\Models\Quote;
use Whappy\Models\SendOptions;
use Whappy\Whappy;

// 1. Cliente já apontando para uma instância (header X-Instance-ID).
$whappy = new Whappy(getenv('WHAPPY_API_KEY') ?: 'sua-api-key', instanceId: 'ins_01j9x8k2m3n4p5q6r7s8t9v0w1');

// ou com opções:
// $whappy = Whappy::make('sua-api-key', ['instance_id' => 'ins_…', 'timeout' => 15.0, 'max_retries' => 3]);

// 2. Conferir se a instância pode enviar.
$health = $whappy->session->health();

if ($health->state !== HealthState::Ready) {
    echo "Instância não está pronta: {$health->state?->value}" . PHP_EOL;
}

// 3. Enviar mensagens. O retorno é o registro (queued/pending), não a entrega.
$message = $whappy->messages->text('5511999999999', 'Olá! Tudo bem?');
echo "Mensagem {$message->id} [{$message->status?->value}] wid={$message->wid}" . PHP_EOL;

$whappy->messages->image(
    '5511999999999',
    'https://exemplo.com/foto.jpg',
    caption: 'Olha só',
    options: new SendOptions(delay: 0, composing: 2000),
);

// Responder a mensagem anterior, mencionando alguém num grupo.
$whappy->messages->text(
    '120363000000000000@g.us',
    'Combinado, @5511888888888!',
    mentioned: ['5511888888888'],
    options: new SendOptions(quoted: new Quote($message->wid)),
);

$whappy->messages->location('5511999999999', -23.5505, -46.6333, name: 'Escritório');
$whappy->messages->contact('5511999999999', 'Suporte Whappy', '+5514996123456');

// 4. Várias instâncias com a mesma API Key: withInstance() devolve outro cliente.
$vendas = $whappy->withInstance('ins_outra');
$vendas->messages->document('5511999999999', 'fil_01j9x8k2m3n4p5q6r7s8t9v0w1', caption: 'Proposta.pdf');

// 5. Tratamento de erros.
try {
    $whappy->messages->text('', 'sem destinatário');
} catch (ValidationException $e) {
    print_r($e->errors);                 // ['to' => ['The to field is required.']]
} catch (RateLimitException $e) {
    echo "Espere {$e->retryAfter}s" . PHP_EOL;
} catch (NotFoundException $e) {
    echo $e->errorCode . PHP_EOL;        // INSTANCE_NOT_FOUND
} catch (MissingInstanceException $e) {
    echo $e->getMessage() . PHP_EOL;     // nenhum withInstance() configurado
} catch (WhappyException $e) {
    echo 'Erro: ' . $e->getMessage() . PHP_EOL;
}
