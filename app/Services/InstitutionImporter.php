<?php

namespace App\Services;

use App\Models\Institution;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Membaca baris hasil parsing Excel/CSV menjadi daftar instansi:
 * dicocokkan lewat nama yang sudah dirapikan, divalidasi, lalu disimpan setelah dikonfirmasi.
 */
class InstitutionImporter
{
    public const STATUS_NEW = 'new';

    public const STATUS_UPDATE = 'update';

    public const STATUS_SAME = 'same';

    public const STATUS_DUPLICATE = 'duplicate';

    public const STATUS_ERROR = 'error';

    /** @var array<string, list<string>> */
    private const HEADERS = [
        'name' => ['nama instansi', 'instansi', 'nama', 'institution', 'institution name', 'institution_name'],
        'pic_name' => ['pic', 'nama pic', 'penanggung jawab', 'pic name', 'pic_name'],
        'pic_email' => ['email', 'email pic', 'pic email', 'pic_email'],
        'pic_phone' => ['no telp', 'no telepon', 'telepon', 'telp', 'no hp', 'hp', 'phone', 'pic phone', 'pic_phone'],
    ];

    /**
     * @param  list<list<string>>  $rows
     * @return array{rows: list<array<string, mixed>>, summary: array<string, int>}
     */
    public function preview(array $rows): array
    {
        $rows = array_values(array_filter($rows, fn ($r) => collect($r)->contains(fn ($v) => trim((string) $v) !== '')));
        if ($rows === []) {
            throw new InvalidArgumentException('Berkas kosong.');
        }

        $map = $this->mapHeader($rows[0]);
        if (! isset($map['name'])) {
            throw new InvalidArgumentException('Kolom "Nama Instansi" tidak ditemukan di baris pertama. Pakai template yang disediakan.');
        }

        $existing = Institution::query()->get()->keyBy('name_key');
        $seen = [];
        $result = [];

        foreach (array_slice($rows, 1) as $i => $cells) {
            $line = $i + 2;
            $data = [];
            foreach ($map as $field => $col) {
                $data[$field] = trim((string) ($cells[$col] ?? ''));
            }
            $data += ['pic_name' => '', 'pic_email' => '', 'pic_phone' => ''];

            $key = Institution::keyFor($data['name']);
            [$status, $message] = $this->judge($data, $key, $seen, $existing);
            $seen[$key] = true;

            $result[] = ['line' => $line, 'key' => $key, 'status' => $status, 'message' => $message] + $data;
        }

        $summary = array_fill_keys([self::STATUS_NEW, self::STATUS_UPDATE, self::STATUS_SAME, self::STATUS_DUPLICATE, self::STATUS_ERROR], 0);
        foreach ($result as $r) {
            $summary[$r['status']]++;
        }

        return ['rows' => $result, 'summary' => $summary];
    }

    /**
     * Simpan baris yang berstatus baru atau perlu diperbarui. Kolom kosong tidak menimpa data lama.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array{created: int, updated: int}
     */
    public function commit(array $rows): array
    {
        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($rows, &$created, &$updated) {
            foreach ($rows as $r) {
                if (! in_array($r['status'], [self::STATUS_NEW, self::STATUS_UPDATE], true)) {
                    continue;
                }

                $contact = array_filter([
                    'pic_name' => $r['pic_name'],
                    'pic_email' => $r['pic_email'],
                    'pic_phone' => $r['pic_phone'],
                ], fn ($v) => $v !== '');

                $institution = Institution::firstOrNew(['name_key' => $r['key']]);
                $isNew = ! $institution->exists;
                if ($isNew) {
                    $institution->name = $r['name'];
                }
                $institution->fill($contact)->save();

                $isNew ? $created++ : $updated++;
            }
        });

        return ['created' => $created, 'updated' => $updated];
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

    /**
     * @param  array<string, string>  $data
     * @param  array<string, bool>  $seen
     * @param  Collection<string, Institution>  $existing
     * @return array{0: string, 1: string}
     */
    private function judge(array $data, string $key, array $seen, Collection $existing): array
    {
        if ($data['name'] === '' || $key === '') {
            return [self::STATUS_ERROR, 'Nama instansi kosong.'];
        }
        if (mb_strlen($data['name']) > 150) {
            return [self::STATUS_ERROR, 'Nama instansi lebih dari 150 karakter.'];
        }
        if ($data['pic_email'] !== '' && ! filter_var($data['pic_email'], FILTER_VALIDATE_EMAIL)) {
            return [self::STATUS_ERROR, 'Format email tidak valid.'];
        }
        if (mb_strlen($data['pic_name']) > 100 || mb_strlen($data['pic_phone']) > 30 || mb_strlen($data['pic_email']) > 150) {
            return [self::STATUS_ERROR, 'Ada kolom yang terlalu panjang.'];
        }
        if (isset($seen[$key])) {
            return [self::STATUS_DUPLICATE, 'Nama sama dengan baris sebelumnya, dilewati.'];
        }

        $found = $existing->get($key);
        if (! $found) {
            return [self::STATUS_NEW, 'Instansi baru, akan diberi ID baru.'];
        }

        $changes = collect(['pic_name', 'pic_email', 'pic_phone'])
            ->filter(fn ($f) => $data[$f] !== '' && $data[$f] !== (string) $found->{$f});

        return $changes->isEmpty()
            ? [self::STATUS_SAME, 'Sudah ada (ID '.$found->id.'), tidak ada perubahan.']
            : [self::STATUS_UPDATE, 'Sudah ada (ID '.$found->id.'), data PIC diperbarui.'];
    }
}
