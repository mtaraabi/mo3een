<?php

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'project_id', 'section_id', 'meeting_id', 'sprint_id', 'created_by', 'title', 'description', 'status', 'priority',
    'due_date', 'section_position', 'status_position', 'completed_at',
])]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        // Rows go with the task through the database cascade; the files have to be removed here.
        static::deleting(function (Task $task): void {
            $task->attachments()->get()->each->delete();
        });
    }

    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'priority' => TaskPriority::class,
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class);
    }

    public function sprint(): BelongsTo
    {
        return $this->belongsTo(Sprint::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('is_owner')->withTimestamps()->orderByPivot('is_owner', 'desc');
    }

    public function subtasks(): HasMany
    {
        return $this->hasMany(Subtask::class)->orderBy('position');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->latest();
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class)->oldest();
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class)->latest();
    }

    public function scopeAssignedTo(Builder $query, User $user): void
    {
        $query->whereHas('assignees', fn (Builder $assignees) => $assignees->whereKey($user->id));
    }

    /**
     * Only tasks in active (not archived) projects the user can still see.
     */
    public function scopeInActiveProjectsVisibleTo(Builder $query, User $user): void
    {
        $query->whereHas('project', fn (Builder $projects) => $projects->visibleTo($user)->whereNull('archived_at'));
    }

    public function scopeOpen(Builder $query): void
    {
        $query->where('status', '!=', TaskStatus::Done);
    }

    public function isDone(): bool
    {
        return $this->status === TaskStatus::Done;
    }

    /**
     * A short fingerprint of everything a list row shows. The List view uses it in the row's
     * wire:key, so a row is drawn again only when one of these changes.
     */
    public function rowSignature(): string
    {
        return hash('xxh3', json_encode([
            $this->title,
            $this->status,
            $this->priority,
            $this->due_date?->toDateString(),
            $this->section_id,
            $this->sprint_id,
            $this->sprint?->status,
            $this->assignees->modelKeys(),
            $this->subtasks_count,
            $this->done_subtasks_count,
            $this->attachments_count,
            $this->comments_count,
            today()->toDateString(),
        ]));
    }

    public function isOverdue(): bool
    {
        return ! $this->isDone() && $this->due_date !== null && $this->due_date->isBefore(today());
    }

    /**
     * The main responsible assignee (marked with a star), or the first assignee.
     */
    public function responsible(): ?User
    {
        return $this->assignees->firstWhere('pivot.is_owner', true) ?? $this->assignees->first();
    }

    /**
     * Change the status and keep completed_at in step. Saves the task.
     */
    public function moveToStatus(TaskStatus $status): void
    {
        $this->status = $status;
        $this->completed_at = $status === TaskStatus::Done ? ($this->completed_at ?? now()) : null;
        $this->save();
    }

    /**
     * Assign users; the first one becomes the responsible owner unless one is given.
     *
     * @param  array<int, int>  $userIds
     */
    public function syncAssignees(array $userIds, ?int $ownerId = null): void
    {
        $userIds = array_values(array_unique(array_map('intval', $userIds)));
        $ownerId = in_array($ownerId, $userIds, true) ? $ownerId : ($userIds[0] ?? null);

        $this->assignees()->sync(
            collect($userIds)->mapWithKeys(fn (int $id): array => [$id => ['is_owner' => $id === $ownerId]])->all()
        );

        $this->unsetRelation('assignees');
    }

    public function logActivity(?User $user, string $description): void
    {
        $this->activities()->create([
            'user_id' => $user?->id,
            'description' => $description,
        ]);
    }

    /**
     * Human due-date label like "اليوم", "أمس" or "15 ديسمبر".
     */
    public function dueLabel(): ?string
    {
        if ($this->due_date === null) {
            return null;
        }

        $days = (int) today()->diffInDays($this->due_date, false);

        return match (true) {
            $days === 0 => 'اليوم',
            $days === 1 => 'بكرة',
            $days === -1 => 'أمس',
            $days > 1 && $days < 7 => $this->due_date->translatedFormat('l'),
            default => $this->due_date->translatedFormat('j F'),
        };
    }
}
