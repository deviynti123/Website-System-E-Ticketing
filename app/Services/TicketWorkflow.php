<?php

namespace App\Services;

use App\Models\Institution;
use App\Models\RemediationReport;
use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\TicketDocument;
use App\Models\TicketFinding;
use App\Models\TicketFindingItem;
use App\Models\User;
use App\Notifications\TicketAssignedToYou;
use App\Support\OwaspProgress;
use DomainException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/**
 * Satu-satunya tempat yang boleh memindahkan stage tiket.
 * Urutan sesuai UML:
 *   submitted -> assigned -> analysis -> remediation -> verification -> (closed | remediation lagi)
 *
 * Semua method melempar DomainException (pesan Bahasa Indonesia) kalau aksi tidak
 * diperbolehkan pada stage saat ini, controller tinggal menampilkannya ke user.
 */
class TicketWorkflow
{
    /** Minimal kategori OWASP yang harus dinilai (aman atau ada temuan) sebelum hasil analisis dikirim. */
    public const MIN_ASSESSED = 5;

    private const SUBMIT_FIELDS = [
        'institution_name', 'institution_number', 'target',
        'pic_name', 'pic_email', 'pic_phone',
        'team', 'team_email', 'start_date', 'end_date', 'incident_type',
    ];

    /** Pra Pelaksanaan: tiket diajukan (+ dokumen NDA & surat). Status dashboard: Open. Kalau tim sudah dipilih, langsung masuk tahap penugasan (siap dianalisis). */
    public function submit(array $data, array $documents, string $service, ?User $by = null): Ticket
    {
        if (! in_array($service, Ticket::SERVICES, true)) {
            throw new DomainException('Jenis layanan tidak valid.');
        }

        return DB::transaction(function () use ($data, $documents, $service, $by) {
            // Tim sudah dipilih di form pengajuan, jadi tiket langsung siap dianalisis
            // (tanpa penugasan admin). Tanpa tim, tiket tetap menunggu penugasan.
            $hasTeam = filled($data['team'] ?? null);

            // Nama instansi yang sama (setelah dirapikan) memakai satu ID instansi dan satu penulisan nama.
            $institution = Institution::firstOrCreate(
                ['name_key' => Institution::keyFor((string) $data['institution_name'])],
                [
                    'name' => trim((string) $data['institution_name']),
                    'pic_name' => $data['pic_name'] ?? null,
                    'pic_email' => $data['pic_email'] ?? null,
                    'pic_phone' => $data['pic_phone'] ?? null,
                ],
            );

            $ticket = Ticket::create(array_merge(Arr::only($data, self::SUBMIT_FIELDS), [
                'institution_id' => $institution->id,
                'institution_name' => $institution->name,
                'service_type' => $service,
                'stage' => $hasTeam ? Ticket::STAGE_ASSIGNED : Ticket::STAGE_SUBMITTED,
                'assigned_at' => $hasTeam ? now() : null,
                'requested_by' => $by?->id,
            ]));

            // Kode dibuat dari id supaya unik & berurutan (TCK-001, TCK-002, ...).
            $ticket->update(['code' => sprintf('TCK-%03d', $ticket->id)]);

            foreach ($documents as $type => $doc) {
                $path = $doc['path'];
                $new = "tickets/{$ticket->code}/".basename($path);

                if (Storage::disk('local')->exists($path) && Storage::disk('local')->move($path, $new)) {
                    $path = $new;
                }

                TicketDocument::create([
                    'ticket_id' => $ticket->id,
                    'type' => $type,
                    'name' => $doc['name'],
                    'path' => $path,
                    'size' => (int) $doc['size'],
                    'sha256' => $doc['sha256'],
                ]);
            }

            $this->log($ticket, 'submitted', $by, ['service' => $service]);

            return $ticket;
        });
    }

