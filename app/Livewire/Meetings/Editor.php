<?php

namespace App\Livewire\Meetings;

use App\Enums\Module;
use App\Enums\PermissionAction;
use App\Enums\TaskStatus;
use App\Models\Meeting;
use App\Models\User;
use App\Support\MeetingParser;
use App\Support\TaskWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Meeting mode: write items line by line, see them turn into tasks, then finish to create them.
 * After finishing, the same page shows the minutes.
 */
class Editor extends Component
{
    public Meeting $meeting;

    public string $rawNotes = '';

    public function mount(Meeting $meeting): void
    {
        abort_unless(Auth::user()->hasPermission(Module::Meetings, PermissionAction::View), 403);
        $this->authorize('view', $meeting->project);

        $this->meeting = $meeting;
        $this->rawNotes = (string) $meeting->raw_notes;
    }

    #[Computed]
    public function canEdit(): bool
    {
        return ! $this->meeting->isFinished()
            && Auth::user()->hasPermission(Module::Meetings, PermissionAction::Create)
            && Auth::user()->can('createTasks', $this->meeting->project);
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function members(): Collection
    {
        return $this->meeting->project->members()->active()->orderBy('name')->get();
    }

    /**
     * @return array{tasks: array<int, array<string, mixed>>, notes: array<int, string>}
     */
    #[Computed]
    public function preview(): array
    {
        return $this->parser()->parse($this->rawNotes);
    }

    /**
     * The last finished meeting of the same project, to review at the start.
     */
    #[Computed]
    public function previousMeeting(): ?Meeting
    {
        return $this->meeting->project->meetings()
            ->whereNotNull('finished_at')
            ->whereKeyNot($this->meeting->id)
            ->where('held_on', '<=', $this->meeting->held_on)
            ->with('tasks')
            ->first();
    }

    #[On('task-updated')]
    public function refreshTasks(): void
    {
        $this->meeting->unsetRelation('tasks');
    }

    public function updatedRawNotes(): void
    {
        abort_unless($this->canEdit, 403);

        $this->meeting->update(['raw_notes' => mb_substr($this->rawNotes, 0, 20000)]);
    }

    public function toggleAttendee(int $userId): void
    {
        abort_unless($this->canEdit, 403);
        abort_unless($this->members->contains('id', $userId), 422);

        $this->meeting->attendees()->toggle($userId);
        $this->meeting->unsetRelation('attendees');
    }

    public function finish(): void
    {
        abort_unless($this->canEdit, 403);

        $preview = $this->preview;
        $tasks = array_filter($preview['tasks'], fn (array $task): bool => $task['title'] !== '');

        if ($tasks === [] && $preview['notes'] === []) {
            $this->dispatch('toast', message: 'اكتب بند واحد على الأقل');

            return;
        }

        $workflow = new TaskWorkflow(Auth::user());
        $project = $this->meeting->project;

        DB::transaction(function () use ($tasks, $preview, $workflow, $project): void {
            foreach ($tasks as $item) {
                $section = $item['section_id'] ? $project->sections()->find($item['section_id']) : null;

                $workflow->create(
                    project: $project,
                    title: mb_substr($item['title'], 0, 255),
                    section: $section,
                    status: TaskStatus::New,
                    assigneeIds: $item['assignee_ids'],
                    dueDate: $item['due_date'],
                    meetingId: $this->meeting->id,
                );
            }

            $this->meeting->update([
                'raw_notes' => $this->rawNotes,
                'notes' => implode("\n", $preview['notes']),
                'finished_at' => now(),
            ]);
        });

        $this->dispatch('toast', message: 'تم إنشاء '.count($tasks).' مهمة وإرسال الإشعارات');
        unset($this->canEdit);
        $this->meeting->refresh();
    }

    public function deleteDraft(): void
    {
        abort_unless($this->canEdit, 403);

        $this->meeting->delete();
        $this->redirectRoute('meetings.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.meetings.editor')->title($this->meeting->title);
    }

    private function parser(): MeetingParser
    {
        return new MeetingParser(
            users: $this->members->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name, 'handle' => $user->mentionHandle()]),
            sections: $this->meeting->project->sections->map(fn ($section): array => ['id' => $section->id, 'name' => $section->name]),
        );
    }
}
