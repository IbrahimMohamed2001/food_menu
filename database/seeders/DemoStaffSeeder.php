<?php

namespace Database\Seeders;

use App\Enums\StaffRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Creates an administrator, a menu manager and three order operators, who work in shifts.
 * Every account's password is "password".
 */
class DemoStaffSeeder extends Seeder
{
    use WithoutModelEvents;

    private const PASSWORD = 'password';

    /**
     * @var list<array{name: string, email: string, role: StaffRole}>
     */
    private const ACCOUNTS = [
        ['name' => 'EVA', 'email' => 'admin@example.com', 'role' => StaffRole::Admin],
        ['name' => 'Menu Manager', 'email' => 'menu@example.com', 'role' => StaffRole::MenuManager],
        ['name' => 'Order Operator', 'email' => 'orders@example.com', 'role' => StaffRole::OrderOperator],
        ['name' => 'Emily Carter', 'email' => 'emily@example.com', 'role' => StaffRole::OrderOperator],
        ['name' => 'James Wilson', 'email' => 'james@example.com', 'role' => StaffRole::OrderOperator],
    ];

    public function run(): void
    {
        foreach (self::ACCOUNTS as $account) {
            User::query()->create([...$account, 'password' => self::PASSWORD]);
        }
    }
}
