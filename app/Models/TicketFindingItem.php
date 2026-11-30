<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketFindingItem extends Model
{
    protected $fillable = ['ticket_finding_id', 'code', 'label', 'count'];

    protected function casts(): array
    {
        return ['count' => 'integer'];
    }

    public function finding(): BelongsTo
    {
        return $this->belongsTo(TicketFinding::class, 'ticket_finding_id');
    }
}