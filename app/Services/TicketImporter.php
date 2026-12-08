<?php

namespace App\Services;

use App\Models\Institution;
use App\Models\Ticket;
use App\Models\User;
use App\Support\OwaspProgress;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

/**
 * Membaca baris hasil parsing Excel/CSV menjadi tiket beserta temuannya.
 * Satu baris = satu temuan; baris dengan Kode yang sama (atau instansi + layanan yang sama)
 * digabung menjadi satu tiket. Tiket hasil impor masuk sebagai draf analisis yang masih bisa diubah.
 */
class TicketImporter
{
    public const STATUS_OK = 'ok';

    public const STATUS_ERROR = 'error';

    /** @var array<string, list<string>> */
    private const HEADERS = [
        'group' => ['kode', 'kode tiket', 'no tiket', 'id tiket', 'no'],
        'institution' => ['nama instansi', 'instansi', 'institution', 'institution name'],
        'service' => ['jenis layanan', 'layanan', 'service'],
        'category' => ['kategori', 'kategori temuan', 'category', 'owasp'],
        'finding' => ['temuan', 'nama temuan', 'finding'],
        'pic_name' => ['pic', 'nama pic', 'penanggung jawab'],
        'pic_email' => ['email', 'email pic'],
        'pic_phone' => ['no telp', 'no telepon', 'telepon', 'telp', 'no hp', 'hp'],
        'team' => ['tim', 'tim bertugas', 'team'],
        'start_date' => ['tanggal mulai', 'mulai', 'start date'],
        'end_date' => ['tanggal selesai', 'estimasi selesai', 'selesai', 'end date'],
    ];

    public function __construct(private TicketWorkflow $workflow) {}

    /**
     * @param  list<list<string>>  $rows
     * @return array{tickets: list<array<string, mixed>>, summary: array<string, int>}
     */
    public function preview(array $rows): array
    {
        $rows = array_values(array_filter($rows, fn ($r) => collect($r)->contains(fn ($v) => trim((string) $v) !== '')));
        if ($rows === []) {
            throw new InvalidArgumentException('Berkas kosong.');
        }

        $map = $this->mapHeader($rows[0]);
        foreach (['institution' => 'Nama Instansi', 'service' => 'Jenis Layanan'] as $field => $title) {
            if (! isset($map[$field])) {
                throw new InvalidArgumentException("Kolom \"{$title}\" tidak ditemukan di baris pertama. Pakai template yang disediakan.");
            }
        }

        $groups = [];
        foreach (array_slice($rows, 1) as $i => $cells) {
            $line = $i + 2;
            $row = [];
            foreach ($map as $field => $col) {
                $row[$field] = trim((string) ($cells[$col] ?? ''));
            }
            $row += array_fill_keys(array_keys(self::HEADERS), '');

            $service = $this->serviceFrom($row['service']);
            $key = $row['group'] !== ''
                ? 'g:'.mb_strtolower($row['group'])
                : 'i:'.Institution::keyFor($row['institution']).'|'.($service ?? $row['service']);

            $groups[$key]['rows'][] = ['line' => $line] + $row;
        }

        $tickets = [];
        foreach ($groups as $group) {
            $tickets[] = $this->buildTicket($group['rows']);
        }

        $summary = [
            'tickets' => count($tickets),
            'ok' => count(array_filter($tickets, fn ($t) => $t['status'] === self::STATUS_OK)),
            'error' => count(array_filter($tickets, fn ($t) => $t['status'] === self::STATUS_ERROR)),
            'findings' => array_sum(array_map(fn ($t) => $t['status'] === self::STATUS_OK ? count($t['findings']) : 0, $tickets)),
        ];

        return ['tickets' => $tickets, 'summary' => $summary];
    }

    /**
     * Buat tiket untuk semua kelompok yang valid. Tiap tiket disimpan dalam satu transaksi.
     *
     * @param  list<array<string, mixed>>  $tickets
     * @return array{created: int, failed: int}
     */
    public function commit(array $tickets, ?User $by = null): array
    {
        $created = 0;
        $failed = 0;

        foreach ($tickets as $t) {
            if ($t['status'] !== self::STATUS_OK) {
                continue;
            }

            try {
                DB::transaction(function () use ($t, $by) {
                    $this->createTicket($t, $by);
                });
                $created++;
            } catch (Throwable) {
                $failed++;
            }
        }

        return ['created' => $created, 'failed' => $failed];
    }

