<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TicketImportTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = ['Kode', 'Nama Instansi', 'Jenis Layanan', 'Kategori', 'Temuan', 'PIC', 'Email', 'No Telp', 'Tim', 'Tanggal Mulai', 'Tanggal Selesai'];

    #[Test]
    public function baris_dengan_kode_sama_digabung_menjadi_satu_tiket(): void
    {
        $importer = app(TicketImporter::class);

        $preview = $importer->preview([
            self::HEADER,
            ['1', 'Dinas Kominfo', 'Uji Penetrasi', 'A01', 'Akses admin', 'Budi', 'b@a.id', '0812', 'Tim A', '01/12/2026', '15/12/2026'],
            ['1', 'Dinas Kominfo', 'Uji Penetrasi', 'A03 Injection', 'SQL injection', '', '', '', '', '', ''],
            ['1', 'Dinas Kominfo', 'Uji Penetrasi', 'Injection', 'XSS', '', '', '', '', '', ''],
            ['2', 'RSUD', 'Tanggap Insiden', 'RW', 'Berkas terenkripsi', '', '', '', '', '', ''],
        ]);

        $this->assertSame(2, $preview['summary']['ok']);
        $this->assertSame(4, $preview['summary']['findings']);

        $result = $importer->commit($preview['tickets'], User::factory()->create());

        $this->assertSame(['created' => 2, 'failed' => 0], $result);

        $pentest = Ticket::where('service_type', 'pentest')->firstOrFail();
        $this->assertSame(Ticket::STAGE_ANALYSIS, $pentest->stage);
        $this->assertSame(['A01' => 1, 'A03' => 2], $pentest->findings->pluck('count', 'owasp_code')->all());
        $this->assertSame('2026-12-15', $pentest->end_date->toDateString());

        $this->assertSame('ransomware', Ticket::where('service_type', 'incident')->value('incident_type'));
        $this->assertSame(2, Institution::count());
    }

    #[Test]
    public function baris_bermasalah_ditandai_error_dan_tidak_dibuat(): void
    {
        $importer = app(TicketImporter::class);

        $preview = $importer->preview([
            self::HEADER,
            ['1', 'Dinas A', 'Lainnya', 'A01', 'x', '', '', '', '', '', ''],
            ['2', 'Dinas B', 'Uji Penetrasi', 'RW', 'x', '', '', '', '', '', ''],
            ['3', 'Dinas C', 'Uji Penetrasi', 'A01', '', '', '', '', '', '', ''],
            ['4', 'Dinas D', 'Uji Penetrasi', '', '', '', 'bukan-email', '', '', '', ''],
            ['5', 'Dinas E', 'Uji Penetrasi', '', '', '', '', '', '', '', ''],
        ]);

        $this->assertSame(1, $preview['summary']['ok']);
        $this->assertSame(4, $preview['summary']['error']);

        $this->assertSame(['created' => 1, 'failed' => 0], $importer->commit($preview['tickets']));
        $this->assertSame(1, Ticket::count());
    }

    #[Test]
    public function tanggal_serial_excel_dibaca(): void
    {
        $preview = app(TicketImporter::class)->preview([
            self::HEADER,
            ['1', 'Dinas A', 'Uji Penetrasi', '', '', '', '', '', '', '46357', '46371'],
        ]);

        $this->assertSame('2026-12-01', $preview['tickets'][0]['start_date']);
        $this->assertSame('2026-12-15', $preview['tickets'][0]['end_date']);
    }

    #[Test]
    public function kolom_wajib_harus_ada(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(TicketImporter::class)->preview([['Foo', 'Bar'], ['a', 'b']]);
    }

    #[Test]
    public function alur_unggah_pratinjau_lalu_buat_tiket(): void
    {
        $user = User::factory()->create();
        $csv = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($csv, implode(',', self::HEADER)."\n1,Dinas Baru,Uji Penetrasi,A01,Akses admin,,,,,,\n");
        $file = new UploadedFile($csv, 'tiket.csv', null, null, true);

        $this->actingAs($user)->post(route('ticket-import.preview'), ['file' => $file])
            ->assertRedirect(route('ticket-import.index'));
        $this->assertSame(0, Ticket::count());

        $this->actingAs($user)->post(route('ticket-import.store'))
            ->assertRedirect(route('dashboard'));
        $this->assertSame('Dinas Baru', Ticket::first()->institution_name);
    }

    #[Test]
    public function halaman_impor_hanya_untuk_yang_login(): void
    {
        $this->get(route('ticket-import.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('ticket-import.template'))
            ->assertOk();
    }
}
