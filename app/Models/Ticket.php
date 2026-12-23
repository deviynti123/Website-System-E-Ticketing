<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    public const SERVICE_PENTEST = 'pentest';

    public const SERVICE_INCIDENT = 'incident';

    public const SERVICES = [self::SERVICE_PENTEST, self::SERVICE_INCIDENT];

    // Urutan tahap sesuai UML (Pra Pelaksanaan -> Pelaksanaan -> Pasca Pelaksanaan)
    public const STAGE_SUBMITTED = 'submitted';     // tiket diajukan

    public const STAGE_ASSIGNED = 'assigned';      // dijadwalkan + tim ditugaskan

    public const STAGE_ANALYSIS = 'analysis';      // analisis kerentanan (OWASP)

    public const STAGE_REMEDIATION = 'remediation';   // menunggu / mengisi form perbaikan

    public const STAGE_VERIFICATION = 'verification';  // perbaikan diunggah, menunggu verifikasi

    public const STAGE_CLOSED = 'closed';

    public const STAGE_LABELS = [
        self::STAGE_SUBMITTED => 'Pengajuan tiket',
        self::STAGE_ASSIGNED => 'Penugasan tim',
        self::STAGE_ANALYSIS => 'Analisis kerentanan',
        self::STAGE_REMEDIATION => 'Perbaikan kerentanan',
        self::STAGE_VERIFICATION => 'Verifikasi perbaikan',
        self::STAGE_CLOSED => 'Selesai',
    ];

    protected $fillable = [
        'code', 'service_type', 'incident_type', 'institution_id',
        'institution_name', 'institution_number', 'target',
        'pic_name', 'pic_email', 'pic_phone',
        'team', 'team_email', 'extra_members', 'start_date', 'end_date',
        'requested_by', 'assigned_by', 'assigned_at',
        'stage', 'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'extra_members' => 'array',
            'start_date' => 'date',
            'end_date' => 'date',
            'assigned_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /** Status yang tampil di dashboard, diturunkan dari stage: open | ongoing | closed. */
    protected function status(): Attribute
    {
        return Attribute::get(fn () => match ($this->stage) {
            self::STAGE_SUBMITTED, self::STAGE_ASSIGNED => 'open',
            self::STAGE_CLOSED => 'closed',
            default => 'ongoing',
        });
    }

    /** Stage-stage yang masuk ke tiap status dashboard (dipakai untuk filter query). */
    public static function stagesForStatus(string $status): array
    {
        return match ($status) {
            'open' => [self::STAGE_SUBMITTED, self::STAGE_ASSIGNED],
            'ongoing' => [self::STAGE_ANALYSIS, self::STAGE_REMEDIATION, self::STAGE_VERIFICATION],
            'closed' => [self::STAGE_CLOSED],
            default => [],
        };
    }

    public function scopeByCode($query, string $code)
    {
        return $query->where('code', ltrim($code, '#'));
    }

    /**
     * Nomor tiket berurutan berikutnya: TCK-001, TCK-002, ...
     * Hanya kode berformat TCK-<angka> yang dihitung; kode lama (mis. TCK-261119-1312) diabaikan.
     */
    public static function nextCode(): string
    {
        $max = static::where('code', 'like', 'TCK-%')
            ->pluck('code')
            ->map(fn ($c) => preg_match('/^TCK-(\d+)$/', $c, $m) ? (int) $m[1] : 0)
            ->max() ?? 0;

        return 'TCK-'.str_pad($max + 1, 3, '0', STR_PAD_LEFT);
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(TicketDocument::class);
    }

    public function findings(): HasMany
    {
        return $this->hasMany(TicketFinding::class);
    }

    /**
     * Waktu tiket tahap verifikasi ditutup otomatis: N menit setelah dokumen perbaikan terakhir
     * (config tickets.auto_close_minutes), atau akhir hari deadline kalau config kosong.
     */
    public function autoCloseAt(): ?Carbon
    {
        if ($this->stage !== self::STAGE_VERIFICATION) {
            return null;
        }

        $minutes = config('tickets.auto_close_minutes');

        if ($minutes !== null) {
            $last = $this->remediationReports()->max('created_at');

            return $last ? Carbon::parse($last)->addMinutes($minutes) : null;
        }

        return $this->end_date?->copy()->endOfDay();
    }

    public function remediationReports(): HasMany
    {
        return $this->hasMany(RemediationReport::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(TicketActivity::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** Pelaksana yang ditugaskan pada tiket ini (tim bisa beranggota banyak). */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'ticket_assignments')->withTimestamps();
    }

    /** Tiket yang boleh dilihat pengguna: pelaksana hanya tiket timnya, role lain semuanya. */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        return $user?->hasRole(User::ROLE_PELAKSANA)
            ? $query->whereHas('members', fn ($q) => $q->whereKey($user->getKey()))
            : $query;
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