    /**
     * Ketua piket menugaskan (atau mengubah) tim pelaksana pada sebuah tiket.
     *
     * Anggota dipilih dari akun ber-role pelaksana. Kolom `team` tetap diisi otomatis dengan
     * nama anggota (dipakai dashboard dan PDF). Hanya anggota yang baru ditambahkan yang
     * mendapat notifikasi; anggota yang dikeluarkan tidak. Setiap perubahan tim dicatat di riwayat.
     *
     * @param  array{member_ids?:array<int,int|string>,extra_names?:array<int,string>,start_date:string,end_date:string}  $data
     */
    public function assignTeam(Ticket $ticket, array $data, ?User $by = null): Ticket
    {
        if ($by && ! $by->canAssignTeam()) {
            throw new DomainException('Hanya ketua piket yang bisa menugaskan tim.');
        }

        $ids = collect($data['member_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values();
        $members = User::whereIn('id', $ids)->where('role', User::ROLE_PELAKSANA)->orderBy('name')->get();

        // Nama "Lainnya": ditulis bebas, hanya sebagai label tim (tidak punya akun dan tidak diberi notifikasi)
        $extraNames = collect($data['extra_names'] ?? [])
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique()
            ->values();

        if ($members->count() !== $ids->count() || ($members->isEmpty() && $extraNames->isEmpty())) {
            throw new DomainException('Pilih minimal satu anggota tim dari akun pelaksana, atau tulis nama di kolom Lainnya.');
        }

        $added = collect();

        $ticket = DB::transaction(function () use ($ticket, $data, $by, $members, $extraNames, &$added) {
            $ticket = $this->lock($ticket);
            $this->assertStage($ticket, [
                Ticket::STAGE_SUBMITTED, Ticket::STAGE_ASSIGNED, Ticket::STAGE_ANALYSIS,
                Ticket::STAGE_REMEDIATION, Ticket::STAGE_VERIFICATION,
            ], 'Penugasan tim');

            $firstTime = $ticket->stage === Ticket::STAGE_SUBMITTED;
            $scheduleChanged = $ticket->start_date?->toDateString() !== $data['start_date']
                || $ticket->end_date?->toDateString() !== $data['end_date'];

            $changes = $ticket->members()->sync($members->pluck('id')->all());
            $added = $members->whereIn('id', $changes['attached'])->values();
            $removed = User::whereIn('id', $changes['detached'])->orderBy('name')->pluck('name')->all();

            $ticket->update([
                'team' => mb_strimwidth($members->pluck('name')->merge($extraNames)->implode(', '), 0, 100, '…'),
                'team_email' => $members->first()?->email ?? $ticket->team_email,
                'extra_members' => $extraNames->all() ?: null,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'assigned_by' => $by?->id,
                'assigned_at' => now(),
                'stage' => $firstTime ? Ticket::STAGE_ASSIGNED : $ticket->stage,
            ]);

            if ($firstTime || $added->isNotEmpty() || $removed !== [] || $scheduleChanged) {
                $this->log($ticket, $firstTime ? 'assigned' : 'team_changed', $by, [
                    'team' => $members->pluck('name')->merge($extraNames)->all(),
                    'added' => $added->pluck('name')->all(),
                    'removed' => $removed,
                ]);
            }

            return $ticket;
        });

        if ($added->isNotEmpty()) {
            Notification::send($added, new TicketAssignedToYou($ticket));
        }

        return $ticket;
    }

    /**
     * Pelaksanaan: pelaksana menilai kategori OWASP satu per satu.
     *
     * Tiap kategori punya tiga kemungkinan:
     *   not_tested = belum diuji (tidak disimpan)
     *   safe       = sudah diuji dan aman
     *   finding    = ada temuan; jumlah = jumlah subkategori terpilih, atau angka manual
     *
     * @param  array<string,array{state?:string,count?:int,items?:array<int,array{code:string,label:string,count:int}>}>  $assessments
     * @param  bool  $continue  false = simpan draf, true = kirim hasil analisis ke instansi
     *
     * Mengirim hasil: wajib menilai minimal MIN_ASSESSED kategori. Kalau tidak ada satu pun temuan,
     * tiket langsung ditutup (tidak ada yang perlu diperbaiki). Selain itu masuk tahap perbaikan.
     * Setelah dikirim, analisis terkunci supaya status verifikasi tidak ter-reset.
     */
    public function saveAnalysis(Ticket $ticket, array $assessments, bool $continue, ?User $by = null): Ticket
    {
        $valid = OwaspProgress::categories($ticket->service_type)->pluck('code')->all();
        $plan = []; // kode => ['state', 'count', 'items']

        foreach ($assessments as $code => $a) {
            if (! in_array($code, $valid, true)) {
                continue;
            }

            $state = $a['state'] ?? 'not_tested';

            if ($state === 'safe') {
                $plan[$code] = ['state' => 'safe', 'count' => 0, 'items' => []];

                continue;
            }

            if ($state !== 'finding') {
                continue; // belum diuji
            }

            $items = collect($a['items'] ?? [])->map(fn ($i) => [
                'code' => (string) $i['code'],
                'label' => (string) $i['label'],
                'count' => (int) $i['count'],
            ])->values();

            if ($items->contains(fn ($i) => $i['count'] < 1)) {
                throw new DomainException("Kategori {$code}: jumlah temuan tiap subkategori yang dipilih minimal 1.");
            }

            $count = $items->isNotEmpty() ? (int) $items->sum('count') : (int) ($a['count'] ?? 0);

            if ($count < 1) {
                throw new DomainException("Kategori {$code} ditandai ada temuan, isi jumlah temuannya (minimal 1).");
            }

            $plan[$code] = ['state' => 'finding', 'count' => $count, 'items' => $items->all()];
        }

        $assessed = count($plan);
        $withFindings = collect($plan)->where('state', 'finding')->count();

        $required = min(self::MIN_ASSESSED, count($valid));

        if ($continue && $assessed < $required) {
            throw new DomainException(
                "Nilai minimal {$required} kategori sebelum mengirim hasil analisis (baru {$assessed})."
            );
        }

        return DB::transaction(function () use ($ticket, $plan, $assessed, $withFindings, $continue, $by) {
            $ticket = $this->lock($ticket);
            $this->assertStage($ticket, [Ticket::STAGE_ASSIGNED, Ticket::STAGE_ANALYSIS, Ticket::STAGE_REMEDIATION, Ticket::STAGE_VERIFICATION], 'Analisis kerentanan');

            // Setelah hasil dikirim, analisis masih bisa diperbaiki selama tiket belum ditutup (tahap tidak mundur).
            $afterSend = in_array($ticket->stage, [Ticket::STAGE_REMEDIATION, Ticket::STAGE_VERIFICATION], true);

            // Kategori yang dikembalikan ke "belum diuji" dihapus
            $ticket->findings()->whereNotIn('owasp_code', array_keys($plan))->delete();

            foreach ($plan as $code => $p) {
                $row = $ticket->findings()->firstOrNew(['owasp_code' => $code]);
                $wasFinding = $row->exists && $row->assessment === TicketFinding::ASSESS_FINDING;

                $row->assessment = $p['state'] === 'finding' ? TicketFinding::ASSESS_FINDING : TicketFinding::ASSESS_SAFE;
                $row->count = $p['count'];

                if ($p['state'] === 'safe') {
                    $row->status = TicketFinding::STATUS_CLOSE;
                } elseif (! $wasFinding) {
                    $row->status = TicketFinding::STATUS_OPEN; // temuan baru mulai dari "open"
                }

                $row->save();

                // Status temuan yang sudah ada dipertahankan (dicocokkan lewat nama), baris baru mulai dari "open"
                $oldStatus = $row->items()->get()->mapWithKeys(fn ($i) => [mb_strtolower(trim($i->label)) => $i->status])->all();

                $row->items()->delete();
                foreach ($p['items'] as $item) {
                    $key = mb_strtolower(trim($item['label']));
                    $row->items()->create($item + ['status' => $oldStatus[$key] ?? TicketFindingItem::STATUS_OPEN]);
                }

                // Status kategori ikut dihitung ulang dari temuan di dalamnya
                if ($p['state'] === 'finding' && $p['items'] !== []) {
                    $row->load('items');
                    $row->update(['status' => $row->statusFromItems()]);
                }
            }

            $meta = ['assessed' => $assessed, 'with_findings' => $withFindings, 'continued' => $continue];

            // Perubahan setelah dikirim: tahap tidak berubah, kecuali tidak ada temuan lagi atau semua sudah close
            if ($afterSend) {
                $ticket->load('findings.items');
                $meta['edited'] = true;
                $this->log($ticket, 'analysis_saved', $by, $meta);

                if ($withFindings === 0) {
                    $ticket->update(['stage' => Ticket::STAGE_CLOSED, 'closed_at' => now()]);
                    $this->log($ticket, 'closed', $by, ['reason' => 'no_findings']);
                }

                return $ticket;
            }

            // Dikirim tapi tidak ada temuan sama sekali: tiket selesai
            if ($continue && $withFindings === 0) {
                $ticket->update(['stage' => Ticket::STAGE_CLOSED, 'closed_at' => now()]);
                $this->log($ticket, 'analysis_saved', $by, $meta);
                $this->log($ticket, 'closed', $by, ['reason' => 'no_findings']);

                return $ticket;
            }

            $ticket->update(['stage' => $continue ? Ticket::STAGE_REMEDIATION : Ticket::STAGE_ANALYSIS]);
            $this->log($ticket, 'analysis_saved', $by, $meta);

            return $ticket;
        });
    }

    /**
     * Pasca Pelaksanaan: instansi mengunggah dokumen perbaikan (satu unggahan = satu putaran).
     *
     * @param  array{name:string,path:string,size:int,sha256:string}  $file
     */
    public function addRemediation(Ticket $ticket, array $file, ?User $by = null): RemediationReport
    {
        return DB::transaction(function () use ($ticket, $file, $by) {
            $ticket = $this->lock($ticket);
            $this->assertStage($ticket, [Ticket::STAGE_REMEDIATION], 'Pengunggahan dokumen perbaikan');

            $round = (int) $ticket->remediationReports()->max('round') + 1;

            $report = $ticket->remediationReports()->create([
                'round' => $round,
                'name' => $file['name'],
                'path' => $file['path'],
                'size' => (int) $file['size'],
                'sha256' => $file['sha256'],
                'submitted_by' => $by?->id,
            ]);

            $ticket->update(['stage' => Ticket::STAGE_VERIFICATION]);

            $this->log($ticket, 'remediation_uploaded', $by, ['round' => $round]);

            return $report;
        });
    }

    /**
     * Verifikasi hasil perbaikan oleh tim.
     *
     * Kategori yang punya daftar temuan dinilai per temuan ($itemStatuses: id temuan => open|close),
     * status kategorinya dihitung otomatis. Kategori tanpa daftar temuan memakai $statuses (kode => status).
     * Tiket ditutup otomatis begitu semua temuan berstatus close (aturan OwaspProgress terpenuhi).
     * Ketua piket atau admin bisa menutupnya secara manual ($close) walau masih ada temuan yang belum close.
     *
     * @param  array<string,string>  $statuses
     * @param  array<string,string>  $notes
     * @param  array<int|string,string>  $itemStatuses
     */
    public function verify(Ticket $ticket, array $statuses, ?User $by = null, array $notes = [], array $itemStatuses = [], bool $close = false): Ticket
    {
        $statuses = collect($statuses)->filter(fn ($s) => in_array($s, TicketFinding::STATUSES, true));
        $itemStatuses = collect($itemStatuses)->filter(fn ($s) => in_array($s, TicketFindingItem::STATUSES, true));

        return DB::transaction(function () use ($ticket, $statuses, $itemStatuses, $by, $notes, $close) {
            $ticket = $this->lock($ticket);
            $this->assertStage($ticket, [Ticket::STAGE_VERIFICATION], 'Verifikasi hasil perbaikan');

            $ticket->load('findings.items');

            foreach ($ticket->findings as $finding) {
                if ($finding->items->isNotEmpty()) {
                    foreach ($finding->items as $item) {
                        if ($itemStatuses->has($item->id)) {
                            $item->update(['status' => $itemStatuses[$item->id]]);
                        }
                    }

                    $newStatus = $finding->statusFromItems();
                } elseif ($statuses->has($finding->owasp_code)) {
                    $newStatus = $statuses[$finding->owasp_code];
                } else {
                    continue;
                }

                $finding->update([
                    'status' => $newStatus,
                    'note' => $notes[$finding->owasp_code] ?? $finding->note,
                    'verified_by' => $by?->id,
                    'verified_at' => now(),
                ]);
            }

            $ticket->load('findings.items');
            $passed = OwaspProgress::forTicket($ticket)['passed'];

            // Penutupan manual (override) hanya untuk ketua piket dan admin.
            if ($close && ! $passed && $by && ! $by->hasRole(User::ROLE_KETUA, User::ROLE_ADMIN)) {
                throw new DomainException('Hanya ketua piket atau admin yang bisa menutup tiket sebelum semua temuan close.');
            }

            $closing = $passed || $close;

            if ($closing) {
                $ticket->update(['stage' => Ticket::STAGE_CLOSED, 'closed_at' => now()]);
            }

            $this->log($ticket, 'verified', $by, ['passed' => $passed]);
            if ($closing) {
                $this->log($ticket, 'closed', $by, ['reason' => match (true) {
                    $passed && $close => 'all_closed',
                    $passed => 'auto_all_closed',
                    default => 'manual_override',
                }]);
            }

            return $ticket;
        });
    }

    /** Menutup otomatis tiket yang melewati deadline (tanggal selesai) tanpa semua temuan close. */
    public function closeExpired(Ticket $ticket): Ticket
    {
        return DB::transaction(function () use ($ticket) {
            $ticket = $this->lock($ticket);
            $this->assertStage($ticket, [Ticket::STAGE_VERIFICATION], 'Penutupan otomatis karena deadline');

            $ticket->update(['stage' => Ticket::STAGE_CLOSED, 'closed_at' => now()]);
            $this->log($ticket, 'closed', null, ['reason' => 'deadline_expired']);

            return $ticket;
        });
    }

    /** Membuka kembali tiket yang sudah ditutup (misalnya hasil verifikasi perlu dikoreksi). */
    public function reopen(Ticket $ticket, ?User $by = null): Ticket
    {
        return DB::transaction(function () use ($ticket, $by) {
            $ticket = $this->lock($ticket);
            $this->assertStage($ticket, [Ticket::STAGE_CLOSED], 'Pembukaan kembali tiket');

            // Tiket yang pernah punya dokumen perbaikan kembali ke verifikasi, selain itu ke analisis
            $stage = $ticket->remediationReports()->exists() ? Ticket::STAGE_VERIFICATION : Ticket::STAGE_ANALYSIS;

            $ticket->update(['stage' => $stage, 'closed_at' => null]);
            $this->log($ticket, 'reopened', $by, ['stage' => $stage]);

            return $ticket;
        });
    }

    private function lock(Ticket $ticket): Ticket
    {
        // Ambil ulang dengan kunci baris, supaya dua klik berbarengan tidak melompati stage.
        return Ticket::whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();
    }

    private function assertStage(Ticket $ticket, array $allowed, string $what): void
    {
        if (! in_array($ticket->stage, $allowed, true)) {
            $now = Ticket::STAGE_LABELS[$ticket->stage] ?? $ticket->stage;

            throw new DomainException("{$what} tidak dapat dilakukan pada tahap \"{$now}\".");
        }
    }

    private function log(Ticket $ticket, string $action, ?User $by, array $meta = []): void
    {
        TicketActivity::create([
            'ticket_id' => $ticket->id,
            'user_id' => $by?->id,
            'action' => $action,
            'meta' => $meta ?: null,
        ]);
    }
}
