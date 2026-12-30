<?php

namespace App\Repositories;

interface TicketRepository
{
    public function all(?string $status = null, bool $onlyMine = false): array;

    public function find(string $id): ?array;

    /** ['total' => , 'open' => , 'ongoing' => , 'closed' => ] */
    public function stats(): array;

    /** Daftar [label, jumlah] untuk grafik distribusi OWASP, urut dari terbanyak. */
    public function owaspDistribution(): array;

    /**
     * Jumlah temuan per kategori OWASP menurut status verifikasinya.
     *
     * @return array<string,array{open:int,partial:int,close:int}> dikunci kode kategori, mis. 'A01'
     */
    public function owaspStatus(): array;

    /**
     * Rincian per instansi untuk satu layanan (halaman detail chart dashboard).
     *
     * @return list<array{name:string,tickets:int,vulns:array<string,array{name:string,count:int}>,incidents:array<string,int>,open:int,partial:int,close:int}>
     */
    public function institutionBreakdown(string $service): array;

    /** Persentase tiket selesai (closed) dari seluruh tiket, 0-100. */
    public function sla(): int;

    /** ['ransomware' => , 'defacement' => ] jumlah tiket Tanggap Insiden per jenis insiden. */
    public function incidentCounts(): array;

    /**
     * Jumlah tiket open / ongoing / closed per instansi (berdasarkan institution_id), terbanyak dulu.
     *
     * @return list<array{id:int,code:string,name:string,open:int,ongoing:int,closed:int,total:int}>
     */
    public function institutionStatus(int $limit = 8): array;
}
