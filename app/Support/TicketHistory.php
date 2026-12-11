<?php

namespace App\Support;

use App\Models\TicketActivity;
use App\Models\TicketDocument;

/**
 * Teks yang ditampilkan di panel "Dokumen dan Riwayat" pada halaman tiket.
 */
class TicketHistory
{
    /** Ukuran berkas dalam bentuk mudah dibaca, misalnya "245 KB" atau "1,2 MB". */
    public static function size(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.').' MB';
        }

        return number_format(max($bytes, 0) / 1024, $bytes >= 10240 ? 0 : 1, ',', '.').' KB';
    }

    public static function documentLabel(string $type): string
    {
        return match ($type) {
            TicketDocument::TYPE_NDA => 'Dokumen NDA',
            TicketDocument::TYPE_LETTER => 'Surat permohonan',
            TicketDocument::TYPE_COORDINATION => 'Dokumen koordinasi',
            default => ucfirst($type),
        };
    }

    /** Berkas PDF bisa dibuka langsung di browser; DOCX hanya diunduh. */
    public static function isPdf(string $name): bool
    {
        return strtolower(pathinfo($name, PATHINFO_EXTENSION)) === 'pdf';
    }

    /**
     * Judul dan keterangan satu baris riwayat.
     *
     * @return array{title:string, detail:?string, tone:string} tone: info | success | warning
     */
    public static function activity(TicketActivity $activity): array
    {
        $meta = (array) $activity->meta;

        return match ($activity->action) {
            'submitted' => ['title' => 'Tiket diajukan', 'detail' => null, 'tone' => 'info'],
            'assigned' => [
                'title' => 'Tim ditugaskan',
                'detail' => ! empty($meta['team']) ? implode(', ', (array) $meta['team']) : null,
                'tone' => 'info',
            ],

            'team_changed' => [
                'title' => 'Tim diubah',
                'detail' => collect([
                    ! empty($meta['added']) ? 'Ditambah: '.implode(', ', (array) $meta['added']) : null,
                    ! empty($meta['removed']) ? 'Dihapus: '.implode(', ', (array) $meta['removed']) : null,
                ])->filter()->implode('; ') ?: 'Jadwal diubah',
                'tone' => 'info',
            ],

            'analysis_saved' => [
                'title' => ! empty($meta['edited']) ? 'Analisis diperbarui' : (! empty($meta['continued']) ? 'Hasil analisis dikirim' : 'Analisis disimpan'),
                'detail' => isset($meta['with_findings']) ? (int) $meta['with_findings'].' kategori ada temuan' : null,
                'tone' => 'info',
            ],

            'remediation_uploaded' => [
                'title' => 'Dokumen perbaikan diunggah',
                'detail' => isset($meta['round']) ? 'Putaran '.(int) $meta['round'] : null,
                'tone' => 'info',
            ],

            'verified' => ! empty($meta['passed'])
                ? ['title' => 'Verifikasi: persyaratan terpenuhi', 'detail' => null, 'tone' => 'success']
                : ['title' => 'Verifikasi disimpan, belum semua close', 'detail' => null, 'tone' => 'warning'],

            'reopened' => ['title' => 'Tiket dibuka kembali', 'detail' => null, 'tone' => 'warning'],

            'closed' => [
                'title' => 'Tiket ditutup',
                'detail' => match ($meta['reason'] ?? null) {
                    'no_findings' => 'Tidak ada temuan',
                    'all_closed' => 'Semua temuan close',
                    'auto_all_closed' => 'Semua temuan close (otomatis)',
                    'manual_override' => 'Ditutup manual sebelum semua temuan close',
                    default => null
                },
                'tone' => 'success',
            ],

            default => ['title' => ucfirst(str_replace('_', ' ', $activity->action)), 'detail' => null, 'tone' => 'info'],
        };
    }
}
