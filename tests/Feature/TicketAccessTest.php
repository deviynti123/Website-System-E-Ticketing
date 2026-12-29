<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\TicketFinding;
use App\Models\User;
use App\Services\TicketWorkflow;
use App\Support\OwaspProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TicketAccessTest extends TestCase
{
    use RefreshDatabase;

    private function ticketAtStage(string $stage, bool $withFinding = false): Ticket
    {
        $ticket = app(TicketWorkflow::class)->submit([
            'institution_name' => 'Dinas Contoh',
            'pic_name' => 'Budi',
            'pic_email' => 'budi@contoh.id',
            'pic_phone' => '0812',
        ], [], Ticket::SERVICE_PENTEST);

        $ticket->update(['stage' => $stage]);

        if ($withFinding) {
            TicketFinding::create([
                'ticket_id' => $ticket->id,
                'owasp_code' => $this->firstCategoryCode(),
                'assessment' => TicketFinding::ASSESS_FINDING,
                'count' => 1,
                'status' => TicketFinding::STATUS_OPEN,
            ]);
        }

        return $ticket->refresh();
    }

    private function firstCategoryCode(): string
    {
        return OwaspProgress::categories(Ticket::SERVICE_PENTEST)->first()['code'];
    }

    private function pelaksanaOn(Ticket $ticket): User
    {
        $user = User::factory()->pelaksana()->create();
        $ticket->members()->attach($user->id);

        return $user;
    }

    #[Test]
    public function pelaksana_yang_tidak_ditugaskan_ditolak_di_analisis(): void
    {
        $ticket = $this->ticketAtStage(Ticket::STAGE_ASSIGNED);
        $outsider = User::factory()->pelaksana()->create();

        $this->actingAs($outsider)->get(route('analysis.show', $ticket->code))->assertForbidden();
        $this->actingAs($outsider)->put(route('analysis.update', $ticket->code), [])->assertForbidden();
    }

    #[Test]
    public function piket_ditolak_di_analisis_perbaikan_dan_verifikasi(): void
    {
        $ticket = $this->ticketAtStage(Ticket::STAGE_VERIFICATION);
        $piket = User::factory()->piket()->create();

        $this->actingAs($piket)->get(route('analysis.show', $ticket->code))->assertForbidden();
        $this->actingAs($piket)->get(route('remediation.show', $ticket->code))->assertForbidden();
        $this->actingAs($piket)->get(route('remediation.result', $ticket->code))->assertForbidden();
        $this->actingAs($piket)->put(route('remediation.verify', $ticket->code), [])->assertForbidden();
        $this->actingAs($piket)->post(route('remediation.reopen', $ticket->code))->assertForbidden();
    }

    #[Test]
    public function pelaksana_yang_tidak_ditugaskan_ditolak_di_perbaikan_dan_verifikasi(): void
    {
        $ticket = $this->ticketAtStage(Ticket::STAGE_VERIFICATION);
        $outsider = User::factory()->pelaksana()->create();

        $this->actingAs($outsider)->get(route('remediation.show', $ticket->code))->assertForbidden();
        $this->actingAs($outsider)->get(route('remediation.result', $ticket->code))->assertForbidden();
        $this->actingAs($outsider)->post(route('remediation.store', $ticket->code), [])->assertForbidden();
        $this->actingAs($outsider)->put(route('remediation.verify', $ticket->code), [])->assertForbidden();
    }

    #[Test]
    public function pelaksana_yang_ditugaskan_ketua_dan_admin_bisa_membuka_analisis(): void
    {
        $ticket = $this->ticketAtStage(Ticket::STAGE_ASSIGNED);
        $member = $this->pelaksanaOn($ticket);

        foreach ([$member, User::factory()->ketua()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->get(route('analysis.show', $ticket->code))->assertOk();
        }
    }

    #[Test]
    public function halaman_analisis_menampilkan_tiket_yang_sudah_ditugaskan_ke_pelaksana(): void
    {
        $ticket = $this->ticketAtStage(Ticket::STAGE_ASSIGNED);
        $member = $this->pelaksanaOn($ticket);
        $other = $this->ticketAtStage(Ticket::STAGE_ASSIGNED);

        $this->actingAs($member)
            ->get(route('analysis.show'))
            ->assertOk()
            ->assertSee($ticket->code)
            ->assertSee(route('analysis.show', $ticket->code), false)
            ->assertDontSee(route('analysis.show', $other->code), false);
    }

    #[Test]
    public function tiket_otomatis_ditutup_saat_semua_temuan_close(): void
    {
        $ticket = $this->ticketAtStage(Ticket::STAGE_VERIFICATION, withFinding: true);
        $member = $this->pelaksanaOn($ticket);

        $this->actingAs($member)
            ->put(route('remediation.verify', $ticket->code), [
                'status' => [$this->firstCategoryCode() => 'close'],
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame(Ticket::STAGE_CLOSED, $ticket->stage);
        $this->assertNotNull($ticket->closed_at);
        $this->assertTrue($ticket->activities()->where('action', 'closed')->exists());
    }

    #[Test]
    public function tiket_yang_melewati_deadline_ditutup_otomatis_oleh_perintah_terjadwal(): void
    {
        $lewat = $this->ticketAtStage(Ticket::STAGE_VERIFICATION);
        $lewat->update(['end_date' => now()->subDay()->toDateString()]);
        $masihAdaWaktu = $this->ticketAtStage(Ticket::STAGE_VERIFICATION);
        $masihAdaWaktu->update(['end_date' => now()->addDay()->toDateString()]);

        $this->artisan('tickets:close-expired')->assertSuccessful();

        $this->assertSame(Ticket::STAGE_CLOSED, $lewat->refresh()->stage);
        $this->assertTrue($lewat->activities()->where('action', 'closed')->exists());
        $this->assertSame(Ticket::STAGE_VERIFICATION, $masihAdaWaktu->refresh()->stage);
    }

    #[Test]
    public function halaman_verifikasi_hanya_menampilkan_kategori_yang_punya_temuan(): void
    {
        $ticket = $this->ticketAtStage(Ticket::STAGE_VERIFICATION, withFinding: true);
        $member = $this->pelaksanaOn($ticket);

        $this->actingAs($member)
            ->get(route('remediation.result', $ticket->code))
            ->assertOk()
            ->assertSee($this->firstCategoryCode())
            ->assertDontSee('Tidak ada temuan');
    }

    #[Test]
    public function lencana_status_di_halaman_verifikasi_mengikuti_tahap_tiket(): void
    {
        $ticket = $this->ticketAtStage(Ticket::STAGE_CLOSED);
        $member = $this->pelaksanaOn($ticket);

        $this->actingAs($member)
            ->get(route('remediation.result', $ticket->code))
            ->assertOk()
            ->assertSeeText('Closed');
    }

    #[Test]
    public function tiket_tetap_terbuka_selama_masih_ada_temuan_open(): void
    {
        $ticket = $this->ticketAtStage(Ticket::STAGE_VERIFICATION, withFinding: true);
        $member = $this->pelaksanaOn($ticket);

        $this->actingAs($member)
            ->put(route('remediation.verify', $ticket->code), [
                'status' => [$this->firstCategoryCode() => 'partially_open'],
            ])
            ->assertRedirect();

        $this->assertSame(Ticket::STAGE_VERIFICATION, $ticket->refresh()->stage);
    }

    #[Test]
    public function pelaksana_tidak_bisa_menutup_manual(): void
    {
        $ticket = $this->ticketAtStage(Ticket::STAGE_VERIFICATION, withFinding: true);
        $member = $this->pelaksanaOn($ticket);

        $this->actingAs($member)
            ->put(route('remediation.verify', $ticket->code), ['action' => 'close'])
            ->assertForbidden();

        $this->assertSame(Ticket::STAGE_VERIFICATION, $ticket->refresh()->stage);
    }

    #[Test]
    public function ketua_bisa_menutup_manual_walau_temuan_belum_close(): void
    {
        $ticket = $this->ticketAtStage(Ticket::STAGE_VERIFICATION, withFinding: true);
        $ketua = User::factory()->ketua()->create();

        $this->actingAs($ketua)
            ->put(route('remediation.verify', $ticket->code), ['action' => 'close'])
            ->assertRedirect();

        $this->assertSame(Ticket::STAGE_CLOSED, $ticket->refresh()->stage);
    }

    #[Test]
    public function pelaksana_hanya_melihat_tiketnya_sendiri_di_daftar_tiket(): void
    {
        $mine = $this->ticketAtStage(Ticket::STAGE_ASSIGNED);
        $other = $this->ticketAtStage(Ticket::STAGE_ASSIGNED);
        $member = $this->pelaksanaOn($mine);

        $response = $this->actingAs($member)->get(route('list.pentest'))->assertOk();

        $response->assertSee($mine->code);
        $response->assertDontSee($other->code);
    }

    #[Test]
    public function simpan_otomatis_menjawab_json_dan_menutup_tiket_saat_semua_close(): void
    {
        $ticket = $this->ticketAtStage(Ticket::STAGE_VERIFICATION, withFinding: true);
        $member = $this->pelaksanaOn($ticket);
        $code = $this->firstCategoryCode();

        $this->actingAs($member)
            ->putJson(route('remediation.verify', $ticket->code), ['status' => [$code => 'partially_open']])
            ->assertOk()
            ->assertJson(['closed' => false]);

        $this->assertSame(Ticket::STAGE_VERIFICATION, $ticket->refresh()->stage);

        $this->actingAs($member)
            ->putJson(route('remediation.verify', $ticket->code), ['status' => [$code => 'close']])
            ->assertOk()
            ->assertJson(['closed' => true]);

        $this->assertSame(Ticket::STAGE_CLOSED, $ticket->refresh()->stage);
    }

    #[Test]
    public function simpan_otomatis_ditolak_untuk_pelaksana_yang_tidak_ditugaskan(): void
    {
        $ticket = $this->ticketAtStage(Ticket::STAGE_VERIFICATION, withFinding: true);
        $outsider = User::factory()->pelaksana()->create();

        $this->actingAs($outsider)
            ->putJson(route('remediation.verify', $ticket->code), ['status' => [$this->firstCategoryCode() => 'close']])
            ->assertForbidden();
    }
}
