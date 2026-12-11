<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['ticket_id', 'user_id']);
        });

        // Tiket lama hanya punya satu analis (kolom assigned_to): jadikan anggota tim.
        $now = now();
        $rows = DB::table('tickets')
            ->whereNotNull('assigned_to')
            ->get(['id', 'assigned_to'])
            ->map(fn ($t) => [
                'ticket_id' => $t->id,
                'user_id' => $t->assigned_to,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all();

        if ($rows !== []) {
            DB::table('ticket_assignments')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_assignments');
    }
};
