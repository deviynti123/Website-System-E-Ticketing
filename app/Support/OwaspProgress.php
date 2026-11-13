<?php

namespace App\Support;

class OwaspProgress
{
    /** Minimum number of fulfilled (close) categories required. */
    public const MIN_FULFILLED = 5;

    public static function categories()
    {
        return collect(config('owasp'))->map(fn ($v, $k) => is_array($v)
            ? ['code' => $v['code'] ?? $k, 'name' => $v['name'] ?? $v['title'] ?? (string) $k]
            : ['code' => (string) $k, 'name' => $v]
        )->values();
    }

    /** Per-category status for a ticket, built from the session (dummy storage). */
    public static function forTicket(string $ticket): array
    {
        $findings = session("analysis.$ticket", []);       // [code => count]
        $verified = session("verification.$ticket", []);   // [code => open|partially_open|close]

        $rows = self::categories()->map(function ($c) use ($findings, $verified) {
            $has = isset($findings[$c['code']]);

            return $c + [
                'has_finding' => $has,
                'count'       => (int) ($findings[$c['code']] ?? 0),
                'status'      => $has ? ($verified[$c['code']] ?? 'open') : 'close',
            ];
        });

        $fulfilled = $rows->where('status', 'close')->count();

        return [
            'rows'      => $rows,
            'fulfilled' => $fulfilled,
            'pending'   => $rows->count() - $fulfilled,
            'min'       => self::MIN_FULFILLED,
            'passed'    => $fulfilled >= self::MIN_FULFILLED,
        ];
    }
}