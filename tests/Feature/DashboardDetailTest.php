<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\TicketFinding;
use App\Models\TicketFindingItem;
use App\Models\User;
use App\Services\TicketWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DashboardDetailTest extends TestCase
{
    use RefreshDatabase;

    private function ticket(string $institution, string $service = Ticket::SERVICE_PENTEST): Ticket
    {
        return app(TicketWorkflow::class)->submit([
            'institution_name' => $institution,
            'pic_name' => 'Budi',
            'pic_email' => 'budi@contoh.id',
            'pic_phone' => '0812',
        ], [], $service);
    }

    private function findingWithItems(Ticket $ticket, string $code, array $statuses): void
    {
        $finding = TicketFinding::create([
            'ticket_id' => $ticket->id,
            'owasp_code' => $code,
            'assessment' => TicketFinding::ASSESS_FINDING,
            'count' => count($statuses),
            'status' => TicketFinding::STATUS_OPEN,
        ]);

        foreach ($statuses as $i => $status) {
            $finding->items()->create(['code' => "item-{$i}", 'label' => "Temuan {$i}", 'count' => 1, 'status' => $status]);
        }
    }

    #[Test]
    public function halaman_detail_menampilkan_instansi_kerentanan_dan_status_temuan(): void
    {
        $a = $this->ticket('Dinas A');
        $this->ticket('Dinas A');
        $this->findingWithItems($a, 'A01', [
            TicketFindingItem::STATUS_OPEN,
            TicketFindingItem::STATUS_PARTIALLY_OPEN,
            TicketFindingItem::STATUS_CLOSE,
            TicketFindingItem::STATUS_CLOSE,
        ]);
        $this->ticket('Dinas Insiden', Ticket::SERVICE_INCIDENT);

        $response = $this->actingAs(User::factory()->ketua()->create())
            ->get(route('dashboard.detail', 'uji-penetrasi'))
            ->assertOk()
            ->assertSee('Layanan Uji Penetrasi')
            ->assertSee('Dinas A')
            ->assertSee('Broken Access Control')
            ->assertDontSee('Dinas Insiden');

        $totals = $response->viewData('totals');
        $this->assertSame(1, $totals['institutions']);
        $this->assertSame(2, $totals['tickets']);
        $this->assertSame(1, $totals['open']);
        $this->assertSame(1, $totals['partial']);
        $this->assertSame(2, $totals['close']);
    }

    #[Test]
    public function halaman_detail_insiden_hanya_memuat_tiket_tanggap_insiden(): void
    {
        $this->ticket('Dinas A');
        $this->ticket('Dinas Insiden', Ticket::SERVICE_INCIDENT);

        $this->actingAs(User::factory()->pelaksana()->create())
            ->get(route('dashboard.detail', 'tanggap-insiden'))
            ->assertOk()
            ->assertSee('Dinas Insiden')
            ->assertDontSee('Dinas A');
    }

    #[Test]
    public function jenis_halaman_yang_tidak_dikenal_menghasilkan_404(): void
    {
        $this->actingAs(User::factory()->ketua()->create())
            ->get(route('dashboard.detail', 'tidak-ada'))
            ->assertNotFound();
    }

    #[Test]
    public function dashboard_punya_tautan_lihat_detail_untuk_tiap_chart(): void
    {
        $this->actingAs(User::factory()->ketua()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('dashboard.detail', 'uji-penetrasi'), false)
            ->assertSee(route('dashboard.detail', 'tanggap-insiden'), false)
            ->assertSee(route('dashboard.detail', 'status-insiden'), false);
    }

    #[Test]
    public function tamu_diarahkan_ke_login(): void
    {
        $this->get(route('dashboard.detail', 'uji-penetrasi'))->assertRedirect(route('login'));
    }
}
