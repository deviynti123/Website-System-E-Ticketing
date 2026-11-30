<?php

namespace App\Support;

use App\Models\Ticket;

class OwaspProgress
{
    /** Minimal kategori terpenuhi (status "close") yang ditampilkan di halaman perbaikan & hasil. */
    public const MIN_FULFILLED = 5;

    /** Jenis insiden pada tiket Tanggap Insiden => kode kategori. */
    public const INCIDENT_CODES = ['ransomware' => 'RW', 'defacement' => 'DF'];

    /**
     * Kategori yang dinilai pada analisis: OWASP Top 10 untuk Uji Penetrasi,
     * Ransomware dan Defacement untuk Tanggap Insiden.
     */
    public static function categories(?string $service = null)
    {
        $source = $service === 'incident' ? config('incident') : config('owasp');

        return collect($source)->map(fn ($v, $k) => is_array($v)
            ? ['code' => $v['code'] ?? $k, 'name' => $v['name'] ?? $v['title'] ?? (string) $k]
            : ['code' => (string) $k, 'name' => $v]
        )->values();
    }

    /**
     * Pilihan filter "Temuan" per jenis layanan: [grup => [kode => label]].
     * Tanpa $service, kedua kelompok dikembalikan (dipakai dashboard).
     */
    public static function filterOptions(?string $service = null): array
    {
        $pentest  = self::categories('pentest')->mapWithKeys(fn ($c) => [$c['code'] => $c['code'] . ' · ' . $c['name']])->all();
        $incident = self::categories('incident')->mapWithKeys(fn ($c) => [$c['code'] => $c['name']])->all();

        return match ($service) {
            'pentest'  => ['Uji Penetrasi' => $pentest],
            'incident' => ['Tanggap Insiden' => $incident],
            default    => ['Uji Penetrasi' => $pentest, 'Tanggap Insiden' => $incident],
        };
    }

    /**
     * Kode kategori temuan sebuah tiket (bentuk array dari repository) untuk filter:
     * kategori yang ada temuannya, ditambah jenis insiden yang dilaporkan pada tiket Tanggap Insiden.
     *
     * @return list<string>
     */
    public static function codesForTicketArray(array $ticket): array
    {
        $codes = collect((array) ($ticket['findings'] ?? []))
            ->filter(fn ($n) => (int) $n > 0)
            ->keys()
            ->map(fn ($k) => (string) $k);

        $reported = self::INCIDENT_CODES[strtolower((string) ($ticket['incident_type'] ?? ''))] ?? null;

        if ($reported) {
            $codes->push($reported);
        }

        return $codes->unique()->values()->all();
    }

    /** Daftar subkategori (jenis temuan) per kategori sesuai jenis layanan. */
    public static function catalog(?string $service = null): array
    {
        return $service === 'incident' ? config('incident_items') : config('owasp_items');
    }

    /**
     * Status per kategori OWASP untuk satu tiket, dibaca dari tabel ticket_findings.
     *
     * Bentuk return sama dengan versi session sebelumnya, jadi view tidak perlu diubah.
     *
     * ATURAN PENUTUPAN TIKET ('passed'), ubah di sini kalau aturannya berbeda:
     *   - tiket punya minimal 1 temuan,
     *   - TIDAK ada kategori bertemuan yang masih open / partially_open,
     *   - jumlah kategori terpenuhi >= MIN_FULFILLED.
     * Kategori tanpa temuan dianggap "close" (tidak ada masalah).
     */
    public static function forTicket(string|Ticket $ticket): array
    {
        $ticket = $ticket instanceof Ticket ? $ticket : Ticket::byCode($ticket)->firstOrFail();
        $ticket->loadMissing('findings.items');

        $findings = $ticket->findings->keyBy('owasp_code');

        $rows = self::categories($ticket->service_type)->map(function ($c) use ($findings) {
            $f         = $findings->get($c['code']);
            $isFinding = $f !== null && $f->assessment === 'finding';

            return $c + [
                'has_finding' => $isFinding,
                'count'       => $isFinding ? (int) $f->count : 0,
                'status'      => $f?->status ?? 'close',
                'items'       => $isFinding ? $f->items->map(fn ($i) => [
                    'id'     => $i->id,
                    'label'  => $i->label,
                    'count'  => (int) $i->count,
                    'status' => $i->status,
                ])->all() : [],
            ];
        });

        // Syarat minimal tidak boleh melebihi jumlah kategori yang ada (Tanggap Insiden hanya punya 2).
        $min = min(self::MIN_FULFILLED, $rows->count());

        $fulfilled  = $rows->where('status', 'close')->count();
        $unresolved = $rows->where('has_finding', true)->where('status', '!=', 'close')->count();

        return [
            'rows'       => $rows,
            'fulfilled'  => $fulfilled,
            'pending'    => $rows->count() - $fulfilled,
            'unresolved' => $unresolved,
            'min'        => $min,
            'passed'     => $findings->where('assessment', 'finding')->isNotEmpty() && $unresolved === 0 && $fulfilled >= $min,
        ];
    }
}
