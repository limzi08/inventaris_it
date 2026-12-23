<?php

namespace Database\Seeders;

use App\Models\{Category, Department, Location, User};
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $it = Department::create(['name' => 'IT']);
        Location::create(['name' => 'Kantor Pusat']);
        foreach ([['Laptop', 'LTP', 180], ['Printer', 'PRN', 90], ['Router', 'RTR', 180]] as [$n, $c, $d]) {
            Category::create(['name' => $n, 'code' => $c, 'maintenance_interval_days' => $d]);
        }
        foreach (['admin', 'teknisi', 'karyawan'] as $role) {
            User::create([
                'name' => ucfirst($role), 'email' => "$role@demo.test",
                'password' => 'password', 'role' => $role, 'department_id' => $it->id,
            ]);
        }
    }
}