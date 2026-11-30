<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tiket lama yang sudah punya tim tetapi masih menunggu penugasan
     * dipindah ke tahap "assigned" supaya bisa langsung dianalisis.
     */
    public function up(): void
    {
        DB::table('tickets')
            ->where('stage', 'submitted')
            ->whereNotNull('team')
            ->where('team', '!=', '')
            ->update(['stage' => 'assigned', 'assigned_at' => now()]);
    }

    public function down(): void
    {
        // Perubahan data satu arah, tidak dikembalikan.
    }
};
