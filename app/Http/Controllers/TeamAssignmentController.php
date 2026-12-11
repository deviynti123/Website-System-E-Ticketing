<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\TicketWorkflow;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TeamAssignmentController extends Controller
{
    public function show(Request $request, string $ticket): View
    {
        $model = Ticket::byCode($ticket)->with(['documents', 'institution'])->firstOrFail();
        Gate::authorize('assignTeam', $model);

        return view('assignment.show', ['ticket' => $model]);
    }

    public function update(Request $request, TicketWorkflow $workflow, string $ticket): RedirectResponse
    {
        $model = Ticket::byCode($ticket)->firstOrFail();
        Gate::authorize('assignTeam', $model);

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
}
