<?php

namespace Database\Seeders;

use App\Models\Institution;
use App\Models\RemediationReport;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Semua akun berpassword "password" (hanya untuk development!).
     */
    public function run(): void
    {
        User::create(['name' => 'Admin CSIRT', 'email' => 'admin@csirt.test', 'password' => 'password', 'role' => User::ROLE_ADMIN]);

        // Akun piket, ketua, dan satu pelaksana contoh
        $this->call(RoleUserSeeder::class);

        $analyst = [];
        foreach (['Jane Doe', 'James Smith', 'John Wayne', 'Olivia Smith', 'Richard Roe'] as $name) {
            $analyst[$name] = User::create([
                'name' => $name,
                'email' => strtolower(str_replace(' ', '.', $name)).'@csirt.test',
                'password' => 'password',
                'role' => User::ROLE_PELAKSANA,
            ]);
        }

        $instansi = User::create([
            'name' => 'Rizky Pratama', 'email' => 'rizky.pratama@jabarprov.go.id',
            'password' => 'password', 'role' => User::ROLE_PIKET,
        ]);

        // Satu tiket di tiap tahap, meniru data contoh di desain dashboard.
        $this->ticket($instansi, [], [
            'service_type' => 'pentest', 'institution_name' => 'Diskominfo Prov. Jabar',
            'target' => 'Portal Layanan Publik (jabarprov.go.id)',
            'stage' => Ticket::STAGE_SUBMITTED,
        ], [], '-10 minutes');

        $this->ticket($instansi, [$analyst['James Smith']], [
            'service_type' => 'incident', 'incident_type' => 'ransomware',
            'institution_name' => 'Bappeda Kota Bandung', 'target' => 'Sistem Informasi Perencanaan Daerah',
            'stage' => Ticket::STAGE_ANALYSIS,
        ], ['A01' => [2, 'open'], 'A03' => [1, 'open']], '-25 minutes');

        $this->ticket($instansi, [$analyst['Jane Doe']], [
            'service_type' => 'pentest', 'institution_name' => 'Dinas Kesehatan Prov. Jabar',
            'target' => 'Database Rekam Medis Terintegrasi',
            'stage' => Ticket::STAGE_ASSIGNED,
        ], [], '-1 hour');

        $this->ticket($instansi, [$analyst['John Wayne']], [
            'service_type' => 'incident', 'incident_type' => 'defacement',
            'institution_name' => 'RSUD Al-Ihsan Daerah', 'target' => 'Server Antrean & Layanan Pasien Online',
            'stage' => Ticket::STAGE_REMEDIATION,
        ], ['A02' => [1, 'open'], 'A05' => [2, 'partially_open'], 'A07' => [1, 'open']], '-2 hours');

        $this->ticket($instansi, [$analyst['Olivia Smith']], [
            'service_type' => 'pentest', 'institution_name' => 'Bapenda (Pendapatan Daerah)',
            'target' => 'E-Samsat & Gateway Retribusi Pajak',
            'stage' => Ticket::STAGE_CLOSED, 'closed_at' => now()->subHours(3),
        ], ['A01' => [1, 'close'], 'A03' => [2, 'close'], 'A05' => [1, 'close']], '-3 hours', remediation: true);

        $this->ticket($instansi, [$analyst['Richard Roe']], [
            'service_type' => 'incident', 'incident_type' => 'ransomware',
            'institution_name' => 'Dinas Pendidikan Kab. Bogor', 'target' => 'Aplikasi PPDB Online Sekolah Negeri',
            'stage' => Ticket::STAGE_CLOSED, 'closed_at' => now()->subHours(4),
        ], ['A07' => [1, 'close'], 'A09' => [1, 'close']], '-4 hours', remediation: true);
    }

    /**
     * @param  list<User>  $members  pelaksana yang ditugaskan (kosong = belum ditugaskan)
     * @param  array<string,array{0:int,1:string}>  $findings  ['A01' => [jumlah, status]]
     */
    private function ticket(User $requester, array $members, array $attrs, array $findings, string $updated, bool $remediation = false): void
    {
        $institution = Institution::firstOrCreate(
            ['name_key' => Institution::keyFor($attrs['institution_name'])],
            ['name' => $attrs['institution_name'], 'pic_name' => $requester->name, 'pic_email' => $requester->email],
        );

        $ticket = Ticket::create($attrs + [
            'institution_id' => $institution->id,
            'team' => $members === [] ? null : collect($members)->pluck('name')->implode(', '),
            'institution_number' => 'ST/941/KOMINFO/X/2026',
            'pic_name' => $requester->name,
            'pic_email' => $requester->email,
            'pic_phone' => '+62 812-9876-5432',
            'team_email' => 'tim@csirt.test',
            'start_date' => now()->addDays(3)->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
            'requested_by' => $requester->id,
            'assigned_at' => $members === [] ? null : now()->subDay(),
        ]);

        $ticket->members()->attach(collect($members)->pluck('id')->all());

        $ticket->update(['code' => sprintf('TCK-%03d', $ticket->id)]);

        foreach ($findings as $code => [$count, $status]) {
            $ticket->findings()->create(['owasp_code' => $code, 'count' => $count, 'status' => $status]);
        }

        if ($remediation) {
            RemediationReport::create([
                'ticket_id' => $ticket->id, 'round' => 1, 'name' => 'laporan-perbaikan.pdf',
                'path' => 'seed/laporan-perbaikan.pdf', 'size' => 2_400_000,
                'sha256' => hash('sha256', 'seed-'.$ticket->id), 'submitted_by' => $requester->id,
            ]);
        }

        // Atur "waktu update" supaya kolom Waktu Update di dashboard bervariasi.
        DB::table('tickets')->where('id', $ticket->id)->update(['updated_at' => now()->modify($updated)]);
    }
}
