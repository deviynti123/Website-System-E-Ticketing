<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_findings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->string('owasp_code', 4);                    // A01 .. A10
            $table->unsignedSmallInteger('count')->default(1);  // jumlah temuan
            $table->string('status', 20)->default('open');      // open | partially_open | close
            $table->text('note')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['ticket_id', 'owasp_code']);
            $table->index('owasp_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_findings');
    }
};
