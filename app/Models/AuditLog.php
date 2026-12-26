<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    /** $actor null means the system (for example an artisan command). */
    public static function record(?Staff $actor, string $action, string $kind = '', string $label = '', string $detail = '', int|string $itemId = ''): self
    {
        return self::create([
            'staff_id' => $actor?->id,
            'staff_name' => $actor?->name ?? 'System',
            'role' => $actor?->role ?? '',
            'action' => $action,
            'kind' => $kind,
            'item_id' => (string) $itemId,
            'label' => Str::limit($label, 180),
            'detail' => $detail,
            'ip' => app()->runningInConsole() && ! app()->runningUnitTests() ? null : request()->ip(),
        ]);
    }

    public function toClient(): array
    {
        return [
            'id' => $this->id,
            'at' => $this->created_at->toIso8601String(),
            'by' => $this->staff_name,
            'role' => $this->role,
            'action' => $this->action,
            'kind' => $this->kind,
            'itemId' => $this->item_id,
            'label' => $this->label,
            'detail' => (string) $this->detail,
        ];
    }
}
