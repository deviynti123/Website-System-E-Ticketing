<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();   // TCK-001, dibuat setelah insert (dari id)

            $table->string('service_type', 20)->index();          // pentest | incident
            $table->string('incident_type', 30)->nullable();      // ransomware | defacement | ... (hanya incident)

            // Data instansi & pemohon (step 1 form pengajuan)
            $table->string('institution_name', 150);
            $table->string('institution_number', 60)->nullable(); // nomor surat
            $table->string('target', 255)->nullable();            // aset / sistem target
            $table->string('pic_name', 100);
            $table->string('pic_email', 150);
            $table->string('pic_phone', 20);

            // Usulan tim & jadwal dari pemohon; dikonfirmasi admin di halaman Penjadwalan
            $table->string('team', 100)->nullable();
            $table->string('team_email', 150)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();

            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete(); // analis
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete(); // admin
            $table->timestamp('assigned_at')->nullable();

            // submitted | assigned | analysis | remediation | verification | closed
            $table->string('stage', 20)->default('submitted')->index();
            $table->timestamp('closed_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
