<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    public const EVENTS = [
        'created' => 'Dibuat',
        'updated' => 'Diubah',
        'deleted' => 'Dihapus',
        'restored' => 'Dipulihkan',
        'force_deleted' => 'Dihapus permanen',
    ];

    protected $fillable = [
        'auditable_type',
        'auditable_id',
        'event',
        'user_id',
        'user_name',
        'ip_address',
        'old_values',
        'new_values',
        'changed_fields',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'changed_fields' => 'array',
        'created_at' => 'datetime',
    ];

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function eventLabel(): string
    {
        return self::EVENTS[$this->event] ?? $this->event;
    }

    /**
     * Baris diff siap tampil: field, nilai lama, nilai baru.
     *
     * @return array<int, array{field: string, old: string, new: string}>
     */
    public function diffRows(): array
    {
        $rows = [];

        $ignored = ['id', 'created_at', 'updated_at', 'deleted_at'];

        foreach (array_diff($this->changed_fields ?? [], $ignored) as $field) {
            $rows[] = [
                'field' => (string) $field,
                'old' => $this->formatValue($this->old_values[$field] ?? null),
                'new' => $this->formatValue($this->new_values[$field] ?? null),
            ];
        }

        return $rows;
    }

    protected function formatValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_array($value) || is_object($value)) {
            return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return (string) $value;
    }
}
