<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Repositories\TicketRepository;
use App\Services\TicketWorkflow;
use App\Support\OwaspProgress;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class RemediationController extends Controller
{
    // Form Perbaikan
    public function show(TicketRepository $tickets, ?string $ticket = null)
    {
        // Dibuka dari sidebar tanpa tiket: arahkan user memilih tiket dulu
        if (! $ticket) {
            return redirect()->route('analysis.show');
        }

        $model = $this->findModel($ticket);

        if ($model->findings()->doesntExist()) {
            return $this->needsAnalysis($ticket);
        }

        return view('remediation.show', [
            'ticket' => $this->findTicket($tickets, $ticket),
            'ticketId' => $ticket,
            'isIncident' => $model->service_type === Ticket::SERVICE_INCIDENT,
            'progress' => OwaspProgress::forTicket($model),
            'report' => $this->latestReport($model),
            'ticketModel' => $this->withHistory($model),
        ]);
    }

    public function store(Request $request, TicketWorkflow $workflow, string $ticket)
    {
        $model = $this->findModel($ticket);

        $request->validate(
            ['report' => ['required', 'file', 'mimes:pdf,docx', 'max:10240']],
            [
                'report.required' => 'Pilih dokumen perbaikan terlebih dahulu.',
                'report.mimes' => 'Format file harus PDF atau DOCX.',
                'report.max' => 'Ukuran file maksimal 10 MB.',
            ]
        );

        $file = $request->file('report');
        $path = $file->store("remediation/{$model->code}", 'local');

        try {
            $workflow->addRemediation($model, [
                'name' => $file->getClientOriginalName(),
                'path' => $path,
                'size' => $file->getSize(),
                'sha256' => hash_file('sha256', $file->getRealPath()),
            ], $request->user());
        } catch (DomainException $e) {
            Storage::disk('local')->delete($path); // jangan tinggalkan file yatim

            return back()->withErrors(['report' => $e->getMessage()]);
        }

        return redirect()->route('remediation.result', $model->code)
            ->with('status', 'Dokumen perbaikan berhasil dikirim.');
    }

    // Hasil Verifikasi
    public function result(TicketRepository $tickets, ?string $ticket = null)
    {
        if (! $ticket) {
            return redirect()->route('analysis.show');
        }

        $model = $this->findModel($ticket);

        if ($model->findings()->doesntExist()) {
            return $this->needsAnalysis($ticket);
        }

        return view('remediation.result', [
            'ticket' => $this->findTicket($tickets, $ticket),
            'ticketId' => $ticket,
            'isIncident' => $model->service_type === Ticket::SERVICE_INCIDENT,
            'progress' => OwaspProgress::forTicket($model),
            'report' => $this->latestReport($model),
            'ticketModel' => $this->withHistory($model),
        ]);
    }

    public function verify(Request $request, TicketWorkflow $workflow, string $ticket)
    {
        $model = $this->findModel($ticket);

        $validated = $request->validate([
            'status' => ['nullable', 'array'],
            'status.*' => ['in:open,partially_open,close'],
            'item_status' => ['nullable', 'array'],
            'item_status.*' => ['in:open,partially_open,close'],
            'action' => ['nullable', 'in:save,close'],
        ]);

        $close = ($validated['action'] ?? 'save') === 'close';

        if ($close) {
            Gate::authorize('closeManually', $model);
        }

        try {
            $result = $workflow->verify(
                $model,
                $validated['status'] ?? [],
                $request->user(),
                [],
                $validated['item_status'] ?? [],
                $close,
            );
        } catch (DomainException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['status' => $e->getMessage()]);
        }

        $message = match (true) {
            $result->stage !== Ticket::STAGE_CLOSED => 'Hasil verifikasi disimpan.',
            $close => 'Tiket ditutup secara manual.',
            default => 'Semua temuan sudah close, tiket ditutup otomatis.',
        };

        // Simpan otomatis dari halaman (fetch): jawab JSON, halaman dimuat ulang hanya kalau tiket sudah ditutup
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'closed' => $result->stage === Ticket::STAGE_CLOSED,
            ]);
        }

        return redirect()->route('remediation.result', $model->code)->with('status', $message);
    }

    /** Tiket beserta berkas dan riwayatnya, untuk panel "Dokumen dan Riwayat". */
    private function withHistory(Ticket $ticket): Ticket
    {
        return $ticket->load(['documents', 'remediationReports.submitter', 'activities.user']);
    }

    /** Dipanggil timer di halaman saat waktu habis; tiket hanya ditutup kalau batas waktunya memang sudah lewat. */
    public function expire(TicketWorkflow $workflow, string $ticket)
    {
        $model = $this->findModel($ticket);

        if (! $model->autoCloseAt()?->isPast()) {
            return response()->json(['closed' => false]);
        }

        $workflow->closeExpired($model);

        return response()->json(['closed' => true]);
    }

    public function reopen(Request $request, TicketWorkflow $workflow, string $ticket)
    {
        $model = $this->findModel($ticket);

        try {
            $workflow->reopen($model, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return redirect()->route('remediation.result', $model->code)->with('status', 'Tiket dibuka kembali.');
    }

    /** Tiket dari kode di alamat; hanya yang berhak mengerjakannya (pelaksana tim, ketua, admin) yang lolos. */
    private function findModel(string $code): Ticket
    {
        $ticket = Ticket::byCode($code)->firstOrFail();
        Gate::authorize('work', $ticket);

        return $ticket;
    }

    private function findTicket(TicketRepository $tickets, string $id): array
    {
        $data = $tickets->find($id);
        abort_if(! $data, 404);

        return $data;
    }

    /** Dokumen perbaikan putaran terakhir, dalam bentuk array yang dipakai view. */
    private function latestReport(Ticket $ticket): ?array
    {
        return $ticket->remediationReports()->orderByDesc('round')->first()?->toArray();
    }

    private function needsAnalysis(string $ticket)
    {
        return redirect()->route('analysis.show', $ticket)
            ->withErrors(['findings' => 'Selesaikan analisis kerentanan terlebih dahulu.']);
    }
}
