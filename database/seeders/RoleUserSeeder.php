<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class RoleUserSeeder extends Seeder
{
    /**
     * Akun contoh per role (password: "password"; hanya untuk development).
     */
    public function run(): void
    {
        $accounts = [
            ['Tim Piket', 'piket@csirt.test', User::ROLE_PIKET],
            ['Ketua Piket', 'ketua@csirt.test', User::ROLE_KETUA],
            ['Tim Pelaksana', 'pelaksana@csirt.test', User::ROLE_PELAKSANA],
        ];

        foreach ($accounts as [$name, $email, $role]) {
            User::firstOrCreate(['email' => $email], ['name' => $name, 'password' => 'password', 'role' => $role]);
        }
    }
}
