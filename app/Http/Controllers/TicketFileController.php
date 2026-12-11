<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Support\TicketHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Membuka atau mengunduh berkas yang tersimpan di disk privat.
 * Berkas selalu dicari lewat tiketnya, jadi id berkas milik tiket lain tidak bisa dibuka
 * dengan menukar kode tiket di alamat.
 */
class TicketFileController extends Controller
{
    public function document(Request $request, string $ticket, int $document): StreamedResponse
    {
        $file = $this->authorizedTicket($ticket)->documents()->whereKey($document)->firstOrFail();

        return $this->send($request, $file->path, $file->name);
    }

    public function report(Request $request, string $ticket, int $report): StreamedResponse
    {
        $file = $this->authorizedTicket($ticket)->remediationReports()->whereKey($report)->firstOrFail();

        return $this->send($request, $file->path, $file->name);
    }

    private function authorizedTicket(string $code): Ticket
    {
        $ticket = Ticket::byCode($code)->firstOrFail();
        Gate::authorize('view', $ticket);

        return $ticket;
    }

    private function send(Request $request, string $path, string $name): StreamedResponse
    {
        $disk = Storage::disk('local');

        abort_unless($disk->exists($path), 404, 'Berkas tidak ditemukan di penyimpanan.');

        // ?inline=1 membuka PDF di tab browser; selain itu selalu diunduh
        if ($request->boolean('inline') && TicketHistory::isPdf($name)) {
            return $disk->response($path, $name, ['Content-Type' => 'application/pdf']);
        }

        return $disk->download($path, $name);
    }
}
