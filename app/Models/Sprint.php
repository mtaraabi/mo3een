<?php

namespace App\Models;

use App\Enums\SprintStatus;
use App\Enums\TaskStatus;
use Carbon\CarbonInterface;
use Database\Factories\SprintFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A company-wide sprint: a date range with tasks pulled from any project.
 * One sprint is active at a time; others are planned or closed.
 */
#[Fillable(['name', 'goal', 'starts_on', 'ends_on', 'status', 'created_by', 'summary', 'started_at', 'closed_at'])]
class Sprint extends Model
{
    /** @use HasFactory<SprintFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'status' => SprintStatus::class,
            'summary' => 'array',
            'started_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Planned or active: sprints that can still receive tasks.
     */
    public function scopeOpen(Builder $query): void
    {
        $query->where('status', '!=', SprintStatus::Closed);
    }

    public static function active(): ?self
    {
        return static::where('status', SprintStatus::Active)->first();
    }

    public function isOpen(): bool
    {
        return $this->status !== SprintStatus::Closed;
    }

    public function isActive(): bool
    {
        return $this->status === SprintStatus::Active;
    }

    public function covers(CarbonInterface $date): bool
    {
        return $date->betweenIncluded($this->starts_on, $this->ends_on);
    }

    /**
     * Days left until the end, counting today. Zero once the end date has passed.
     */
    public function daysLeft(): int
    {
        return max(0, (int) today()->diffInDays($this->ends_on, false) + 1);
    }

    /**
     * "باقي 5 يوم", "آخر يوم" or "انتهت الفترة" for the header of an active sprint.
     */
    public function timeLeftLabel(): string
    {
        if ($this->ends_on->isBefore(today())) {
            return 'انتهت الفترة من '.(int) $this->ends_on->diffInDays(today()).' يوم';
        }

        if ($this->starts_on->isAfter(today())) {
            return 'يبدأ بعد '.(int) today()->diffInDays($this->starts_on).' يوم';
        }

        return $this->daysLeft() === 1 ? 'آخر يوم' : 'باقي '.$this->daysLeft().' يوم';
    }

    /**
     * "1 – 31 يناير 2027" style range.
     */
    public function rangeLabel(): string
    {
        $start = $this->starts_on;
        $end = $this->ends_on;

        return match (true) {
            $start->year !== $end->year => $start->translatedFormat('j F Y').' – '.$end->translatedFormat('j F Y'),
            $start->month !== $end->month => $start->translatedFormat('j F').' – '.$end->translatedFormat('j F Y'),
            default => $start->format('j').' – '.$end->translatedFormat('j F Y'),
        };
    }

    /**
     * Done and total task counts, from loaded counts when available.
     *
     * @return array{done: int, total: int}
     */
    public function progress(): array
    {
        $total = $this->tasks_count ?? $this->tasks()->count();
        $done = $this->done_tasks_count ?? $this->tasks()->where('status', TaskStatus::Done)->count();

        return ['done' => (int) $done, 'total' => (int) $total];
    }
}
