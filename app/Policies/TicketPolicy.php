<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Aturan akses tiket per role:
 *  - piket, ketua, admin: melihat semua tiket;
 *  - pelaksana: hanya tiket tempat dia ditugaskan;
 *  - analisis, perbaikan, verifikasi: pelaksana yang ditugaskan, ketua, dan admin (piket tidak).
 */
class TicketPolicy
{
    /** Membuka tiket dan berkasnya. */
    public function view(User $user, Ticket $ticket): Response
    {
        if ($user->hasRole(User::ROLE_ADMIN, User::ROLE_KETUA, User::ROLE_PIKET)) {
            return Response::allow();
        }

        return $this->isMember($user, $ticket)
            ? Response::allow()
            : Response::deny('Tiket ini tidak ditugaskan kepada Anda.');
    }

    /** Mengerjakan analisis, perbaikan, dan verifikasi tiket. */
    public function work(User $user, Ticket $ticket): Response
    {
        if ($user->hasRole(User::ROLE_ADMIN, User::ROLE_KETUA)) {
            return Response::allow();
        }

        if ($user->hasRole(User::ROLE_PELAKSANA) && $this->isMember($user, $ticket)) {
            return Response::allow();
        }

        return Response::deny('Hanya pelaksana yang ditugaskan, ketua piket, dan admin yang bisa mengerjakan tiket ini.');
    }

    /** Menugaskan atau mengubah tim pelaksana. */
    public function assignTeam(User $user, Ticket $ticket): Response
    {
        return $user->canAssignTeam()
            ? Response::allow()
            : Response::deny('Hanya ketua piket yang bisa menugaskan tim.');
    }

    /** Menutup tiket secara manual (override) walau belum semua temuan close. */
    public function closeManually(User $user, Ticket $ticket): Response
    {
        return $user->hasRole(User::ROLE_ADMIN, User::ROLE_KETUA)
            ? Response::allow()
            : Response::deny('Hanya ketua piket atau admin yang bisa menutup tiket secara manual.');
    }

    private function isMember(User $user, Ticket $ticket): bool
    {
        return $ticket->relationLoaded('members')
            ? $ticket->members->contains('id', $user->getKey())
            : $ticket->members()->whereKey($user->getKey())->exists();
    }
}
