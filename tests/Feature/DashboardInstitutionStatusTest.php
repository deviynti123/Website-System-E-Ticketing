<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Ticket;
use App\Models\TicketFinding;
use App\Models\TicketFindingItem;
use App\Models\User;
use App\Services\TicketWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DashboardInstitutionStatusTest extends TestCase
{
    use RefreshDatabase;

    private function ticket(string $institution, string $stage): Ticket
    {
        $ticket = app(TicketWorkflow::class)->submit([
            'institution_name' => $institution,
            'pic_name' => 'Budi',
            'pic_email' => 'budi@contoh.id',
            'pic_phone' => '0812',
        ], [], Ticket::SERVICE_PENTEST);

        $ticket->update(['stage' => $stage]);

        return $ticket;
    }

    /**
     * @return array<string,array<string,mixed>> baris infografis, dikunci dengan nama instansi
     */
    private function rowsFor(User $user): array
    {
        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        return collect($response->viewData('institutionStatus'))->keyBy('name')->all();
    }

    #[Test]
    public function tiket_dihitung_open_ongoing_closed_per_instansi(): void
    {
        $this->ticket('Dinas A', Ticket::STAGE_SUBMITTED);
        $this->ticket('Dinas A', Ticket::STAGE_ASSIGNED);
        $this->ticket('Dinas A', Ticket::STAGE_ANALYSIS);
        $this->ticket('Dinas A', Ticket::STAGE_REMEDIATION);
        $this->ticket('Dinas A', Ticket::STAGE_VERIFICATION);
        $this->ticket('Dinas A', Ticket::STAGE_CLOSED);
        $this->ticket('Dinas B', Ticket::STAGE_CLOSED);

        $rows = $this->rowsFor(User::factory()->ketua()->create());

        $this->assertSame(['open' => 2, 'ongoing' => 3, 'closed' => 1, 'total' => 6], collect($rows['Dinas A'])->only(['open', 'ongoing', 'closed', 'total'])->all());
        $this->assertSame(['open' => 0, 'ongoing' => 0, 'closed' => 1, 'total' => 1], collect($rows['Dinas B'])->only(['open', 'ongoing', 'closed', 'total'])->all());
    }

    #[Test]
    public function nama_instansi_yang_sama_digabung_lewat_id_instansi(): void
    {
        $this->ticket('Dinas Pendidikan', Ticket::STAGE_SUBMITTED);
        $this->ticket('dinas  pendidikan.', Ticket::STAGE_CLOSED);

        $rows = $this->rowsFor(User::factory()->piket()->create());

        $this->assertCount(1, $rows);
        $this->assertSame(2, $rows['Dinas Pendidikan']['total']);
        $this->assertSame(Institution::codeFor(Institution::firstOrFail()->id), $rows['Dinas Pendidikan']['code']);
    }

    #[Test]
    public function instansi_dengan_tiket_terbanyak_tampil_paling_atas(): void
    {
        $this->ticket('Sedikit', Ticket::STAGE_SUBMITTED);
        foreach (range(1, 3) as $i) {
            $this->ticket('Banyak', Ticket::STAGE_CLOSED);
        }

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))->assertOk();

        $this->assertSame(['Banyak', 'Sedikit'], collect($response->viewData('institutionStatus'))->pluck('name')->all());
    }

    #[Test]
    public function pelaksana_melihat_semua_tiket_di_infografis_seperti_role_lain(): void
    {
        $pelaksana = User::factory()->pelaksana()->create();
        $mine = $this->ticket('Dinas A', Ticket::STAGE_ANALYSIS);
        $this->ticket('Dinas A', Ticket::STAGE_CLOSED);
        $this->ticket('Dinas B', Ticket::STAGE_SUBMITTED);
        $mine->members()->attach($pelaksana->id);

        $rows = $this->rowsFor($pelaksana);

        $this->assertEqualsCanonicalizing(['Dinas A', 'Dinas B'], array_keys($rows));
        $this->assertSame(2, $rows['Dinas A']['total']);
    }

    #[Test]
    public function distribusi_owasp_dipecah_menurut_status_temuan(): void
    {
        $ticket = $this->ticket('Dinas A', Ticket::STAGE_VERIFICATION);
        $finding = TicketFinding::create([
            'ticket_id' => $ticket->id,
            'owasp_code' => 'A01',
            'assessment' => TicketFinding::ASSESS_FINDING,
            'count' => 3,
            'status' => TicketFinding::STATUS_OPEN,
        ]);
        foreach ([[TicketFindingItem::STATUS_OPEN, 'IDOR'], [TicketFindingItem::STATUS_CLOSE, 'CSRF'], [TicketFindingItem::STATUS_CLOSE, 'Path traversal']] as [$status, $label]) {
            $finding->items()->create(['code' => strtolower(str_replace(' ', '-', $label)), 'label' => $label, 'count' => 1, 'status' => $status]);
        }

        $response = $this->actingAs(User::factory()->ketua()->create())->get(route('dashboard'))->assertOk();

        $this->assertSame(['open' => 1, 'partial' => 0, 'close' => 2], $response->viewData('owaspStatus')['A01']);
        $response->assertSee('Open 1')->assertSee('Close 2')->assertSee('Status Temuan OWASP');
    }

    #[Test]
    public function halaman_dashboard_menampilkan_bagian_status_per_instansi(): void
    {
        $this->ticket('Dinas A', Ticket::STAGE_SUBMITTED);

        $this->actingAs(User::factory()->ketua()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Status Tiket per Instansi')
            ->assertSee('Dinas A');
    }
}
