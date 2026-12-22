<?php

namespace App\Http\Controllers;

use App\Repositories\TicketRepository;
use App\Support\OwaspProgress;

class TicketListController extends Controller
{
    public function index(TicketRepository $tickets, string $service)
    {
        abort_unless(in_array($service, ['pentest', 'incident'], true), 404);

        $isPen = fn ($t) => str_contains(strtolower($t['service'] ?? ''), 'pen');

        $rows = collect($tickets->all(onlyMine: true))
            ->filter(fn ($t) => $service === 'pentest' ? $isPen($t) : ! $isPen($t))
            ->values();

        return view('tickets.index', [
            'service' => $service,
            'title' => $service === 'pentest' ? 'Uji Penetrasi' : 'Tanggap Insiden',
            'tickets' => $rows,
            'findingOptions' => OwaspProgress::filterOptions($service),
            'counts' => [
                'total' => $rows->count(),
                'open' => $rows->where('status', 'open')->count(),
                'ongoing' => $rows->where('status', 'ongoing')->count(),
                'closed' => $rows->where('status', 'closed')->count(),
            ],
        ]);
    }
}
