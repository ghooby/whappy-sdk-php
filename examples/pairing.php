<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Whappy\Whappy;

// Pareamento não exige instância: scan/code criam uma.
$whappy = new Whappy(getenv('WHAPPY_API_KEY') ?: 'sua-api-key');

// A) Por QR code — o QR chega assíncrono, então busque em seguida.
$pairing  = $whappy->pairing->scan('Atendimento Comercial');
$instance = $whappy->withInstance($pairing->instance->id);

sleep(2);
$qr = $instance->pairing->qr();
echo "Renderize como QR (ou abra no celular): {$qr->code}" . PHP_EOL;

// B) Por código — digite no celular em WhatsApp > Aparelhos conectados.
$pairing = $whappy->pairing->code('5514996123456', 'Suporte');
echo "Código de pareamento: {$pairing->code}" . PHP_EOL;

// Depois de pareada:
$instance->session->connect();
var_dump($instance->session->ping()->isConnected);

// Desconectar mantém o pareamento; unpair desloga o WhatsApp.
$instance->session->disconnect();
// $instance->session->unpair();
