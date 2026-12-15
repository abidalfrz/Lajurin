<?php

use App\Models\Item;
use App\Models\User;
use App\Services\StockMovementService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
[, $itemId, $userId, $barrier, $requestId] = $argv;

$item = Item::findOrFail($itemId);
$user = User::findOrFail($userId);
touch($barrier.'-'.$requestId);
$deadline = microtime(true) + 8;

while (! is_file($barrier)) {
    if (microtime(true) >= $deadline) {
        throw new RuntimeException('Stock worker did not receive its start signal.');
    }

    usleep(10_000);
}

try {
    $movement = $app->make(StockMovementService::class)->post($user, $item, [
        'type' => 'out',
        'quantity' => 8,
        'counterparty' => 'Integration test',
        'request_id' => Str::lower($requestId),
    ]);
    echo 'posted:'.$movement->getKey();
} catch (ValidationException $exception) {
    if (! array_key_exists('quantity', $exception->errors())) {
        throw $exception;
    }

    echo 'insufficient';
}
