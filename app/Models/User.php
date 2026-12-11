<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_PIKET = 'piket';        // tim piket: menerima pengajuan (data instansi + dokumen)

    public const ROLE_KETUA = 'ketua';        // ketua piket: menugaskan tim yang bertugas

    public const ROLE_PELAKSANA = 'pelaksana';   // pelaksana: anggota tim yang menganalisis

    /** @var array<string, string> */
    public const ROLE_LABELS = [
        self::ROLE_ADMIN => 'Admin',
        self::ROLE_PIKET => 'Tim Piket',
        self::ROLE_KETUA => 'Ketua Piket',
        self::ROLE_PELAKSANA => 'Pelaksana',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function roleLabel(): string
    {
        return self::ROLE_LABELS[$this->role] ?? ucfirst((string) $this->role);
    }

    /** Mengajukan tiket (mengisi data instansi dan mengunggah dokumen). */
    public function canSubmitTickets(): bool
    {
        return $this->hasRole(self::ROLE_PIKET, self::ROLE_ADMIN);
    }

    /** Mengelola data instansi (impor, melihat daftar). */
    public function canManageInstitutions(): bool
    {
        return $this->hasRole(self::ROLE_PIKET, self::ROLE_KETUA, self::ROLE_ADMIN);
    }

    /** Menugaskan tim yang bertugas pada tiket yang baru masuk. */
    public function canAssignTeam(): bool
    {
        return $this->hasRole(self::ROLE_KETUA, self::ROLE_ADMIN);
    }

    /** Tiket tempat pengguna (pelaksana) ditugaskan. */
    public function assignedTickets(): BelongsToMany
    {
        return $this->belongsToMany(Ticket::class, 'ticket_assignments')->withTimestamps();
    }
}
