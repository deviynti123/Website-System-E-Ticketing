<?php

namespace App\Http\Controllers;

use App\Repositories\TicketRepository;
use App\Support\OwaspProgress;
use Illuminate\Http\Request;

class RemediationController extends Controller
{
    // Form Perbaikan
    public function show(TicketRepository $tickets, ?string $ticket = null)
    {
        // Opened from the sidebar without a ticket: send the user to pick one
        if (! $ticket) {
            return redirect()->route('analysis.show');
        }

        if (! session()->has("analysis.$ticket")) {
            return $this->needsAnalysis($ticket);
        }

        return view('remediation.show', [
            'ticket'   => $this->findTicket($tickets, $ticket),
            'ticketId' => $ticket,
            'progress' => OwaspProgress::forTicket($ticket),
            'report'   => session("remediation.$ticket"),
        ]);
    }

    public function store(Request $request, string $ticket)
    {
        $request->validate(
            ['report' => ['required', 'file', 'mimes:pdf,docx', 'max:10240']],
            [
                'report.required' => 'Pilih dokumen perbaikan terlebih dahulu.',
                'report.mimes'    => 'Format file harus PDF atau DOCX.',
                'report.max'      => 'Ukuran file maksimal 10 MB.',
            ]
        );

        $file   = $request->file('report');
        $size   = $file->getSize();
        $sha256 = hash_file('sha256', $file->getRealPath());
        $path   = $file->store("remediation/$ticket", 'local');

        session(["remediation.$ticket" => [
            'path'         => $path,
            'name'         => $file->getClientOriginalName(),
            'size'         => $size,
            'sha256'       => $sha256,
            'submitted_at' => now()->toDateTimeString(),
        ]]);

        return redirect()->route('remediation.result', $ticket)
            ->with('status', 'Dokumen perbaikan berhasil dikirim.');
    }

    // Hasil Verifikasi
    public function result(TicketRepository $tickets, ?string $ticket = null)
    {
        if (! $ticket) {
            return redirect()->route('analysis.show');
        }

        if (! session()->has("analysis.$ticket")) {
            return $this->needsAnalysis($ticket);
        }

        return view('remediation.result', [
            'ticket'   => $this->findTicket($tickets, $ticket),
            'ticketId' => $ticket,
            'progress' => OwaspProgress::forTicket($ticket),
            'report'   => session("remediation.$ticket"),
        ]);
    }

    public function verify(Request $request, string $ticket)
    {
        $validated = $request->validate([
            'status'   => ['nullable', 'array'],
            'status.*' => ['in:open,partially_open,close'],
        ]);

        $findings = session("analysis.$ticket", []);

        session(["verification.$ticket" => collect($validated['status'] ?? [])
            ->only(array_keys($findings))
            ->all()]);

        return redirect()->route('remediation.result', $ticket)
            ->with('status', 'Hasil verifikasi disimpan.');
    }

    private function findTicket(TicketRepository $tickets, string $id)
    {
        $data = $tickets->find($id) ?? $tickets->find('#' . $id);
        abort_if(! $data, 404);

        return $data;
    }

    private function needsAnalysis(string $ticket)
    {
        return redirect()->route('analysis.show', $ticket)
            ->withErrors(['findings' => 'Selesaikan analisis kerentanan terlebih dahulu.']);
    }
}