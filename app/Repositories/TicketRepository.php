<?php

namespace App\Repositories;

interface TicketRepository
{
    public function all(?string $status = null): array;
    public function find(string $id): ?array;
    public function stats(): array;
    public function owaspDistribution(): array;
}