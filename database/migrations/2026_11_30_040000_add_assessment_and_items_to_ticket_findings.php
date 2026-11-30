<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sisa dari migrasi kosong sebelumnya (kalau pernah dijalankan).
        Schema::dropIfExists('add_assessment_to_ticket_findings');

        Schema::table('ticket_findings', function (Blueprint $table) {
            $table->string('assessment', 20)->default('finding')->after('owasp_code'); // finding | safe
        });

        Schema::create('ticket_finding_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_finding_id')->constrained()->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('label');
            $table->unsignedSmallInteger('count')->default(1);
            $table->timestamps();

            $table->index('ticket_finding_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_finding_items');

        Schema::table('ticket_findings', function (Blueprint $table) {
            $table->dropColumn('assessment');
        });
    }
};
