<?php

namespace App\Models;

use App\Enums\AuditAction;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Append-only: the Java deployment revoked UPDATE/DELETE on audit_logs from the runtime DB role (V20).
 * MySQL has no per-table runtime role here, so the model enforces the same guarantee.
 */
class AuditLog extends Model
{
    use HasUuids;

    public const CREATED_AT = 'timestamp';

    public const UPDATED_AT = null;

    /** The column keeps microseconds (see the migration). */
    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'actor_id',
        'action',
        'entity_name',
        'entity_id',
        'target_label',
        'detail',
        'old_value',
        'new_value',
    ];

    protected function casts(): array
    {
        return [
            'action' => AuditAction::class,
            'old_value' => 'array',
            'new_value' => 'array',
            'timestamp' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit log entries are append-only.'));
        static::deleting(fn () => throw new LogicException('Audit log entries are append-only.'));
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
