<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\TicketWorkflow;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    private const TEAMS = ['James Smith', 'Jane Doe', 'Tim A', 'Tim B'];

    private const FIELDS = [
        'institution_name', 'institution_number', 'target', 'pic_name', 'pic_email', 'pic_phone',
        'team', 'team_email', 'start_date', 'end_date',
    ];

    public function create(Request $request)
    {
        // Jenis layanan ikut dari link sidebar: ?service=pentest | ?service=incident
        if ($request->has('service')) {
            $service = in_array($request->query('service'), Ticket::SERVICES, true)
                ? $request->query('service')
                : Ticket::SERVICE_PENTEST;
            $request->session()->put('ticket_service', $service);
        }

        // Nomor tiket berurutan: selalu hitung ulang nomor berikutnya yang tersedia
        $ticketCode = Ticket::nextCode();
        $request->session()->put('ticket_code', $ticketCode);

        return view('tickets.create', [
            'teams'      => self::TEAMS,
            'ticketCode' => $ticketCode,
        ]);
    }

    public function review(Request $request)
    {
        $draft = $request->session()->get('ticket_draft', []);

        // "Simpan Draf": keep the text fields only, no validation.
        if ($request->input('action') === 'draft') {
            $draft['data'] = $request->only(self::FIELDS);
            $request->session()->put('ticket_draft', $draft);

            return redirect()->route('tickets.create')
                ->with('status', 'Draf data tersimpan. Berkas dokumen belum ikut tersimpan.')
                ->with('step', max(1, min(3, (int) $request->input('current_step', 1))));
        }

        $hasNda    = ! empty($draft['documents']['nda']);
        $hasLetter = ! empty($draft['documents']['letter']);

        $data = $request->validate([
            'institution_name'   => ['required', 'string', 'max:150'],
            'institution_number' => ['nullable', 'string', 'max:60'],
            'target'             => ['required', 'string', 'max:255'],
            'pic_name'           => ['required', 'string', 'max:100'],
            'pic_email'          => ['required', 'email', 'max:150'],
            'pic_phone'          => ['required', 'string', 'max:20'],
            'nda_file'           => [$hasNda ? 'nullable' : 'required', 'file', 'mimes:pdf,docx', 'max:10240'],
            'letter_file'        => [$hasLetter ? 'nullable' : 'required', 'file', 'mimes:pdf,docx', 'max:10240'],
            'team'               => ['required', Rule::in(self::TEAMS)],
            'team_email'         => ['required', 'email', 'max:150'],
            'start_date'         => ['required', 'date'],
            'end_date'           => ['required', 'date', 'after_or_equal:start_date'],
        ], $this->messages(), $this->attributes());

        // Store uploaded files (dummy phase: local private disk) and remember their metadata.
        $documents = $draft['documents'] ?? [];
        foreach (['nda_file' => 'nda', 'letter_file' => 'letter'] as $input => $key) {
            if ($request->hasFile($input)) {
                $file = $request->file($input);
                $documents[$key] = [
                    'name'   => $file->getClientOriginalName(),
                    'size'   => $file->getSize(),
                    'sha256' => hash_file('sha256', $file->getRealPath()),
                    'path'   => $file->store('ticket-drafts'),
                ];
            }
        }

        $request->session()->put('ticket_draft', [
            'data'      => collect($data)->only(self::FIELDS)->all(),
            'documents' => $documents,
        ]);

        return redirect()->route('tickets.confirm-view');
    }

    public function confirmView(Request $request)
    {
        $draft = $request->session()->get('ticket_draft');

        if (! $draft || empty($draft['data']) || empty($draft['documents']['nda']) || empty($draft['documents']['letter'])) {
            return redirect()->route('tickets.create');
        }

        return view('tickets.review', [
            'draft'      => $draft,
            'ticketCode' => $request->session()->get('ticket_code'),
        ]);
    }

    public function finalize(Request $request, TicketWorkflow $workflow)
    {
        $draft = $request->session()->get('ticket_draft');

        if (empty($draft['documents']['nda']) || empty($draft['documents']['letter'])) {
            return redirect()->route('tickets.create')
                ->withErrors(['nda_file' => 'Dokumen NDA dan surat permohonan wajib diunggah.']);
        }

        $request->validate(
            ['commitment' => ['accepted']],
            ['commitment.accepted' => 'Centang pernyataan komitmen sebelum mengirim tiket.']
        );

        try {
            $ticket = $workflow->submit(
                $draft['data'],
                $draft['documents'],
                $request->session()->get('ticket_service', Ticket::SERVICE_PENTEST),
                $request->user()
            );
        } catch (DomainException $e) {
            return back()->withErrors(['commitment' => $e->getMessage()]);
        }

        $request->session()->forget(['ticket_draft', 'ticket_code', 'ticket_service']);

        return redirect()->route('dashboard')
            ->with('status', "Tiket {$ticket->code} berhasil dikirim.");
    }

    public function downloadTemplate()
    {
        $path = 'templates/Template-NDA.docx';

        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->download($path, 'Template-NDA.docx');
        }

        return back()->with('status', 'Template NDA belum tersedia. Letakkan berkas di storage/app/private/templates/Template-NDA.docx.');
    }

    private function messages(): array
    {
        return [
            'required'                => ':attribute wajib diisi.',
            'email'                   => 'Format :attribute tidak valid.',
            'max.string'              => ':attribute terlalu panjang (maksimal :max karakter).',
            'max.file'                => 'Ukuran :attribute maksimal 10 MB.',
            'mimes'                   => ':attribute harus berformat PDF atau DOCX.',
            'file'                    => ':attribute harus berupa berkas.',
            'uploaded'                => ':attribute gagal diunggah. Periksa upload_max_filesize di php.ini (minimal 10M).',
            'in'                      => 'Pilihan :attribute tidak valid.',
            'date'                    => 'Format :attribute tidak valid.',
            'end_date.after_or_equal' => 'Estimasi selesai tidak boleh sebelum tanggal mulai.',
        ];
    }

    private function attributes(): array
    {
        return [
            'institution_name'   => 'Nama instansi',
            'institution_number' => 'Nomor surat',
            'target'             => 'Target aset',
            'pic_name'           => 'Nama penanggung jawab',
            'pic_email'          => 'Email',
            'pic_phone'          => 'Nomor telepon',
            'nda_file'           => 'Dokumen NDA',
            'letter_file'        => 'Surat permohonan',
            'team'               => 'Tim bertugas',
            'team_email'         => 'Email PIC',
            'start_date'         => 'Tanggal mulai',
            'end_date'           => 'Estimasi selesai',
        ];
    }
}