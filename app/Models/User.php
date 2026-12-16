<?php

namespace App\Models;

use App\Enums\Module;
use App\Enums\PermissionAction;
use App\Enums\Theme;
use App\Support\AvatarUploader;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable(['name', 'username', 'email', 'password', 'role_id', 'is_active', 'theme'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Permission keys ("module.action") for this request, cached after the first check.
     *
     * @var array<int, string>|null
     */
    protected ?array $permissionKeys = null;

    protected static function booted(): void
    {
        static::deleted(fn (User $user) => (new AvatarUploader)->deleteFile($user->avatar_path));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'theme' => Theme::class,
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class)->withPivot(['role', 'view'])->withTimestamps();
    }

    public function tasks(): BelongsToMany
    {
        return $this->belongsToMany(Task::class)->withPivot('is_owner')->withTimestamps();
    }

    public function isSuperAdmin(): bool
    {
        return (bool) $this->role?->is_super;
    }

    public function hasPermission(Module $module, PermissionAction $action): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        $this->permissionKeys ??= $this->role
            ? $this->role->permissions->map(fn (RolePermission $permission): string => $permission->key())->all()
            : [];

        return in_array($module->value.'.'.$action->value, $this->permissionKeys, true);
    }

    /**
     * Only active users can sign in and appear in assignee pickers.
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Two letters for the avatar, skipping the Arabic "ال" (محمد العرابي → مع).
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn (string $word): string => mb_substr(Str::startsWith($word, 'ال') && mb_strlen($word) > 3 ? mb_substr($word, 2) : $word, 0, 1))
            ->implode('');
    }

    /**
     * Public URL of the profile photo, or null to show the initials instead.
     */
    public function avatarUrl(): ?string
    {
        return $this->avatar_path
            ? Storage::disk(config('avatars.disk'))->url($this->avatar_path)
            : null;
    }

    /**
     * Tailwind classes for the avatar circle, stable per user.
     */
    public function avatarClasses(): string
    {
        $palette = [
            'bg-violet-100 dark:bg-violet-500/15 text-violet-800 dark:text-violet-300',
            'bg-teal-100 dark:bg-teal-500/15 text-teal-800 dark:text-teal-300',
            'bg-orange-100 dark:bg-orange-500/15 text-orange-800 dark:text-orange-300',
            'bg-pink-100 dark:bg-pink-500/15 text-pink-800 dark:text-pink-300',
            'bg-sky-100 dark:bg-sky-500/15 text-sky-800 dark:text-sky-300',
            'bg-emerald-100 dark:bg-emerald-500/15 text-emerald-800 dark:text-emerald-300',
            'bg-amber-100 dark:bg-amber-500/15 text-amber-800 dark:text-amber-300',
        ];

        return $palette[$this->id % count($palette)];
    }

    /**
     * The handle used for @mentions: the username, or the first name.
     */
    public function mentionHandle(): string
    {
        return $this->username ?: Str::of($this->name)->explode(' ')->first();
    }
}
