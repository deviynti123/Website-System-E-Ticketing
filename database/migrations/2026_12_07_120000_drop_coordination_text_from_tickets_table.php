<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Koordinasi sekarang berupa dokumen unggahan, bukan isian teks. */
    public function up(): void
    {
        $columns = array_values(array_filter(
            ['coordination_method', 'coordination_date', 'coordination_place', 'coordination_notes'],
            fn (string $column) => Schema::hasColumn('tickets', $column),
        ));

        if ($columns !== []) {
            Schema::table('tickets', fn (Blueprint $table) => $table->dropColumn($columns));
        }
    }

    public function down(): void
    {
        //
    }
};
