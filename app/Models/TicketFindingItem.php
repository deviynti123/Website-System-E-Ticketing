<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketFindingItem extends Model
{
    public const STATUS_OPEN           = 'open';
    public const STATUS_PARTIALLY_OPEN = 'partially_open';
    public const STATUS_CLOSE          = 'close';
    public const STATUSES              = [self::STATUS_OPEN, self::STATUS_PARTIALLY_OPEN, self::STATUS_CLOSE];

    protected $fillable = ['ticket_finding_id', 'code', 'label', 'count', 'status'];

    protected function casts(): array
    {
        return ['count' => 'integer'];
    }

    public function finding(): BelongsTo
    {
        return $this->belongsTo(TicketFinding::class, 'ticket_finding_id');
    }
}