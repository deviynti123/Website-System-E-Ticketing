<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketWorkflow;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TeamAssignmentController extends Controller
{
    /** Daftar tiket yang menunggu penugasan, dan yang sudah punya tim (bisa diubah). */
    public function index(): View
    {
        $open = Ticket::with('members')->where('stage', '!=', Ticket::STAGE_CLOSED)->latest('updated_at')->get();

        return view('assignment.index', [
            'waiting' => $open->where('stage', Ticket::STAGE_SUBMITTED)->values(),
            'assigned' => $open->where('stage', '!=', Ticket::STAGE_SUBMITTED)->values(),
        ]);
    }

    public function show(Request $request, string $ticket): View
    {
        $model = Ticket::byCode($ticket)->with(['documents', 'institution', 'members'])->firstOrFail();
        Gate::authorize('assignTeam', $model);

        return view('assignment.show', [
            'ticket' => $model,
            'pelaksana' => User::where('role', User::ROLE_PELAKSANA)->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    public function update(Request $request, TicketWorkflow $workflow, string $ticket): RedirectResponse
    {
        $model = Ticket::byCode($ticket)->firstOrFail();
        Gate::authorize('assignTeam', $model);

        $data = $request->validate([
            'members' => ['nullable', 'array'],
            'extra_names' => ['nullable', 'string', 'max:150'],
            'members.*' => ['integer', 'distinct', Rule::exists('users', 'id')->where('role', User::ROLE_PELAKSANA)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ], [
            'required' => ':attribute wajib diisi.',
            'members.*.exists' => 'Anggota tim harus akun pelaksana yang terdaftar.',
            'members.*.distinct' => 'Anggota tim tidak boleh dipilih dua kali.',
            'date' => 'Format :attribute tidak valid.',
            'end_date.after_or_equal' => 'Estimasi selesai tidak boleh sebelum tanggal mulai.',
        ], [
            'members' => 'Anggota tim',
            'extra_names' => 'Nama lainnya',
            'start_date' => 'Tanggal mulai',
            'end_date' => 'Estimasi selesai',
        ]);

        $extraNames = collect(explode(',', (string) ($data['extra_names'] ?? '')))
            ->map(fn (string $name) => trim($name))
            ->filter()
            ->all();

        try {
            $result = $workflow->assignTeam($model, [
                'member_ids' => $data['members'] ?? [],
                'extra_names' => $extraNames,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
            ], $request->user());
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['members' => $e->getMessage()]);
        }

        return redirect()->route('dashboard')
            ->with('status', "Tim ({$result->members()->count()} anggota) ditugaskan pada tiket {$model->code}.");
    }
}
