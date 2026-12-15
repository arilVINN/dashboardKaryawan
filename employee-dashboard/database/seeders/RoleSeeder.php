<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'RL001' => 'staff',
            'RL002' => 'kadiv',
            'RL003' => 'hrd',
            'RL004' => 'direktur',
            'RL005' => 'superadmin',
        ];

        foreach ($roles as $id => $name) {
            Role::firstOrCreate(['id_role' => $id], ['nama_role' => $name]);
        }
    }
}
