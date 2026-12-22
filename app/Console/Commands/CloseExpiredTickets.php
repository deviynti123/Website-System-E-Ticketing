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

        $minutes = config('tickets.auto_close_minutes');

        $query = Ticket::query()->where('stage', Ticket::STAGE_VERIFICATION);

        if ($minutes !== null) {
            $query->whereHas('remediationReports', function ($reports) use ($minutes): void {
                $reports->where('created_at', '<=', now()->subMinutes($minutes));
            })->whereDoesntHave('remediationReports', function ($reports) use ($minutes): void {
                $reports->where('created_at', '>', now()->subMinutes($minutes));
            });
        } else {
            $query->whereNotNull('end_date')->whereDate('end_date', '<', now()->toDateString());
        }

        $query->each(function (Ticket $ticket) use ($workflow, &$closed): void {
            $workflow->closeExpired($ticket);
            $closed++;
        });

        $this->info("{$closed} tiket ditutup otomatis karena melewati deadline.");

        return self::SUCCESS;
    }
}
