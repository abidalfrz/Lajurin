<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use App\Services\StockMovementService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class DemoSeeder extends Seeder
{
    private const ACCOUNTS = [
        'admin' => 'Demo Admin',
        'warehouse_staff' => 'Demo Warehouse Staff',
        'manager' => 'Demo Manager',
    ];

    public function run(): void
    {
        $allowDemoInProd = ($_SERVER['RUN_DEMO_SEEDER'] ?? $_ENV['RUN_DEMO_SEEDER'] ?? getenv('RUN_DEMO_SEEDER') ?: '') === 'true';

        if (! app()->environment(['local', 'testing']) && ! $allowDemoInProd) {
            throw new RuntimeException('Demo data is only available locally.');
        }

        $configuredPassword = $_SERVER['LAJURIN_DEMO_PASSWORD'] ?? $_ENV['LAJURIN_DEMO_PASSWORD'] ?? (getenv('LAJURIN_DEMO_PASSWORD') ?: '');
        $password = $configuredPassword === '' ? bin2hex(random_bytes(12)) : $configuredPassword;

        if (strlen($password) < 12 || strlen($password) > 72) {
            throw new RuntimeException('Set LAJURIN_DEMO_PASSWORD to a password between 12 and 72 bytes.');
        }

        $newAccounts = DB::transaction(function () use ($password): array {
            $accounts = [];
            $created = [];

            foreach (self::ACCOUNTS as $role => $name) {
                $email = $role.'@lajurin.example';
                $account = User::firstOrCreate(
                    ['email' => $email],
                    ['name' => $name, 'role' => $role, 'password' => $password],
                );
                $accounts[$role] = $account;

                if ($account->wasRecentlyCreated) {
                    $created[] = $email;
                }
            }

            $this->seedInventory($accounts['admin'], $accounts['warehouse_staff']);

            return $created;
        });

        $this->command?->info('Demo inventory ready.');

        if ($newAccounts === []) {
            $this->command?->line('Demo accounts already exist. Use their existing passwords.');

            return;
        }

        $this->command?->line('New demo accounts: '.implode(', ', $newAccounts));

        if ($configuredPassword === '') {
            $this->command?->line('Demo password: '.$password);
        } else {
            $this->command?->line('New accounts use LAJURIN_DEMO_PASSWORD.');
        }
    }

    private function seedInventory(User $admin, User $staff): void
    {
        $catalog = [
            'Office supplies' => [
                ['ATK-001', 'A4 Paper', 'ream', 5, 20, 18],
                ['ATK-002', 'Black Ballpoint Pen', 'box', 3, 12, 12],
            ],
            'IT accessories' => [
                ['IT-001', 'USB-C Cable', 'pcs', 5, 24, 6],
                ['IT-002', 'Wireless Mouse', 'pcs', 4, 16, 5],
            ],
            'Warehouse supplies' => [
                ['WH-001', 'Packing Tape', 'roll', 8, 32, 30],
                ['WH-002', 'Shipping Box', 'pcs', 10, 40, 12],
            ],
        ];
        $stock = app(StockMovementService::class);

        foreach ($catalog as $categoryName => $entries) {
            $category = Category::firstOrCreate(['name' => $categoryName]);

            foreach ($entries as [$sku, $name, $unit, $minimum, $received, $issued]) {
                $imagePath = 'demo/'.$sku;
                $item = Item::firstOrCreate(['sku' => $sku], [
                    'name' => $name,
                    'category_id' => $category->id,
                    'unit' => $unit,
                    'minimum_stock' => $minimum,
                    'image_path' => $imagePath,
                ]);

                if (! $item->wasRecentlyCreated) {
                    Item::whereKey($item->id)->whereNull('image_path')->update(['image_path' => $imagePath]);

                    continue;
                }

                $stock->post($admin, $item, [
                    'type' => 'in',
                    'quantity' => $received,
                    'counterparty' => 'Opening inventory',
                    'reason' => 'Opening stock',
                    'request_id' => (string) Str::uuid(),
                ]);
                $stock->post($staff, $item, [
                    'type' => 'out',
                    'quantity' => $issued,
                    'counterparty' => 'Operations',
                    'request_id' => (string) Str::uuid(),
                ]);
            }
        }
    }
}
