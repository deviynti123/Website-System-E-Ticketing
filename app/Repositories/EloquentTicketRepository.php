<?php

namespace App\Repositories;

use App\Models\Institution;
use App\Models\Ticket;
use App\Models\TicketFinding;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class EloquentTicketRepository implements TicketRepository
{
    /** Batas baris di tabel dashboard (pagination menyusul). */
    private const LIST_LIMIT = 50;

    public function all(?string $status = null, bool $onlyMine = false): array
    {
        $query = $this->visible($onlyMine)->with(['members', 'findings.items'])->latest('updated_at')->limit(self::LIST_LIMIT);

        if ($status && ($stages = Ticket::stagesForStatus($status))) {
            $query->whereIn('stage', $stages);
        }

        return $query->get()->map(fn (Ticket $t) => $this->toArray($t))->all();
    }

    public function find(string $id): ?array
    {
        $ticket = $this->visible(true)->with(['members', 'findings.items'])->byCode($id)->first();

        return $ticket ? $this->toArray($ticket) : null;
    }

    public function stats(): array
    {
        $byStage = $this->visible()
            ->selectRaw('stage, COUNT(*) as total')
            ->groupBy('stage')
            ->pluck('total', 'stage');

        $count = fn (string $status) => (int) collect(Ticket::stagesForStatus($status))
            ->sum(fn ($stage) => $byStage[$stage] ?? 0);

        return [
            'total' => (int) $byStage->sum(),
            'open' => $count('open'),
            'ongoing' => $count('ongoing'),
            'closed' => $count('closed'),
        ];
    }

    public function owaspDistribution(): array
    {
        $names = config('owasp');

        return TicketFinding::query()
            ->whereHas('ticket', fn ($q) => $q->where('service_type', Ticket::SERVICE_PENTEST))
            ->selectRaw('owasp_code, SUM(`count`) as total')
            ->groupBy('owasp_code')
            ->orderByDesc('total')
            ->limit(8)
            ->get()
            ->map(fn ($row) => [
                $row->owasp_code.': '.($names[$row->owasp_code] ?? $row->owasp_code),
                (int) $row->total,
            ])
            ->all();
    }

    public function owaspStatus(): array
    {
        $buckets = [];

        TicketFinding::query()
            ->with('items')
            ->where('assessment', 'finding')
            ->whereHas('ticket', fn ($q) => $q->where('service_type', Ticket::SERVICE_PENTEST))
            ->get()
            ->each(function (TicketFinding $finding) use (&$buckets): void {
                $buckets[$finding->owasp_code] ??= ['open' => 0, 'partial' => 0, 'close' => 0];

                foreach ($this->tally($finding) as $key => $count) {
                    $buckets[$finding->owasp_code][$key] += $count;
                }
            });

        return $buckets;
    }

    public function institutionBreakdown(string $service): array
    {
        $names = array_merge((array) config('owasp'), (array) config('incident'));
        $rows = [];

        Ticket::query()
            ->where('service_type', $service)
            ->with(['findings' => fn ($q) => $q->where('assessment', 'finding'), 'findings.items'])
            ->get()
            ->each(function (Ticket $ticket) use (&$rows, $names): void {
                $key = $ticket->institution_id ?? mb_strtolower(trim($ticket->institution_name));
                $rows[$key] ??= [
                    'name' => $ticket->institution_name,
                    'tickets' => 0,
                    'vulns' => [],
                    'incidents' => [],
                    'open' => 0,
                    'partial' => 0,
                    'close' => 0,
                ];

                $rows[$key]['tickets']++;

                if ($ticket->incident_type) {
                    $type = ucfirst($ticket->incident_type);
                    $rows[$key]['incidents'][$type] = ($rows[$key]['incidents'][$type] ?? 0) + 1;
                }

                foreach ($ticket->findings as $finding) {
                    $code = $finding->owasp_code;
                    $rows[$key]['vulns'][$code] ??= ['name' => $names[$code] ?? $code, 'count' => 0];
                    $rows[$key]['vulns'][$code]['count'] += (int) $finding->count;

                    foreach ($this->tally($finding) as $status => $count) {
                        $rows[$key][$status] += $count;
                    }
                }
            });

        ksort($rows);

        return collect($rows)
            ->map(function (array $row): array {
                ksort($row['vulns']);

                return $row;
            })
            ->sortByDesc('tickets')
            ->values()
            ->all();
    }

    /**
     * Jumlah temuan satu kategori menurut status: dihitung per temuan (subkategori),
     * atau memakai status kategori kalau tidak ada subkategori.
     *
     * @return array{open:int,partial:int,close:int}
     */
    private function tally(TicketFinding $finding): array
    {
        $tally = ['open' => 0, 'partial' => 0, 'close' => 0];

        $entries = $finding->items->isNotEmpty()
            ? $finding->items->map(fn ($item) => [$item->status, max(1, (int) $item->count)])
            : collect([[$finding->status, (int) $finding->count]]);

        foreach ($entries as [$status, $count]) {
            $tally[match ($status) {
                'close' => 'close',
                'partially_open' => 'partial',
                default => 'open',
            }] += $count;
        }

        return $tally;
    }

    public function sla(): int
    {
        $stats = $this->stats();

        return $stats['total'] > 0 ? (int) round($stats['closed'] / $stats['total'] * 100) : 0;
    }

    public function incidentCounts(): array
    {
        $counts = $this->visible()
            ->where('service_type', Ticket::SERVICE_INCIDENT)
            ->whereNotNull('incident_type')
            ->selectRaw('incident_type, COUNT(*) as total')
            ->groupBy('incident_type')
            ->pluck('total', 'incident_type');

        return [
            'ransomware' => (int) ($counts['ransomware'] ?? 0),
            'defacement' => (int) ($counts['defacement'] ?? 0),
        ];
    }

    public function institutionStatus(int $limit = 8): array
    {
        $rows = $this->visible()
            ->whereNotNull('institution_id')
            ->selectRaw('institution_id, stage, COUNT(*) as total')
            ->groupBy('institution_id', 'stage')
            ->get();

        $names = Institution::whereIn('id', $rows->pluck('institution_id')->unique())->pluck('name', 'id');

        return $rows->groupBy('institution_id')
            ->map(function ($group, $id) use ($names) {
                $count = fn (string $status) => (int) $group->whereIn('stage', Ticket::stagesForStatus($status))->sum('total');

                return [
                    'id' => (int) $id,
                    'code' => Institution::codeFor((int) $id),
                    'name' => (string) ($names[$id] ?? '-'),
                    'open' => $count('open'),
                    'ongoing' => $count('ongoing'),
                    'closed' => $count('closed'),
                    'total' => (int) $group->sum('total'),
                ];
            })
            ->sortBy([['total', 'desc'], ['name', 'asc']])
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * Dashboard (angka, grafik, daftar) sama untuk semua role, jadi pelaksana juga melihat semua tiket.
     * Daftar tiket dan detail memakai $onlyMine = true: pelaksana hanya melihat tiket timnya.
     */
    private function visible(bool $onlyMine = false): Builder
    {
        $user = auth()->user();

        return $user && $onlyMine ? Ticket::query()->visibleTo($user) : Ticket::query();
    }

    /** Bentuk array yang sama dengan DummyTicketRepository, jadi view lama tetap jalan. */
    private function toArray(Ticket $t): array
    {
        $members = $t->members->pluck('name')->implode(', ');

        return [
            'id' => $t->code,
            'institution' => $t->institution_name,
            'institution_code' => $t->institution_id ? Institution::codeFor($t->institution_id) : null,
            'target' => $t->target ?? '',
            'service' => $t->service_type,
            'analyst' => $members ?: ($t->team ?: '-'),
            'team' => $t->team ?: ($members ?: '-'),
            'status' => $t->status,                 // open | ongoing | closed
            'stage' => $t->stage,
            'updated' => $t->updated_at?->locale('id')->diffForHumans() ?? '',
            'url' => $this->actionUrl($t),
            // Temuan per tiket, hanya kategori yang ada temuannya: ['A01' => 2, 'A05' => 1] (dipakai tabel "Instansi & Temuan")
            'findings' => $t->findings->where('count', '>', 0)->pluck('count', 'owasp_code')->all(),
            // Nama jenis temuan per kategori: ['A01' => ['IDOR', 'CSRF']] (dipakai tooltip kolom Temuan)
            'finding_items' => $t->findings->where('count', '>', 0)->mapWithKeys(fn ($f) => [$f->owasp_code => $f->items->pluck('label')->all()])->all(),
            // Jenis insiden (hanya Tanggap Insiden): Ransomware | Defacement
            'incident_type' => $t->incident_type ? ucfirst($t->incident_type) : null,
            'start_date' => $t->start_date?->toDateString(),
            'end_date' => $t->end_date?->toDateString(),
            'closed' => $t->stage === Ticket::STAGE_CLOSED,
        ];
    }

    /**
     * Tombol "Tinjau/Lanjutkan/Lihat" di dashboard mengarah sesuai stage tiket.
     * Null kalau pengguna tidak punya halaman untuk tiket itu (mis. tim piket tidak mengerjakan analisis).
     */
    private function actionUrl(Ticket $t): ?string
    {
        $user = auth()->user();

        if ($t->stage === Ticket::STAGE_SUBMITTED) {
            return $user?->canAssignTeam() ? route('team-assignment.show', $t->code) : null;
        }

        if (! $user || ! Gate::forUser($user)->allows('work', $t)) {
            return null;
        }

        return match ($t->stage) {
            Ticket::STAGE_REMEDIATION => route('remediation.show', $t->code),
            Ticket::STAGE_VERIFICATION, Ticket::STAGE_CLOSED => route('remediation.result', $t->code),
            default => route('analysis.show', $t->code),
        };
    }
}
