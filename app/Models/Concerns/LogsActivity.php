<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Mencatat jejak aktivitas (create/update/delete/restore/force delete) ke
 * tabel audit_logs. Dipakai pada model kunci yang punya alur approval dan
 * soft delete agar perubahan bisa dilacak per record.
 */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(fn (Model $model) => $model->writeAuditLog('created'));
        static::updated(fn (Model $model) => $model->writeAuditLog('updated'));
        static::deleted(fn (Model $model) => $model->writeAuditLog('deleted'));
        static::restored(fn (Model $model) => $model->writeAuditLog('restored'));
        static::forceDeleted(fn (Model $model) => $model->writeAuditLog('force_deleted'));
    }

    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    protected function writeAuditLog(string $event): void
    {
        if (! config('audit.enabled', true)) {
            return;
        }

        $hidden = array_unique(array_merge(
            $this->getHidden(),
            ['password', 'remember_token'],
        ));

        $old = [];
        $new = [];
        $changed = [];

        if ($event === 'updated') {
            $changed = array_values(array_diff(
                array_keys($this->getChanges()),
                ['updated_at'],
            ));

            if ($changed === []) {
                return;
            }

            $original = $this->getOriginal();

            foreach ($changed as $key) {
                $old[$key] = $original[$key] ?? null;
                $new[$key] = $this->getAttribute($key);
            }
        } elseif ($event === 'created') {
            $new = $this->getAttributes();
            $changed = array_keys($new);
        } else {
            $old = $this->getAttributes();
            $changed = array_keys($old);
        }

        $old = array_diff_key($old, array_flip($hidden));
        $new = array_diff_key($new, array_flip($hidden));
        $changed = array_values(array_diff($changed, $hidden));

        $user = auth()->user();

        AuditLog::create([
            'auditable_type' => $this->getMorphClass(),
            'auditable_id' => $this->getKey(),
            'event' => $event,
            'user_id' => $user?->getKey(),
            'user_name' => $user?->name,
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
            'old_values' => $old === [] ? null : $old,
            'new_values' => $new === [] ? null : $new,
            'changed_fields' => $changed === [] ? null : $changed,
        ]);
    }
}
