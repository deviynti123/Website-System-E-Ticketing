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
            ['Budi Santoso', 'pelaksana@csirt.test', User::ROLE_PELAKSANA],
            ['Siti Rahayu', 'siti.rahayu@csirt.test', User::ROLE_PELAKSANA],
            ['Andi Pratama', 'andi.pratama@csirt.test', User::ROLE_PELAKSANA],
            ['Dewi Lestari', 'dewi.lestari@csirt.test', User::ROLE_PELAKSANA],
            ['Rizal Hakim', 'rizal.hakim@csirt.test', User::ROLE_PELAKSANA],
            ['Maya Anggraini', 'maya.anggraini@csirt.test', User::ROLE_PELAKSANA],
            ['Fajar Nugroho', 'fajar.nugroho@csirt.test', User::ROLE_PELAKSANA],
            ['Putri Ayu', 'putri.ayu@csirt.test', User::ROLE_PELAKSANA],
        ];

        // Nama lama akun contoh pelaksana diganti jadi nama orang samaran
        User::where('email', 'pelaksana@csirt.test')->where('name', 'Tim Pelaksana')->update(['name' => 'Budi Santoso']);

        foreach ($accounts as [$name, $email, $role]) {
            User::firstOrCreate(['email' => $email], ['name' => $name, 'password' => 'password', 'role' => $role]);
        }
    }
}
