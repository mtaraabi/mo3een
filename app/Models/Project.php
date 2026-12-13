<?php

namespace App\Models;

use App\Enums\Color;
use App\Enums\Module;
use App\Enums\PermissionAction;
use App\Enums\ProjectRole;
use App\Enums\ProjectVisibility;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'description', 'color', 'visibility', 'default_view', 'review_required', 'owner_id', 'archived_at'])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    /**
     * Ready-made section sets offered when a project is created.
     *
     * @var array<string, array{label: string, sections: array<int, string>}>
     */
    public const TEMPLATES = [
        'phases' => ['label' => 'مشروع تطوير', 'sections' => ['تخطيط', 'تصميم', 'تطوير', 'اختبار', 'صيانة']],
        'operations' => ['label' => 'تشغيل وتحسين', 'sections' => ['لوحة الإدارة', 'واجهة المستخدم']],
        'empty' => ['label' => 'فاضي', 'sections' => ['عام']],
    ];

    protected static function booted(): void
    {
        // Tasks and their attachment rows go through the database cascade; remove the files too.
        static::deleting(function (Project $project): void {
            $project->attachments()->pluck('disk')->push(config('attachments.disk'))->unique()
                ->each(fn (string $disk) => Storage::disk($disk)->deleteDirectory('attachments/'.$project->id));
        });
    }

    protected function casts(): array
    {
        return [
            'color' => Color::class,
            'visibility' => ProjectVisibility::class,
            'review_required' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot(['role', 'view'])->withTimestamps();
    }

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class)->orderBy('position');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function attachments(): HasManyThrough
    {
        return $this->hasManyThrough(Attachment::class, Task::class);
    }

    public function meetings(): HasMany
    {
        return $this->hasMany(Meeting::class)->latest('held_on');
    }

    /**
     * Private projects are visible to their members only. Public ones to members and anyone allowed to view projects.
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $canViewPublic = $user->hasPermission(Module::Projects, PermissionAction::View);

        $query->where(function (Builder $query) use ($user, $canViewPublic): void {
            $query->whereHas('members', fn (Builder $members) => $members->whereKey($user->id));

            if ($canViewPublic) {
                $query->orWhere('visibility', ProjectVisibility::Public);
            }
        });
    }

    public function roleFor(User $user): ?ProjectRole
    {
        $member = $this->relationLoaded('members')
            ? $this->members->firstWhere('id', $user->id)
            : $this->members()->whereKey($user->id)->first();

        return $member ? ProjectRole::from($member->pivot->role) : null;
    }

    public function isPublic(): bool
    {
        return $this->visibility === ProjectVisibility::Public;
    }

    /**
     * Create the starting sections from one of the templates.
     */
    public function applyTemplate(string $template): void
    {
        $names = self::TEMPLATES[$template]['sections'] ?? self::TEMPLATES['empty']['sections'];
        $colors = [Color::Violet, Color::Teal, Color::Orange, Color::Sky, Color::Pink];

        foreach ($names as $index => $name) {
            $this->sections()->create([
                'name' => $name,
                'color' => $colors[$index % count($colors)],
                'position' => $index,
            ]);
        }
    }
}
