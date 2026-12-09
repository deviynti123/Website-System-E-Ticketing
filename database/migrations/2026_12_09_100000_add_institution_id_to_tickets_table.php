<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('institution_id')->nullable()->after('incident_type')->constrained('institutions')->nullOnDelete();
        });

        // Tiket lama: nama instansi yang sama (setelah dirapikan) mendapat satu ID instansi yang sama.
        $ids = DB::table('institutions')->pluck('id', 'name_key')->all();

        foreach (DB::table('tickets')->orderBy('id')->get(['id', 'institution_name', 'pic_name', 'pic_email', 'pic_phone']) as $ticket) {
            $key = trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii(trim($ticket->institution_name)))) ?? '');
            if ($key === '') {
                continue;
            }

            if (! isset($ids[$key])) {
                $ids[$key] = DB::table('institutions')->insertGetId([
                    'name' => $ticket->institution_name,
                    'name_key' => $key,
                    'pic_name' => $ticket->pic_name !== '-' ? $ticket->pic_name : null,
                    'pic_email' => $ticket->pic_email !== '-' ? $ticket->pic_email : null,
                    'pic_phone' => $ticket->pic_phone !== '-' ? $ticket->pic_phone : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('tickets')->where('id', $ticket->id)->update([
                'institution_id' => $ids[$key],
                'institution_name' => DB::table('institutions')->where('id', $ids[$key])->value('name'),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('institution_id');
        });
    }
};
