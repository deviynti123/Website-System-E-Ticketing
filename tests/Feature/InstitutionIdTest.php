<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class InstitutionIdTest extends TestCase
{
    use RefreshDatabase;

    private function submit(string $institution, string $service = Ticket::SERVICE_PENTEST): Ticket
    {
        return app(TicketWorkflow::class)->submit([
            'institution_name' => $institution,
            'pic_name' => 'Budi',
            'pic_email' => 'budi@contoh.id',
            'pic_phone' => '0812',
            'team' => 'Tim A',
        ], [], $service);
    }

    #[Test]
    public function nama_instansi_yang_sama_memakai_satu_id_dan_satu_penulisan(): void
    {
        $first = $this->submit('Dinas Pendidikan');
        $second = $this->submit('dinas  pendidikan.');
        $other = $this->submit('RSUD Satu', Ticket::SERVICE_INCIDENT);

        $this->assertSame($first->institution_id, $second->fresh()->institution_id);
        $this->assertNotSame($first->institution_id, $other->institution_id);
        $this->assertSame('Dinas Pendidikan', $second->fresh()->institution_name);
        $this->assertSame(2, Institution::count());
    }

    #[Test]
    public function kode_instansi_diformat_tiga_digit(): void
    {
        $institution = Institution::factory()->create();

        $this->assertSame(sprintf('INS-%03d', $institution->id), $institution->code());
    }

    #[Test]
    public function dashboard_menampilkan_id_instansi_di_tabel(): void
    {
        $ticket = $this->submit('Dinas Pendidikan');

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(sprintf('INS-%03d', $ticket->institution_id));
    }
}
