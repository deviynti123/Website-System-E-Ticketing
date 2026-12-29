<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAssignedToYou;
use App\Notifications\TicketNeedsTeamAssignment;
use App\Services\TicketWorkflow;
use App\Support\TicketHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TeamAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private function ticketWithoutTeam(): Ticket
    {
        return app(TicketWorkflow::class)->submit([
            'institution_name' => 'Dinas Contoh',
            'pic_name' => 'Budi',
            'pic_email' => 'budi@contoh.id',
            'pic_phone' => '0812',
        ], [], Ticket::SERVICE_PENTEST);
    }

    private function user(string $role, ?string $name = null): User
    {
        return User::factory()->create(array_filter(['role' => $role, 'name' => $name]));
    }

    /**
     * @param  array<int,int>  $memberIds
     * @return array<string,mixed>
     */
    private function payload(array $memberIds): array
    {
        return [
            'members' => $memberIds,
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-27',
        ];
    }

    #[Test]
    public function tiket_tanpa_tim_menunggu_penugasan(): void
    {
        $this->assertSame(Ticket::STAGE_SUBMITTED, $this->ticketWithoutTeam()->stage);
    }

    #[Test]
    public function ketua_piket_bisa_menugaskan_banyak_anggota(): void
    {
        $ketua = $this->user(User::ROLE_KETUA);
        $andi = $this->user(User::ROLE_PELAKSANA, 'Andi');
        $budi = $this->user(User::ROLE_PELAKSANA, 'Budi');
        $ticket = $this->ticketWithoutTeam();

        $this->actingAs($ketua)->get(route('team-assignment.show', $ticket->code))->assertOk();

        $this->actingAs($ketua)
            ->put(route('team-assignment.update', $ticket->code), $this->payload([$budi->id, $andi->id]))
            ->assertRedirect(route('dashboard'));

        $ticket->refresh();
        $this->assertSame(Ticket::STAGE_ASSIGNED, $ticket->stage);
        $this->assertEqualsCanonicalizing([$andi->id, $budi->id], $ticket->members()->pluck('users.id')->all());
        $this->assertSame('Andi, Budi', $ticket->team);
        $this->assertSame($ketua->id, $ticket->assigned_by);
    }

    #[Test]
    public function tiap_anggota_yang_ditugaskan_menerima_notifikasi(): void
    {
        Notification::fake();

        $andi = $this->user(User::ROLE_PELAKSANA, 'Andi');
        $budi = $this->user(User::ROLE_PELAKSANA, 'Budi');
        $lain = $this->user(User::ROLE_PELAKSANA, 'Lain');
        $ticket = $this->ticketWithoutTeam();

        $this->actingAs($this->user(User::ROLE_KETUA))
            ->put(route('team-assignment.update', $ticket->code), $this->payload([$andi->id, $budi->id]));

        Notification::assertSentTo([$andi, $budi], TicketAssignedToYou::class);
        Notification::assertNotSentTo($lain, TicketAssignedToYou::class);
    }

    #[Test]
    public function notifikasi_tim_berisi_tautan_ke_halaman_analisis(): void
    {
        $andi = $this->user(User::ROLE_PELAKSANA, 'Andi');
        $ticket = $this->ticketWithoutTeam();

        app(TicketWorkflow::class)->assignTeam($ticket, [
            'member_ids' => [$andi->id], 'start_date' => '2026-12-20', 'end_date' => '2026-12-27',
        ], $this->user(User::ROLE_KETUA));

        $notification = $andi->unreadNotifications()->firstOrFail();
        $this->assertSame(route('analysis.show', $ticket->code), $notification->data['url']);
    }

    #[Test]
    public function mengubah_tim_hanya_memberi_notifikasi_ke_anggota_baru_dan_tercatat(): void
    {
        $ketua = $this->user(User::ROLE_KETUA);
        $andi = $this->user(User::ROLE_PELAKSANA, 'Andi');
        $budi = $this->user(User::ROLE_PELAKSANA, 'Budi');
        $citra = $this->user(User::ROLE_PELAKSANA, 'Citra');
        $ticket = $this->ticketWithoutTeam();
        $workflow = app(TicketWorkflow::class);
        $schedule = ['start_date' => '2026-12-20', 'end_date' => '2026-12-27'];

        $workflow->assignTeam($ticket, ['member_ids' => [$andi->id, $budi->id]] + $schedule, $ketua);

        Notification::fake();
        $workflow->assignTeam($ticket, ['member_ids' => [$andi->id, $citra->id]] + $schedule, $ketua);

        Notification::assertSentTo($citra, TicketAssignedToYou::class);
        Notification::assertNotSentTo($andi, TicketAssignedToYou::class);
        Notification::assertNotSentTo($budi, TicketAssignedToYou::class);

        $ticket->refresh();
        $this->assertSame('Andi, Citra', $ticket->team);
        $this->assertSame(Ticket::STAGE_ASSIGNED, $ticket->stage);

        $changed = $ticket->activities()->where('action', 'team_changed')->firstOrFail();
        $this->assertSame(['Citra'], $changed->meta['added']);
        $this->assertSame(['Budi'], $changed->meta['removed']);
        $this->assertSame('Ditambah: Citra; Dihapus: Budi', TicketHistory::activity($changed)['detail']);
    }

    #[Test]
    public function menyimpan_tim_yang_sama_tidak_menambah_riwayat(): void
    {
        $ketua = $this->user(User::ROLE_KETUA);
        $andi = $this->user(User::ROLE_PELAKSANA, 'Andi');
        $ticket = $this->ticketWithoutTeam();
        $workflow = app(TicketWorkflow::class);
        $data = ['member_ids' => [$andi->id], 'start_date' => '2026-12-20', 'end_date' => '2026-12-27'];

        $workflow->assignTeam($ticket, $data, $ketua);
        $before = $ticket->activities()->count();
        $workflow->assignTeam($ticket, $data, $ketua);

        $this->assertSame($before, $ticket->activities()->count());
    }

    #[Test]
    public function nama_lainnya_bisa_ditulis_bebas_sebagai_anggota_tim(): void
    {
        $ketua = $this->user(User::ROLE_KETUA);
        $pelaksana = $this->user(User::ROLE_PELAKSANA);
        $ticket = $this->ticketWithoutTeam();

        $this->actingAs($ketua)
            ->put(route('team-assignment.update', $ticket->code), $this->payload([$pelaksana->id]) + ['extra_names' => 'Rina Wulandari, Doni Saputra'])
            ->assertSessionHasNoErrors();

        $ticket->refresh();
        $this->assertSame(['Rina Wulandari', 'Doni Saputra'], $ticket->extra_members);
        $this->assertStringContainsString('Rina Wulandari', $ticket->team);
        $this->assertSame(1, $ticket->members()->count());
    }

    #[Test]
    public function tim_boleh_hanya_berisi_nama_lainnya(): void
    {
        $ticket = $this->ticketWithoutTeam();

        $this->actingAs($this->user(User::ROLE_KETUA))
            ->put(route('team-assignment.update', $ticket->code), $this->payload([]) + ['extra_names' => 'Rina Wulandari'])
            ->assertSessionHasNoErrors();

        $this->assertSame(Ticket::STAGE_ASSIGNED, $ticket->fresh()->stage);
    }

    #[Test]
    public function anggota_harus_akun_pelaksana(): void
    {
        $ketua = $this->user(User::ROLE_KETUA);
        $piket = $this->user(User::ROLE_PIKET);
        $ticket = $this->ticketWithoutTeam();

        $this->actingAs($ketua)
            ->put(route('team-assignment.update', $ticket->code), $this->payload([$piket->id]))
            ->assertSessionHasErrors('members.0');

        $this->actingAs($ketua)
            ->put(route('team-assignment.update', $ticket->code), $this->payload([]))
            ->assertSessionHasErrors('members');

        $this->assertSame(Ticket::STAGE_SUBMITTED, $ticket->fresh()->stage);
        $this->assertSame(0, $ticket->members()->count());
    }

    #[Test]
    public function penugasan_memvalidasi_jadwal(): void
    {
        $ketua = $this->user(User::ROLE_KETUA);
        $andi = $this->user(User::ROLE_PELAKSANA, 'Andi');
        $ticket = $this->ticketWithoutTeam();

        $this->actingAs($ketua)
            ->put(route('team-assignment.update', $ticket->code), ['end_date' => '2026-12-01'] + $this->payload([$andi->id]))
            ->assertSessionHasErrors('end_date');
    }

    #[Test]
    public function selain_ketua_piket_tidak_bisa_menugaskan_tim(): void
    {
        $andi = $this->user(User::ROLE_PELAKSANA, 'Andi');
        $ticket = $this->ticketWithoutTeam();

        foreach ([User::ROLE_PIKET, User::ROLE_PELAKSANA] as $role) {
            $user = $this->user($role);
            $this->actingAs($user)->get(route('team-assignment.show', $ticket->code))->assertForbidden();
            $this->actingAs($user)->put(route('team-assignment.update', $ticket->code), $this->payload([$andi->id]))->assertForbidden();
        }

        $this->assertSame(Ticket::STAGE_SUBMITTED, $ticket->fresh()->stage);
    }

    #[Test]
    public function notifikasi_dibuka_dan_ditandai_dibaca(): void
    {
        $ketua = $this->user(User::ROLE_KETUA);
        $ticket = $this->ticketWithoutTeam();
        $ketua->notify(new TicketNeedsTeamAssignment($ticket));

        $notification = $ketua->unreadNotifications()->firstOrFail();

        $this->actingAs($ketua)
            ->get(route('notifications.open', $notification->id))
            ->assertRedirect(route('team-assignment.show', $ticket->code));

        $this->assertSame(0, $ketua->unreadNotifications()->count());
    }

    #[Test]
    public function hapus_semua_menghapus_notifikasi_milik_sendiri_saja(): void
    {
        $ticket = $this->ticketWithoutTeam();
        $ketua = $this->user(User::ROLE_KETUA);
        $admin = $this->user(User::ROLE_ADMIN);
        $ketua->notify(new TicketNeedsTeamAssignment($ticket));
        $admin->notify(new TicketNeedsTeamAssignment($ticket));

        $this->actingAs($ketua)->delete(route('notifications.clear'))->assertRedirect();

        $this->assertSame(0, $ketua->notifications()->count());
        $this->assertSame(1, $admin->notifications()->count());
    }

    #[Test]
    public function pengguna_tidak_bisa_membuka_notifikasi_orang_lain(): void
    {
        $ketua = $this->user(User::ROLE_KETUA);
        $ketua->notify(new TicketNeedsTeamAssignment($this->ticketWithoutTeam()));

        $this->actingAs($this->user(User::ROLE_PIKET))
            ->get(route('notifications.open', $ketua->notifications()->firstOrFail()->id))
            ->assertNotFound();
    }

    #[Test]
    public function kemampuan_tiap_role(): void
    {
        $piket = $this->user(User::ROLE_PIKET);
        $ketua = $this->user(User::ROLE_KETUA);
        $pelaksana = $this->user(User::ROLE_PELAKSANA);
        $admin = $this->user(User::ROLE_ADMIN);

        $this->assertTrue($piket->canSubmitTickets());
        $this->assertTrue($admin->canSubmitTickets());
        $this->assertFalse($ketua->canSubmitTickets());
        $this->assertFalse($pelaksana->canSubmitTickets());

        $this->assertTrue($ketua->canAssignTeam());
        $this->assertTrue($admin->canAssignTeam());
        $this->assertFalse($piket->canAssignTeam());
        $this->assertFalse($pelaksana->canAssignTeam());
    }

    #[Test]
    public function menu_dan_halaman_dibatasi_sesuai_role(): void
    {
        $this->actingAs($this->user(User::ROLE_PELAKSANA))
            ->get(route('ticket-import.index'))
            ->assertForbidden();

        $this->actingAs($this->user(User::ROLE_KETUA))
            ->get(route('tickets.create', ['service' => 'pentest']))
            ->assertForbidden();

        $this->actingAs($this->user(User::ROLE_PIKET))
            ->get(route('ticket-import.index'))
            ->assertOk();

        $this->actingAs($this->user(User::ROLE_KETUA))
            ->get(route('ticket-import.index'))
            ->assertForbidden();
    }

    #[Test]
    public function daftar_penugasan_punya_filter_layanan(): void
    {
        $ketua = $this->user(User::ROLE_KETUA);
        $this->ticketWithoutTeam();
        app(TicketWorkflow::class)->submit([
            'institution_name' => 'Dinas Insiden',
            'pic_name' => 'Sari',
            'pic_email' => 'sari@contoh.id',
            'pic_phone' => '0813',
        ], [], Ticket::SERVICE_INCIDENT);

        $this->actingAs($ketua)
            ->get(route('team-assignment.index'))
            ->assertOk()
            ->assertSee('data-filter-toggle', false)
            ->assertSee('data-service="pentest"', false)
            ->assertSee('data-service="incident"', false);
    }

    #[Test]
    public function notifikasi_dibaca_tetap_tampil_tanpa_sorotan(): void
    {
        $ketua = $this->user(User::ROLE_KETUA);
        $ketua->notify(new TicketNeedsTeamAssignment($this->ticketWithoutTeam()));

        $this->actingAs($ketua)->get(route('dashboard'))
            ->assertSee('menunggu penugasan tim')
            ->assertSee('data-unread', false);

        $ketua->unreadNotifications->markAsRead();

        $this->actingAs($ketua->fresh())->get(route('dashboard'))
            ->assertSee('menunggu penugasan tim')
            ->assertDontSee('data-unread', false);
    }

    #[Test]
    public function form_penugasan_memakai_satu_dropdown_dengan_pilihan_pelaksana(): void
    {
        $ketua = $this->user(User::ROLE_KETUA);
        $andi = $this->user(User::ROLE_PELAKSANA, 'Andi');
        $ticket = $this->ticketWithoutTeam();

        $this->actingAs($ketua)
            ->get(route('team-assignment.show', $ticket->code))
            ->assertOk()
            ->assertSee('id="memberPicker"', false)
            ->assertSee('name="members[]" value="'.$andi->id.'"', false)
            ->assertDontSee('Tambah anggota');
    }
}
