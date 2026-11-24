<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_findings', function (Blueprint $table) {
            $table->json('details')->nullable()->after('count'); // {"idor": 2, "csrf": 1}
        });
    }

    public function down(): void
    {
        Schema::table('ticket_findings', function (Blueprint $table) {
            $table->dropColumn('details');
        });
    }
};