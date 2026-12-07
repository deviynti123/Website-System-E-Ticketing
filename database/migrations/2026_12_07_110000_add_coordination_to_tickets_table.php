<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->string('coordination_method', 10)->nullable();   // daring | luring
            $table->date('coordination_date')->nullable();
            $table->string('coordination_place', 255)->nullable();   // tempat atau tautan rapat
            $table->text('coordination_notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn(['coordination_method', 'coordination_date', 'coordination_place', 'coordination_notes']);
        });
    }
};
