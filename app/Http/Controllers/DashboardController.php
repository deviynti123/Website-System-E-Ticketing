<?php

namespace App\Http\Controllers;

use App\Repositories\TicketRepository;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, TicketRepository $tickets)
    {
        $status = $request->query('status');

        return view('dashboard', [
            'stats'        => $tickets->stats(),
            'tickets'      => $tickets->all($status),
            'owasp'        => $tickets->owaspDistribution(),
            'sla'          => $tickets->sla(),
            'incident'     => $tickets->incidentCounts(),
            'activeStatus' => $status,
        ]);
    }

    public function downloadReport()
    {
        return back()->with('status', 'Report download is not available yet.');
    }
}
