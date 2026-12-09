<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Notifications\Notification;

class TicketNeedsTeamAssignment extends Notification
{
    public function __construct(public Ticket $ticket) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, string>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'message' => "Tiket {$this->ticket->code} dari {$this->ticket->institution_name} menunggu penugasan tim.",
            'ticket_code' => $this->ticket->code,
            'url' => route('team-assignment.show', $this->ticket->code),
        ];
    }
}
