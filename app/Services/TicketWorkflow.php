<?php

namespace App\Services;

use App\Models\RemediationReport;
use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\TicketDocument;
use App\Models\TicketFinding;
use App\Models\User;
use App\Support\OwaspProgress;
use DomainException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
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
    private const SUBMIT_FIELDS = [
        'institution_name', 'institution_number', 'target',
        'pic_name', 'pic_email', 'pic_phone',
        'team', 'team_email', 'start_date', 'end_date', 'incident_type',
    ];

    /** Pra Pelaksanaan: tiket diajukan (+ dokumen NDA & surat). Status dashboard: Open. */
    public function submit(array $data, array $documents, string $service, ?User $by = null): Ticket
    {
        if (! in_array($service, Ticket::SERVICES, true)) {
            throw new DomainException('Jenis layanan tidak valid.');
        }

        return DB::transaction(function () use ($data, $documents, $service, $by) {
            $ticket = Ticket::create(Arr::only($data, self::SUBMIT_FIELDS) + [
                'service_type' => $service,
                'stage'        => Ticket::STAGE_SUBMITTED,
                'requested_by' => $by?->id,
            ]);

            // Kode dibuat dari id supaya unik & berurutan (TCK-001, TCK-002, ...).
            $ticket->update(['code' => sprintf('TCK-%03d', $ticket->id)]);

            foreach ($documents as $type => $doc) {
                $path = $doc['path'];
                $new  = "tickets/{$ticket->code}/" . basename($path);

                if (Storage::disk('local')->exists($path) && Storage::disk('local')->move($path, $new)) {
                    $path = $new;
                }

                TicketDocument::create([
                    'ticket_id' => $ticket->id,
                    'type'      => $type,
                    'name'      => $doc['name'],
                    'path'      => $path,
                    'size'      => (int) $doc['size'],
                    'sha256'    => $doc['sha256'],
                ]);
            }

            $this->log($ticket, 'submitted', $by, ['service' => $service]);

            return $ticket;
        });
    }

    /** Pra Pelaksanaan: admin menjadwalkan & menugaskan tim/analis. */
    public function assign(Ticket $ticket, User $analyst, ?User $by = null, array $schedule = []): Ticket
    {
        if (! $analyst->hasRole(User::ROLE_ANALIS)) {
            throw new DomainException('Penugasan hanya bisa diberikan kepada pengguna dengan role analis.');
        }

        return DB::transaction(function () use ($ticket, $analyst, $by, $schedule) {
            $ticket = $this->lock($ticket);
            $this->assertStage($ticket, [Ticket::STAGE_SUBMITTED, Ticket::STAGE_ASSIGNED], 'Penugasan tim');

            $ticket->update(Arr::only($schedule, ['team', 'team_email', 'start_date', 'end_date']) + [
                'assigned_to' => $analyst->id,
                'assigned_by' => $by?->id,
                'assigned_at' => now(),
                'stage'       => Ticket::STAGE_ASSIGNED,
            ]);

            $this->log($ticket, 'assigned', $by, ['analyst_id' => $analyst->id]);

            return $ticket;
        });
    }

    /**
     * Pelaksanaan: analis menentukan kategori OWASP + jumlah temuan.
     *
     * @param  array<string,int>  $findings  ['A01' => 2, 'A03' => 1]
     * @param  bool  $continue  false = simpan draf (stage analysis), true = lanjut ke perbaikan
     *
     * Analisis hanya bisa diubah sebelum masuk tahap perbaikan; setelah itu terkunci,
     * supaya status verifikasi tidak ter-reset.
     */
        public function saveAnalysis(Ticket $ticket, array $findings, bool $continue, ?User $by = null, array $details = []): Ticket
    {
        $findings = collect($findings)
            ->only(array_keys(config('owasp')))
            ->map(fn ($count) => (int) $count);

        if ($findings->contains(fn ($count) => $count < 1)) {
            throw new DomainException('Setiap kategori yang dipilih harus memiliki minimal 1 temuan.');
        }

        if ($continue && $findings->isEmpty()) {
            throw new DomainException('Pilih minimal satu kategori OWASP sebelum melanjutkan.');
        }

        return DB::transaction(function () use ($ticket, $findings, $continue, $by, $details) {
            $ticket = $this->lock($ticket);
            $this->assertStage($ticket, [Ticket::STAGE_ASSIGNED, Ticket::STAGE_ANALYSIS], 'Analisis kerentanan');

            $ticket->findings()->whereNotIn('owasp_code', $findings->keys()->all())->delete();

            foreach ($findings as $code => $count) {
                // updateOrCreate: kategori lama tetap membawa status-nya.
                $ticket->findings()->updateOrCreate(
                    ['owasp_code' => $code],
                    ['count' => $count, 'details' => ! empty($details[$code]) ? $details[$code] : null]
                );
            }

            $ticket->update(['stage' => $continue ? Ticket::STAGE_REMEDIATION : Ticket::STAGE_ANALYSIS]);

            $this->log($ticket, 'analysis_saved', $by, ['findings' => $findings->all(), 'continued' => $continue]);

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
                'round'        => $round,
                'name'         => $file['name'],
                'path'         => $file['path'],
                'size'         => (int) $file['size'],
                'sha256'       => $file['sha256'],
                'submitted_by' => $by?->id,
            ]);

            $ticket->update(['stage' => Ticket::STAGE_VERIFICATION]);

            $this->log($ticket, 'remediation_uploaded', $by, ['round' => $round]);

            return $report;
        });
    }

    /**
     * Pasca Pelaksanaan: analis memverifikasi hasil perbaikan per kategori.
     * Memenuhi aturan -> closed. Belum -> kembali ke tahap perbaikan (putaran berikutnya).
     *
     * @param  array<string,string>  $statuses  ['A01' => 'close', 'A05' => 'partially_open']
     * @param  array<string,string>  $notes     catatan opsional per kategori
     */
    public function verify(Ticket $ticket, array $statuses, ?User $by = null, array $notes = []): Ticket
    {
        $statuses = collect($statuses)->filter(fn ($s) => in_array($s, TicketFinding::STATUSES, true));

        return DB::transaction(function () use ($ticket, $statuses, $by, $notes) {
            $ticket = $this->lock($ticket);
            $this->assertStage($ticket, [Ticket::STAGE_VERIFICATION], 'Verifikasi hasil perbaikan');

            foreach ($ticket->findings as $finding) {
                if (! $statuses->has($finding->owasp_code)) {
                    continue;
                }

                $finding->update([
                    'status'      => $statuses[$finding->owasp_code],
                    'note'        => $notes[$finding->owasp_code] ?? $finding->note,
                    'verified_by' => $by?->id,
                    'verified_at' => now(),
                ]);
            }

            $ticket->load('findings');
            $passed = OwaspProgress::forTicket($ticket)['passed'];

            $ticket->update($passed
                ? ['stage' => Ticket::STAGE_CLOSED, 'closed_at' => now()]
                : ['stage' => Ticket::STAGE_REMEDIATION]);

            $this->log($ticket, 'verified', $by, ['passed' => $passed]);
            if ($passed) {
                $this->log($ticket, 'closed', $by);
            }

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
            'user_id'   => $by?->id,
            'action'    => $action,
            'meta'      => $meta ?: null,
        ]);
    }
}
