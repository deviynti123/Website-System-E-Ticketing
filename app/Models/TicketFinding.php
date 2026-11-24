<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketFinding extends Model
{
    public const STATUS_OPEN           = 'open';
    public const STATUS_PARTIALLY_OPEN = 'partially_open';
    public const STATUS_CLOSE          = 'close';
    public const STATUSES = [self::STATUS_OPEN, self::STATUS_PARTIALLY_OPEN, self::STATUS_CLOSE];

    protected $fillable = ['ticket_id', 'owasp_code', 'count', 'details', 'status', 'note', 'verified_by', 'verified_at'];

    protected function casts(): array
    {
        return ['count' => 'integer', 'details' => 'array', 'verified_at' => 'datetime'];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}