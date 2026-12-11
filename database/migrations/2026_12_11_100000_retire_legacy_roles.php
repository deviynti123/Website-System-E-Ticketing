<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Role lama "analis" dan "instansi" tidak dipakai lagi dalam alur:
     * analis menjadi pelaksana, instansi menjadi tim piket. Akun dan tiketnya tetap utuh.
     */
    public function up(): void
    {
        DB::table('users')->where('role', 'analis')->update(['role' => 'pelaksana']);
        DB::table('users')->where('role', 'instansi')->update(['role' => 'piket']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('piket')->change();
        });
    }

    public function down(): void
    {
        // Role lama tidak dikembalikan: data akun sudah dipetakan ke role baru.
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('instansi')->change();
        });
    }
};
