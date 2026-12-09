<?php

namespace App\Models;

use App\Enums\Module;
use App\Enums\PermissionAction;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['role_id', 'module', 'action'])]
class RolePermission extends Model
{
    protected function casts(): array
    {
        return [
            'module' => Module::class,
            'action' => PermissionAction::class,
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function key(): string
    {
        return $this->module->value.'.'.$this->action->value;
    }
}
