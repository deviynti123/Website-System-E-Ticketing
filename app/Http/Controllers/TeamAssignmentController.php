<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\TicketWorkflow;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeamAssignmentController extends Controller
{
    public function show(Request $request, string $ticket): View
    {
        $this->authorizeAssign($request);

        return view('assignment.show', [
            'ticket' => Ticket::byCode($ticket)->with(['documents', 'institution'])->firstOrFail(),
        ]);
    }

    public function update(Request $request, TicketWorkflow $workflow, string $ticket): RedirectResponse
    {
        $this->authorizeAssign($request);

        $model = Ticket::byCode($ticket)->firstOrFail();

        $data = $request->validate([
            'team' => ['required', 'string', 'max:100'],
            'team_email' => ['required', 'email', 'max:150'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ], [
            'required' => ':attribute wajib diisi.',
            'email' => 'Format :attribute tidak valid.',
            'date' => 'Format :attribute tidak valid.',
            'max' => ':attribute terlalu panjang (maksimal :max karakter).',
            'end_date.after_or_equal' => 'Estimasi selesai tidak boleh sebelum tanggal mulai.',
        ], [
            'team' => 'Tim bertugas',
            'team_email' => 'Email PIC',
            'start_date' => 'Tanggal mulai',
            'end_date' => 'Estimasi selesai',
        ]);

        try {
            $workflow->assignTeam($model, $data, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['team' => $e->getMessage()]);
        }

        return redirect()->route('dashboard')
            ->with('status', "Tim {$data['team']} ditugaskan pada tiket {$model->code}.");
    }

    private function authorizeAssign(Request $request): void
    {
        abort_unless($request->user()?->canAssignTeam(), 403, 'Hanya ketua piket yang bisa menugaskan tim.');
    }
}
