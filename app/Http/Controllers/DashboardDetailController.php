<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Repositories\TicketRepository;
use Illuminate\Contracts\View\View;

class DashboardDetailController extends Controller
{
    /** Judul, penjelasan, dan layanan untuk tiap chart di dashboard. */
    private const PAGES = [
        'uji-penetrasi' => ['Layanan Uji Penetrasi', 'Instansi pengguna layanan Uji Penetrasi beserta kerentanan dan status temuannya.', Ticket::SERVICE_PENTEST],
        'tanggap-insiden' => ['Layanan Tanggap Insiden', 'Instansi pengguna layanan Tanggap Insiden beserta insiden dan status temuannya.', Ticket::SERVICE_INCIDENT],
        'status-insiden' => ['Status Tanggap Insiden', 'Jenis insiden (Ransomware dan Defacement) yang ditangani di tiap instansi.', Ticket::SERVICE_INCIDENT],
    ];

    public function show(TicketRepository $tickets, string $type): View
    {
        abort_unless(isset(self::PAGES[$type]), 404);

        [$title, $description, $service] = self::PAGES[$type];
        $rows = $tickets->institutionBreakdown($service);

        return view('dashboard-detail', [
            'title' => $title,
            'description' => $description,
            'isIncident' => $service === Ticket::SERVICE_INCIDENT,
            'rows' => $rows,
            'totals' => [
                'institutions' => count($rows),
                'tickets' => array_sum(array_column($rows, 'tickets')),
                'open' => array_sum(array_column($rows, 'open')),
                'partial' => array_sum(array_column($rows, 'partial')),
                'close' => array_sum(array_column($rows, 'close')),
            ],
        ]);
    }
}
