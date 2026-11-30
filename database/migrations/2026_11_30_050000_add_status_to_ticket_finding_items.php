<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_finding_items', function (Blueprint $table) {
            $table->string('status', 20)->default('open')->after('count'); // open | close
        });
    }

    public function down(): void
    {
        Schema::table('ticket_finding_items', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
