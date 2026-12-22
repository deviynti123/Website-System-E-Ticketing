<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Services\TicketWorkflow;
use Illuminate\Console\Command;

class CloseExpiredTickets extends Command
{
    protected $signature = 'tickets:close-expired';

    protected $description = 'Tutup otomatis tiket tahap verifikasi yang sudah melewati deadline';

    public function handle(TicketWorkflow $workflow): int
    {
        $closed = 0;

        Ticket::query()
            ->where('stage', Ticket::STAGE_VERIFICATION)
            ->whereNotNull('end_date')
            ->whereDate('end_date', '<', now()->toDateString())
            ->each(function (Ticket $ticket) use ($workflow, &$closed): void {
                $workflow->closeExpired($ticket);
                $closed++;
            });

        $this->info("{$closed} tiket ditutup otomatis karena melewati deadline.");

        return self::SUCCESS;
    }
}
