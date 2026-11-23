<?php

namespace App\Repositories;

interface TicketRepository
{
    public function all(?string $status = null): array;

    public function find(string $id): ?array;

    /** ['total' => , 'open' => , 'ongoing' => , 'closed' => ] */
    public function stats(): array;

    /** Daftar [label, jumlah] untuk grafik distribusi OWASP, urut dari terbanyak. */
    public function owaspDistribution(): array;

    /** Persentase tiket selesai (closed) dari seluruh tiket, 0-100. */
    public function sla(): int;

    /** ['ransomware' => , 'defacement' => ] jumlah tiket Tanggap Insiden per jenis insiden. */
    public function incidentCounts(): array;
}
