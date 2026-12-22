<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Services\TicketWorkflow;
use Illuminate\Console\Command;

class CloseExpiredTickets extends Command
{
    protected $signature = 'tickets:close-expired';

    protected $description = 'Tutup otomatis tiket tahap verifikasi yang sudah melewati batas waktu (deadline atau TICKET_AUTO_CLOSE_MINUTES)';

    public function handle(TicketWorkflow $workflow): int
    {
        $closed = 0;

        Ticket::query()
            ->where('stage', Ticket::STAGE_VERIFICATION)
            ->each(function (Ticket $ticket) use ($workflow, &$closed): void {
                if ($ticket->autoCloseAt()?->isPast()) {
                    $workflow->closeExpired($ticket);
                    $closed++;
                }
            });

        $this->info("{$closed} tiket ditutup otomatis karena melewati deadline.");

        return self::SUCCESS;
    }
}
