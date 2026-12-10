<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketNeedsTeamAssignment;
use App\Services\TicketWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function payload(): array
    {
        return [
            'team' => 'Tim A',
            'team_email' => 'tim@csirt.test',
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
    public function ketua_piket_bisa_menugaskan_tim(): void
    {
        $ketua = $this->user(User::ROLE_KETUA);
        $ticket = $this->ticketWithoutTeam();

        $this->actingAs($ketua)->get(route('team-assignment.show', $ticket->code))->assertOk();

        $this->actingAs($ketua)
            ->put(route('team-assignment.update', $ticket->code), $this->payload())
            ->assertRedirect(route('dashboard'));

        $ticket->refresh();
        $this->assertSame(Ticket::STAGE_ASSIGNED, $ticket->stage);
        $this->assertSame('Tim A', $ticket->team);
    }

    #[Test]
    public function selain_ketua_piket_tidak_bisa_menugaskan_tim(): void
    {
        $ticket = $this->ticketWithoutTeam();

        foreach ([User::ROLE_PIKET, User::ROLE_PELAKSANA, User::ROLE_INSTANSI] as $role) {
            $user = $this->user($role);
            $this->actingAs($user)->get(route('team-assignment.show', $ticket->code))->assertForbidden();
            $this->actingAs($user)->put(route('team-assignment.update', $ticket->code), $this->payload())->assertForbidden();
        }

        $this->assertSame(Ticket::STAGE_SUBMITTED, $ticket->fresh()->stage);
    }

    #[Test]
    public function penugasan_memvalidasi_isian(): void
    {
        $ketua = $this->user(User::ROLE_KETUA);
        $ticket = $this->ticketWithoutTeam();

        $this->actingAs($ketua)
            ->put(route('team-assignment.update', $ticket->code), ['team' => ''] + $this->payload())
            ->assertSessionHasErrors('team');

        $this->actingAs($ketua)
            ->put(route('team-assignment.update', $ticket->code), ['end_date' => '2026-12-01'] + $this->payload())
            ->assertSessionHasErrors('end_date');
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
    public function pengguna_tidak_bisa_membuka_notifikasi_orang_lain(): void
    {
        $ketua = $this->user(User::ROLE_KETUA);
        $ketua->notify(new TicketNeedsTeamAssignment($this->ticketWithoutTeam()));

        $this->actingAs($this->user(User::ROLE_PIKET))
            ->get(route('notifications.open', $ketua->notifications()->firstOrFail()->id))
            ->assertNotFound();
    }

    #[Test]
    public function tim_piket_bisa_mengajukan_namun_tidak_menugaskan(): void
    {
        $piket = $this->user(User::ROLE_PIKET);

        $this->assertTrue($piket->canSubmitTickets());
        $this->assertFalse($piket->canAssignTeam());
        $this->assertTrue($this->user(User::ROLE_KETUA)->canAssignTeam());
        $this->assertFalse($this->user(User::ROLE_PELAKSANA)->canSubmitTickets());
    }

    #[Test]
    public function menu_dan_halaman_dibatasi_sesuai_role(): void
    {
        $this->actingAs($this->user(User::ROLE_PELAKSANA))
            ->get(route('institutions.index'))
            ->assertForbidden();

        $this->actingAs($this->user(User::ROLE_KETUA))
            ->get(route('tickets.create', ['service' => 'pentest']))
            ->assertForbidden();

        $this->actingAs($this->user(User::ROLE_PIKET))
            ->get(route('institutions.index'))
            ->assertOk();

        $this->actingAs($this->user(User::ROLE_KETUA))
            ->get(route('institutions.index'))
            ->assertOk();
    }
}
