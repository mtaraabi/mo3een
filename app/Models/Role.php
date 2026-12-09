<?php

namespace App\Models;

use App\Enums\Module;
use App\Enums\PermissionAction;
use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description', 'is_super'])]
class Role extends Model
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_super' => 'boolean',
        ];
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(RolePermission::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function allows(Module $module, PermissionAction $action): bool
    {
        return $this->is_super || $this->permissions
            ->contains(fn (RolePermission $permission): bool => $permission->module === $module && $permission->action === $action);
    }

    /**
     * Replace this role's permissions with the given "module.action" keys.
     *
     * @param  array<int, string>  $keys
     */
    public function syncPermissions(array $keys): void
    {
        $this->permissions()->delete();

        foreach ($keys as $key) {
            [$module, $action] = explode('.', $key);

            if (Module::tryFrom($module) && PermissionAction::tryFrom($action)) {
                $this->permissions()->create(['module' => $module, 'action' => $action]);
            }
        }

        $this->unsetRelation('permissions');
    }
}