    /**
     * @param  array<string, mixed>  $t
     */
    private function createTicket(array $t, ?User $by): void
    {
        $institution = Institution::firstOrNew(['name_key' => Institution::keyFor($t['institution'])]);
        if (! $institution->exists) {
            $institution->fill([
                'name' => $t['institution'],
                'pic_name' => $t['pic_name'] ?: null,
                'pic_email' => $t['pic_email'] ?: null,
                'pic_phone' => $t['pic_phone'] ?: null,
            ])->save();
        }

        $first = $t['findings'][0]['category'] ?? null;
        $incidentType = $t['service'] === Ticket::SERVICE_INCIDENT
            ? array_search($first, OwaspProgress::INCIDENT_CODES, true) ?: null
            : null;

        $ticket = $this->workflow->submit([
            'institution_name' => $institution->name,
            'pic_name' => $t['pic_name'] ?: ($institution->pic_name ?: '-'),
            'pic_email' => $t['pic_email'] ?: ($institution->pic_email ?: '-'),
            'pic_phone' => $t['pic_phone'] ?: ($institution->pic_phone ?: '-'),
            'team' => $t['team'] ?: 'Belum ditentukan',
            'start_date' => $t['start_date'],
            'end_date' => $t['end_date'],
            'incident_type' => $incidentType,
        ], [], $t['service'], $by);

        if ($t['findings'] === []) {
            return;
        }

        $assessments = [];
        foreach ($t['findings'] as $f) {
            $assessments[$f['category']]['state'] = 'finding';
            $assessments[$f['category']]['items'][] = ['code' => 'OTHER', 'label' => $f['label'], 'count' => 1];
        }

        $this->workflow->saveAnalysis($ticket, $assessments, false, $by);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private function buildTicket(array $rows): array
    {
        $head = $rows[0];
        $errors = [];

        $service = $this->serviceFrom($head['service']);
        if ($head['institution'] === '') {
            $errors[] = 'Nama instansi kosong.';
        } elseif (mb_strlen($head['institution']) > 150) {
            $errors[] = 'Nama instansi lebih dari 150 karakter.';
        }
        if (! $service) {
            $errors[] = 'Jenis layanan harus "Uji Penetrasi" atau "Tanggap Insiden".';
        }

        $pick = fn (string $field) => collect($rows)->pluck($field)->first(fn ($v) => $v !== '') ?? '';
        $email = $pick('pic_email');
        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }
        if (mb_strlen($pick('pic_name')) > 100 || mb_strlen($pick('pic_phone')) > 20 || mb_strlen($pick('team')) > 100) {
            $errors[] = 'Ada kolom PIC atau tim yang terlalu panjang.';
        }

        $start = $this->dateFrom($pick('start_date'), $errors, 'Tanggal mulai');
        $end = $this->dateFrom($pick('end_date'), $errors, 'Tanggal selesai');
        if ($start && $end && $end < $start) {
            $errors[] = 'Tanggal selesai sebelum tanggal mulai.';
        }

        $findings = [];
        foreach ($rows as $r) {
            if ($r['category'] === '' && $r['finding'] === '') {
                continue;
            }
            $code = $service ? $this->categoryCode($r['category'], $service) : null;
            if (! $code && $service) {
                $errors[] = "Baris {$r['line']}: kategori \"{$r['category']}\" tidak dikenal untuk layanan ini.";

                continue;
            }
            if ($r['finding'] === '') {
                $errors[] = "Baris {$r['line']}: nama temuan kosong.";

                continue;
            }
            if (mb_strlen($r['finding']) > 150) {
                $errors[] = "Baris {$r['line']}: nama temuan lebih dari 150 karakter.";

                continue;
            }
            if ($code) {
                $findings[] = ['category' => $code, 'label' => $r['finding'], 'line' => $r['line']];
            }
        }

        return [
            'status' => $errors === [] ? self::STATUS_OK : self::STATUS_ERROR,
            'errors' => array_values(array_unique($errors)),
            'lines' => array_column($rows, 'line'),
            'institution' => $head['institution'],
            'service' => $service,
            'service_label' => $service === Ticket::SERVICE_INCIDENT ? 'Tanggap Insiden' : ($service ? 'Uji Penetrasi' : $head['service']),
            'pic_name' => $pick('pic_name'),
            'pic_email' => $email,
            'pic_phone' => $pick('pic_phone'),
            'team' => $pick('team'),
            'start_date' => $start?->toDateString(),
            'end_date' => $end?->toDateString(),
            'findings' => $findings,
        ];
    }

    private function serviceFrom(string $value): ?string
    {
        $v = mb_strtolower(trim($value));

        return match (true) {
            in_array($v, ['uji penetrasi', 'pentest', 'penetration test', 'penetrasi'], true) => Ticket::SERVICE_PENTEST,
            in_array($v, ['tanggap insiden', 'incident', 'insiden', 'incident response'], true) => Ticket::SERVICE_INCIDENT,
            default => null,
        };
    }

    /** Terima kode (A01), nama (Injection), atau gabungan ("A03 Injection"). */
    private function categoryCode(string $value, string $service): ?string
    {
        $v = mb_strtolower(trim($value));
        foreach (OwaspProgress::categories($service) as $c) {
            $code = mb_strtolower($c['code']);
            $name = mb_strtolower($c['name']);
            if ($v === $code || $v === $name || $v === "$code $name" || str_starts_with($v, $code.' ') && str_contains($v, $name)) {
                return $c['code'];
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $errors
     */
    private function dateFrom(string $value, array &$errors, string $label): ?Carbon
    {
        if ($value === '') {
            return null;
        }

        try {
            if (is_numeric($value) && (float) $value > 20000 && (float) $value < 80000) {
                return Carbon::create(1899, 12, 30)->addDays((int) $value)->startOfDay(); // tanggal serial Excel
            }
            if (preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$#', $value, $m)) {
                return Carbon::createFromDate((int) $m[3], (int) $m[2], (int) $m[1])->startOfDay();
            }

            return Carbon::parse($value)->startOfDay();
        } catch (Throwable) {
            $errors[] = "{$label} tidak valid (pakai format 31/12/2026).";

            return null;
        }
    }

    /**
     * @param  list<string>  $header
     * @return array<string, int>
     */
    private function mapHeader(array $header): array
    {
        $map = [];
        foreach ($header as $col => $title) {
            $norm = trim(preg_replace('/[^a-z0-9_ ]+/', ' ', strtolower($title)) ?? '');
            $norm = preg_replace('/\s+/', ' ', $norm) ?? '';
            foreach (self::HEADERS as $field => $aliases) {
                if (! isset($map[$field]) && in_array($norm, $aliases, true)) {
                    $map[$field] = $col;
                }
            }
        }

        return $map;
    }
}
