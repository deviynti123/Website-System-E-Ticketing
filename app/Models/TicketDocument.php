<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketDocument extends Model
{
    public const TYPE_NDA = 'nda';

    public const TYPE_LETTER = 'letter';

    public const TYPE_COORDINATION = 'coordination';

    protected $fillable = ['ticket_id', 'type', 'name', 'path', 'size', 'sha256'];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}
