<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Institution extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'name_key', 'pic_name', 'pic_email', 'pic_phone'];

    /** ID instansi yang ditampilkan di tabel, misalnya INS-007. */
    public function code(): string
    {
        return self::codeFor($this->id);
    }

    public static function codeFor(int $id): string
    {
        return sprintf('INS-%03d', $id);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /**
     * Rapikan nama supaya "Dinas Kominfo", "dinas  kominfo " dan "DINAS KOMINFO." dianggap sama.
     */
    public static function keyFor(string $name): string
    {
        $clean = Str::lower(Str::ascii(trim($name)));
        $clean = preg_replace('/[^a-z0-9]+/', ' ', $clean) ?? '';

        return trim($clean);
    }
}
