<?php

namespace App\Repositories;

class DummyTicketRepository implements TicketRepository
{
    private function data(): array
    {
        return [
            ['id' => 'TCK-001', 'institution' => 'Diskominfo Prov. Jabar', 'target' => 'Portal Layanan Publik (jabarprov.go.id)',
             'service' => 'pentest', 'analyst' => 'Jane Doe', 'status' => 'open', 'updated' => '10 minutes ago'],
            ['id' => 'TCK-002', 'institution' => 'Bappeda Kota Bandung', 'target' => 'Sistem Informasi Perencanaan Daerah',
             'service' => 'incident', 'analyst' => 'Jame Smith', 'status' => 'ongoing', 'updated' => '25 minutes ago'],
            ['id' => 'TCK-003', 'institution' => 'Dinas Kesehatan Prov. Jabar', 'target' => 'Database Rekam Medis Terintegrasi',
             'service' => 'pentest', 'analyst' => 'Jane Doe', 'status' => 'open', 'updated' => '1 hour ago'],
            ['id' => 'TCK-004', 'institution' => 'RSUD Al-Ihsan Daerah', 'target' => 'Server Antrean & Layanan Pasien Online',
             'service' => 'incident', 'analyst' => 'John Wayne', 'status' => 'ongoing', 'updated' => '2 hours ago'],
            ['id' => 'TCK-005', 'institution' => 'Bapenda (Pendapatan Daerah)', 'target' => 'E-Samsat & Gateway Retribusi Pajak',
             'service' => 'pentest', 'analyst' => 'Olivia Smith', 'status' => 'closed', 'updated' => '3 hours ago'],
            ['id' => 'TCK-006', 'institution' => 'Dinas Pendidikan Kab. Bogor', 'target' => 'Aplikasi PPDB Online Sekolah Negeri',
             'service' => 'incident', 'analyst' => 'Richard Roe', 'status' => 'closed', 'updated' => '4 hours ago'],
        ];
    }

    public function all(?string $status = null): array
    {
        $rows = collect($this->data());

        return $status
            ? $rows->where('status', $status)->values()->all()
            : $rows->all();
    }

    public function find(string $id): ?array
    {
        return collect($this->data())->firstWhere('id', $id);
    }

    public function stats(): array
    {
        $rows = collect($this->data());

        return [
            'total'   => $rows->count(),
            'open'    => $rows->where('status', 'open')->count(),
            'ongoing' => $rows->where('status', 'ongoing')->count(),
            'closed'  => $rows->where('status', 'closed')->count(),
        ];
    }

    public function owaspDistribution(): array
    {
        // code => number of findings
        return ['A01' => 38, 'A03' => 29, 'A07' => 24, 'A02' => 19, 'A05' => 15, 'A06' => 11, 'A08' => 7, 'A09' => 5];
    }
}