<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class GeminiApiKey extends Model
{
    public const POOL_TEXT = 'text';
    public const POOL_VISUAL = 'visual';
    public const POOL_UNASSIGNED = 'unassigned';

    public const VALID_OPERATIONAL_POOLS = [
        self::POOL_TEXT,
        self::POOL_VISUAL,
    ];

    protected $fillable = [
        'key_name',
        'key_alias',
        'usage_pool',
        'api_key',
        'key_hash',
        'quota_exceeded',
        'quota_exceeded_at',
        'locked_until',
        'lock_token',
        'cooldown_until',
        'used_in_cycle',
        'last_used_at',
        'total_requests',
        'inspection_requests',
        'connection_test_requests',
        'is_active',
    ];

    /**
     * Sembunyikan secret key mentah dan hash internal dari serialisasi JSON / frontend.
     */
    protected $hidden = [
        'api_key',
        'key_hash',
    ];

    protected $appends = [
        'masked_key',
        'state',
    ];

    protected static function booted(): void
    {
        static::saving(function (GeminiApiKey $key) {
            if ($key->isDirty('api_key') && !empty($key->api_key)) {
                try {
                    $key->key_hash = hash('sha256', (string) $key->api_key);
                } catch (\Throwable) {}
            }
            if (empty($key->usage_pool)) {
                $key->usage_pool = self::POOL_TEXT;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'usage_pool' => 'string',
            'quota_exceeded' => 'boolean',
            'quota_exceeded_at' => 'datetime',
            'locked_until' => 'datetime',
            'cooldown_until' => 'datetime',
            'used_in_cycle' => 'boolean',
            'last_used_at' => 'datetime',
            'is_active' => 'boolean',
            'total_requests' => 'integer',
            'inspection_requests' => 'integer',
            'connection_test_requests' => 'integer',
        ];
    }

    /**
     * Buat alias berikutnya secara otomatis dengan format KEY_1, KEY_2, dst.
     * Mengisi slot integer terkecil yang belum terpakai (atau max + 1)
     * sehingga urutan alias selalu rapi dan berurutan.
     */
    public static function generateNextAlias(): string
    {
        $existingAliases = self::pluck('key_alias')->toArray();
        $usedNumbers = [];
        foreach ($existingAliases as $alias) {
            if (preg_match('/(?:KEY_)?(\d+)/i', $alias, $m)) {
                $usedNumbers[(int) $m[1]] = true;
            }
        }

        $next = 1;
        while (isset($usedNumbers[$next])) {
            $next++;
        }

        return "KEY_{$next}";
    }

    /**
     * Parse nomor urut dari key_alias untuk keperluan natural sorting (KEY_1, KEY_2, KEY_10).
     */
    public static function parseAliasNumber(?string $alias): int
    {
        if ($alias && preg_match('/(?:KEY_)?(\d+)/i', $alias, $m)) {
            return (int) $m[1];
        }
        return 999999;
    }

    /**
     * Susun ulang alias seluruh key di database agar selalu berurutan (KEY_1, KEY_2, KEY_3, dst.)
     * tanpa adanya celah/lubang (gap) setelah penambahan atau penghapusan data.
     */
    public static function resequenceAliases(): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () {
            $keys = self::all()
                ->filter(fn(GeminiApiKey $k) => !str_starts_with($k->key_alias, 'ENV_'))
                ->sortBy(fn(GeminiApiKey $k) => [
                    self::parseAliasNumber($k->key_alias),
                    $k->key_alias,
                    $k->id
                ])->values();

            $index = 1;
            $updates = [];

            foreach ($keys as $k) {
                $targetAlias = "KEY_{$index}";
                if ($k->key_alias !== $targetAlias) {
                    $updates[] = [
                        'id' => $k->id,
                        'target' => $targetAlias,
                    ];
                }
                $index++;
            }

            if (empty($updates)) {
                return;
            }

            // Tahap 1: Berikan alias sementara agar tidak terjadi duplicate key violation pada UNIQUE constraint
            foreach ($updates as $u) {
                \Illuminate\Support\Facades\DB::table('gemini_api_keys')
                    ->where('id', $u['id'])
                    ->update(['key_alias' => 'TEMP_RESEQ_' . $u['id']]);
            }

            // Tahap 2: Tetapkan alias final yang berurutan
            foreach ($updates as $u) {
                \Illuminate\Support\Facades\DB::table('gemini_api_keys')
                    ->where('id', $u['id'])
                    ->update(['key_alias' => $u['target']]);
            }
        });
    }

    /**
     * Scope untuk mengambil key yang aktif dan belum melampaui kuota.
     */
    public function scopeActiveAvailable(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where('quota_exceeded', false);
    }

    /**
     * Scope untuk menyaring key berdasarkan tujuan penggunaan (text, visual).
     * Menerapkan isolasi ketat (strict isolation): key teks hanya untuk teks, key visual hanya untuk visual.
     */
    public function scopeForPurpose(Builder $query, ?string $purpose = null): Builder
    {
        if ($purpose === self::POOL_TEXT) {
            return $query->where('usage_pool', self::POOL_TEXT);
        }
        if ($purpose === self::POOL_VISUAL) {
            return $query->where('usage_pool', self::POOL_VISUAL);
        }
        return $query;
    }

    /**
     * Cek apakah key mendukung tujuan penggunaan tertentu.
     */
    public function supportsPurpose(string $purpose): bool
    {
        return $this->usage_pool === $purpose;
    }

    /**
     * Accessor untuk key yang dimaskir untuk tampilan Admin UI yang aman.
     */
    public function getMaskedKeyAttribute(): string
    {
        try {
            $raw = $this->api_key;
            if (empty($raw)) {
                return '-';
            }
            $len = strlen($raw);
            if ($len <= 8) {
                return '****';
            }
            return substr($raw, 0, 6) . '...' . substr($raw, -4);
        } catch (\Throwable $e) {
            return '****';
        }
    }

    /**
     * Apakah key sedang dikunci untuk request aktif (BUSY)?
     */
    public function isBusy(): bool
    {
        return $this->is_active
            && !$this->quota_exceeded
            && $this->locked_until !== null
            && $this->locked_until->isFuture();
    }

    /**
     * Apakah key sedang dalam masa jeda (COOLDOWN) pasca 503 / transient error?
     */
    public function isCooldown(): bool
    {
        return $this->is_active
            && !$this->quota_exceeded
            && !$this->isBusy()
            && $this->cooldown_until !== null
            && $this->cooldown_until->isFuture();
    }

    /**
     * Apakah key siap dipilih untuk request baru (AVAILABLE)?
     */
    public function isAvailable(): bool
    {
        return $this->is_active
            && !$this->quota_exceeded
            && !$this->isBusy()
            && !$this->isCooldown();
    }

    /**
     * Accessor state machine status untuk Admin UI dan API.
     * Nilai: 'AVAILABLE' | 'BUSY' | 'COOLDOWN' | 'QUOTA_EXCEEDED' | 'DISABLED'
     */
    public function getStateAttribute(): string
    {
        if (!$this->is_active) {
            return 'DISABLED';
        }

        if ($this->quota_exceeded) {
            return 'QUOTA_EXCEEDED';
        }

        if ($this->isBusy()) {
            return 'BUSY';
        }

        if ($this->isCooldown()) {
            return 'COOLDOWN';
        }

        return 'AVAILABLE';
    }
}
