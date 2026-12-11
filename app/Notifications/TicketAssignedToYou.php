<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Notifications\Notification;

class TicketAssignedToYou extends Notification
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
            'message' => "Anda ditugaskan pada tiket {$this->ticket->code} dari {$this->ticket->institution_name}.",
            'ticket_code' => $this->ticket->code,
            'url' => route('analysis.show', $this->ticket->code),
        ];
    }
}
