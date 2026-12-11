<?php

namespace Tests\Integration;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use App\Services\StockMovementService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class MySqlStockConcurrencyTest extends TestCase
{
    public function test_concurrent_stock_issues_only_spend_available_stock_once(): void
    {
        $database = getenv('LAJURIN_MYSQL_TEST_DATABASE');

        if (! $database) {
            $this->markTestSkipped('Set LAJURIN_MYSQL_TEST_DATABASE to a dedicated MySQL database ending in _test.');
        }

        $this->assertStringEndsWith('_test', $database);
        $originalConnection = config('database.default');
        $originalMysqlConfig = config('database.connections.mysql');
        $connection = [
            'url' => null,
            'host' => getenv('LAJURIN_MYSQL_TEST_HOST') ?: '127.0.0.1',
            'port' => getenv('LAJURIN_MYSQL_TEST_PORT') ?: '3306',
            'database' => $database,
            'username' => getenv('LAJURIN_MYSQL_TEST_USERNAME') ?: 'lajurin',
            'password' => getenv('LAJURIN_MYSQL_TEST_PASSWORD') ?: '',
            'unix_socket' => '',
        ];
        $workerEnvironment = [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql',
            'DB_URL' => '',
            'DB_HOST' => $connection['host'],
            'DB_PORT' => $connection['port'],
            'DB_DATABASE' => $database,
            'DB_USERNAME' => $connection['username'],
            'DB_PASSWORD' => $connection['password'],
            'DB_SOCKET' => '',
        ];
        config(['database.default' => 'mysql', 'database.connections.mysql' => array_replace($originalMysqlConfig, $connection)]);
        DB::purge('mysql');
        $token = Str::lower(Str::random(16));
        $barrier = sys_get_temp_dir().'/lajurin-stock-'.$token;
        $workers = [];
        $requestIds = [];

        try {
            $engine = DB::selectOne("SELECT ENGINE AS storage_engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'items'");
            $this->assertSame('InnoDB', $engine?->storage_engine, 'Run migrations in the dedicated test database first.');

            $user = User::create(['name' => $token, 'email' => $token.'@example.test', 'password' => Str::random(24), 'role' => 'warehouse_staff']);
            $category = Category::create(['name' => $token]);
            $item = Item::create(['category_id' => $category->id, 'sku' => $token, 'name' => 'Test item', 'unit' => 'pcs']);
            app(StockMovementService::class)->post($user, $item, [
                'type' => 'in', 'quantity' => 10, 'counterparty' => 'Integration test', 'request_id' => (string) Str::uuid(),
            ]);

            $requestIds = [(string) Str::uuid(), (string) Str::uuid()];

            foreach ($requestIds as $requestId) {
                $worker = new Process([
                    PHP_BINARY, base_path('tests/Support/mysql-stock-worker.php'),
                    (string) $item->id, (string) $user->id, $barrier, $requestId,
                ], base_path(), $workerEnvironment, timeout: 15);
                $worker->start();
                $workers[] = $worker;
            }

            $readyFiles = array_map(fn (string $id): string => $barrier.'-'.$id, $requestIds);
            $deadline = microtime(true) + 8;

            while (count(array_filter($readyFiles, 'is_file')) !== 2) {
                if (microtime(true) >= $deadline) {
                    $this->fail('Both MySQL workers must reach the start barrier.');
                }

                usleep(10_000);
                clearstatcache();
            }

            touch($barrier);
            $results = [];

            foreach ($workers as $worker) {
                $this->assertSame(0, $worker->wait(), $worker->getErrorOutput().$worker->getOutput());
                $results[] = $worker->getOutput();
            }

            $successful = array_filter($results, fn (string $output): bool => str_starts_with($output, 'posted:'));
            $this->assertCount(1, $successful);
            $this->assertContains('insufficient', $results);
            $this->assertSame(2, $item->refresh()->current_stock);
            $this->assertSame(2, $item->movements()->count());

            $winningIndex = array_key_first($successful);
            $replayed = app(StockMovementService::class)->post($user, $item, [
                'type' => 'out', 'quantity' => 8, 'counterparty' => 'Integration test', 'request_id' => $requestIds[$winningIndex],
            ]);
            $this->assertSame($successful[$winningIndex], 'posted:'.$replayed->getKey());
            $this->assertSame(2, $item->refresh()->current_stock);
        } finally {
            foreach ($workers as $worker) {
                $worker->stop();
            }

            foreach ([$barrier, ...array_map(fn (string $id): string => $barrier.'-'.$id, $requestIds)] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }

            if (isset($item)) {
                $item->movements()->delete();
                $item->delete();
            }

            if (isset($category)) {
                $category->delete();
            }

            if (isset($user)) {
                $user->delete();
            }

            DB::purge('mysql');
            config(['database.default' => $originalConnection, 'database.connections.mysql' => $originalMysqlConfig]);
        }
    }
}
