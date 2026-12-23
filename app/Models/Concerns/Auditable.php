<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;

/** Writes an immutable, timestamped audit record for every create / edit / status change / delete. */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn ($m) => AuditLog::record('created', $m, [], static::auditSafe($m, $m->getAttributes())));

        static::updated(function ($m) {
            $changes = $m->getChanges();
            unset($changes['updated_at']);
            if (! $changes) {
                return;
            }
            $old = array_intersect_key($m->getOriginal(), $changes);
            $event = array_key_exists('status', $changes) ? 'status_changed' : 'updated';
            AuditLog::record($event, $m, static::auditSafe($m, $old), static::auditSafe($m, $changes));
        });

        static::deleted(fn ($m) => AuditLog::record('deleted', $m, static::auditSafe($m, $m->getOriginal()), []));
    }

    /** Models can list attributes (passwords, tokens) that must never be copied into the audit trail. */
    protected static function auditSafe($model, array $values): array
    {
        return array_diff_key($values, array_flip($model->auditHidden ?? []));
    }

    public function auditLogs()
    {
        return $this->morphMany(AuditLog::class, 'auditable')->latest('id');
    }
}
