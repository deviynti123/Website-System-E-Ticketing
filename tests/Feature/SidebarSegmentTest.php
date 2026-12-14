<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SidebarSegmentTest extends TestCase
{
    use RefreshDatabase;

    private function segmentTitle(string $title): string
    {
        return 'uppercase tracking-wider text-slate-400">'.$title.'</span>';
    }

    /**
     * @param  array<int,string>  $visible
     */
    private function assertSegments(User $user, array $visible): void
    {
        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        foreach (['Admin', 'Tim Piket', 'Ketua Piket', 'Pelaksana'] as $title) {
            in_array($title, $visible, true)
                ? $response->assertSee($this->segmentTitle($title), false)
                : $response->assertDontSee($this->segmentTitle($title), false);
        }
    }

    #[Test]
    public function piket_hanya_melihat_segmen_tim_piket(): void
    {
        $this->assertSegments(User::factory()->piket()->create(), ['Tim Piket']);
    }

    #[Test]
    public function ketua_hanya_melihat_segmen_ketua_piket(): void
    {
        $this->assertSegments(User::factory()->ketua()->create(), ['Ketua Piket']);
    }

    #[Test]
    public function pelaksana_hanya_melihat_segmen_pelaksana(): void
    {
        $this->assertSegments(User::factory()->pelaksana()->create(), ['Pelaksana']);
    }

    #[Test]
    public function admin_melihat_semua_segmen_dengan_segmen_admin_paling_atas(): void
    {
        $user = User::factory()->admin()->create();
        $this->assertSegments($user, ['Admin', 'Tim Piket', 'Ketua Piket', 'Pelaksana']);

        $html = $this->actingAs($user)->get(route('dashboard'))->getContent();
        $this->assertLessThan(
            strpos($html, $this->segmentTitle('Tim Piket')),
            strpos($html, $this->segmentTitle('Admin')),
        );
    }

    #[Test]
    public function item_pengajuan_dibedakan_lewat_service(): void
    {
        $this->actingAs(User::factory()->piket()->create())
            ->get(route('tickets.create', ['service' => 'incident']))
            ->assertOk()
            ->assertSee('title="Pengajuan Tiket Tanggap Insiden"', false);
    }

    #[Test]
    public function piket_tidak_bisa_membuka_antrean_penugasan(): void
    {
        $this->actingAs(User::factory()->piket()->create())->get(route('team-assignment.index'))->assertForbidden();
        $this->actingAs(User::factory()->pelaksana()->create())->get(route('team-assignment.index'))->assertForbidden();
    }

    #[Test]
    public function ketua_dan_admin_bisa_membuka_antrean_penugasan(): void
    {
        $this->actingAs(User::factory()->ketua()->create())->get(route('team-assignment.index'))->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get(route('team-assignment.index'))->assertOk();
    }
}
