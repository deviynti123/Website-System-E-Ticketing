<?php

namespace App\Support;

use App\Models\Ticket;

class OwaspProgress
{
    /** Minimal kategori terpenuhi (status "close") yang ditampilkan di halaman perbaikan & hasil. */
    public const MIN_FULFILLED = 5;

    public static function categories()
    {
        return collect(config('owasp'))->map(fn ($v, $k) => is_array($v)
            ? ['code' => $v['code'] ?? $k, 'name' => $v['name'] ?? $v['title'] ?? (string) $k]
            : ['code' => (string) $k, 'name' => $v]
        )->values();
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

        $rows = self::categories()->map(function ($c) use ($findings) {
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

        $fulfilled  = $rows->where('status', 'close')->count();
        $unresolved = $rows->where('has_finding', true)->where('status', '!=', 'close')->count();

        return [
            'rows'       => $rows,
            'fulfilled'  => $fulfilled,
            'pending'    => $rows->count() - $fulfilled,
            'unresolved' => $unresolved,
            'min'        => self::MIN_FULFILLED,
            'passed'     => $findings->where('assessment', 'finding')->isNotEmpty() && $unresolved === 0 && $fulfilled >= self::MIN_FULFILLED,
        ];
    }
}
