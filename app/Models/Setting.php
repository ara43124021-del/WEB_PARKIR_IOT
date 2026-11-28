<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'label',
        'group',
    ];

    /** Ambil nilai pengaturan berdasarkan key. */
    public static function nilai(string $key, mixed $default = null): mixed
    {
        $row = static::where('key', $key)->first();

        return $row ? $row->value : $default;
    }

    /** Simpan atau perbarui nilai pengaturan. */
    public static function simpan(string $key, mixed $value, ?string $label = null, string $group = 'umum'): self
    {
        return static::updateOrCreate(
            ['key' => $key],
            [
                'value' => (string) $value,
                'label' => $label ?? $key,
                'group' => $group,
            ]
        );
    }
}
