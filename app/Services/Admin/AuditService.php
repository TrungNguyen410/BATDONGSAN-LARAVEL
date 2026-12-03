<?php

namespace App\Services\Admin;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Services\Property\PageRequest;
use Illuminate\Pagination\LengthAwarePaginator;

/** Port of admin/AuditService. Only the four admin actions write here; broker actions are not audited. */
class AuditService
{
    public function record(
        string $actorId,
        AuditAction $action,
        string $entityName,
        ?string $entityId,
        ?string $targetLabel,
        ?string $detail,
    ): AuditLog {
        return AuditLog::create([
            'actor_id' => $actorId,
            'action' => $action,
            'entity_name' => $entityName,
            'entity_id' => $entityId,
            'target_label' => $targetLabel,
            'detail' => $detail,
        ]);
    }

    /** Newest first (timestamp desc), 50 per page by default. */
    public function list(PageRequest $page): LengthAwarePaginator
    {
        $query = AuditLog::with('actor')->orderByDesc('timestamp');
        $total = (clone $query)->count();
        $items = $query->offset($page->page * $page->size)->limit($page->size)->get();

        return new LengthAwarePaginator($items, $total, $page->size, $page->page + 1);
    }
}
