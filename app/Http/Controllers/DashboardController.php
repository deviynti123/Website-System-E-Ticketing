<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Repositories\TicketRepository;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, TicketRepository $tickets)
    {
        $status = $request->query('status');

        return view('dashboard', [
            'stats' => $tickets->stats(),
            'tickets' => $tickets->all($status),
            'owasp' => $tickets->owaspDistribution(),
            'owaspStatus' => $tickets->owaspStatus(),
            'sla' => $tickets->sla(),
            'incident' => $tickets->incidentCounts(),
            'institutionStatus' => $tickets->institutionStatus(),
            'waitingAssignment' => $request->user()->canAssignTeam() ? Ticket::where('stage', Ticket::STAGE_SUBMITTED)->count() : 0,
            'activeStatus' => $status,
            'importPreview' => $request->session()->get('ticket_import'),
        ]);
    }

    public function downloadReport(TicketRepository $tickets)
    {
        $pdf = Pdf::loadView('pdf.dashboard-report', [
            'stats' => $tickets->stats(),
            'tickets' => $tickets->all(),          // semua tiket, tanpa filter status
            'owasp' => $tickets->owaspDistribution(),
            'sla' => $tickets->sla(),
            'incident' => $tickets->incidentCounts(),
            'generatedAt' => now(),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('laporan-csirt-'.now()->format('Ymd-His').'.pdf');
    }
}
