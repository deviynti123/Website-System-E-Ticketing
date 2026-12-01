<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TicketFinding extends Model
{
    public const STATUS_OPEN           = 'open';
    public const STATUS_PARTIALLY_OPEN = 'partially_open';
    public const STATUS_CLOSE          = 'close';
    public const STATUSES = [self::STATUS_OPEN, self::STATUS_PARTIALLY_OPEN, self::STATUS_CLOSE];

    // Hasil penilaian analis per kategori. Kategori yang tidak diuji tidak punya baris sama sekali.
    public const ASSESS_FINDING = 'finding'; // ada temuan
    public const ASSESS_SAFE    = 'safe';    // sudah diuji, aman

    protected $fillable = [
        'ticket_id', 'owasp_code', 'assessment', 'count', 'status', 'note', 'verified_by', 'verified_at',
    ];

    protected function casts(): array
    {
        return ['count' => 'integer', 'verified_at' => 'datetime'];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(TicketFindingItem::class, 'ticket_finding_id');
    }

    /**
     * Status kategori dihitung dari status temuan di dalamnya:
     * semua close = close, semua open = open, selain itu (campuran atau ada yang partially_open) = partially_open.
     */
    public function statusFromItems(): string
    {
        $total  = $this->items->count();
        $closed = $this->items->where('status', TicketFindingItem::STATUS_CLOSE)->count();
        $open   = $this->items->where('status', TicketFindingItem::STATUS_OPEN)->count();

        return match (true) {
            $total === 0       => $this->status,
            $closed === $total => self::STATUS_CLOSE,
            $open === $total   => self::STATUS_OPEN,
            default            => self::STATUS_PARTIALLY_OPEN,
        };
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}