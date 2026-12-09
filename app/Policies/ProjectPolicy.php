<?php

namespace App\Policies;

use App\Enums\Module;
use App\Enums\PermissionAction;
use App\Enums\ProjectRole;
use App\Models\Project;
use App\Models\User;

/**
 * Combines the role permission table (what a user may do in the system) with the
 * user's role inside the project (owner, member, viewer) and the project's visibility.
 *
 * Private projects are seen only by their members — no system role overrides that.
 */
class ProjectPolicy
{
    /**
     * A deactivated user can do nothing, even on a page they still have open.
     */
    public function before(User $user): ?bool
    {
        return $user->is_active ? null : false;
    }

    public function view(User $user, Project $project): bool
    {
        if ($project->roleFor($user) !== null) {
            return true;
        }

        return $project->isPublic() && $user->hasPermission(Module::Projects, PermissionAction::View);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Module::Projects, PermissionAction::Create);
    }

    /**
     * Edit project settings, sections and members.
     */
    public function update(User $user, Project $project): bool
    {
        if ($project->roleFor($user) === ProjectRole::Owner) {
            return true;
        }

        return $project->isPublic() && $user->hasPermission(Module::Projects, PermissionAction::Update);
    }

    public function delete(User $user, Project $project): bool
    {
        if ($project->roleFor($user) === ProjectRole::Owner) {
            return true;
        }

        return $project->isPublic() && $user->hasPermission(Module::Projects, PermissionAction::Delete);
    }

    public function createTasks(User $user, Project $project): bool
    {
        return $this->canWorkOnTasks($user, $project, PermissionAction::Create);
    }

    public function updateTasks(User $user, Project $project): bool
    {
        return $this->canWorkOnTasks($user, $project, PermissionAction::Update);
    }

    public function deleteTasks(User $user, Project $project): bool
    {
        return $this->canWorkOnTasks($user, $project, PermissionAction::Delete);
    }

    /**
     * Who may move a task to "done" when the project requires review.
     */
    public function approveTasks(User $user, Project $project): bool
    {
        if (! $project->review_required) {
            return $this->updateTasks($user, $project);
        }

        return $this->update($user, $project);
    }

    private function canWorkOnTasks(User $user, Project $project, PermissionAction $action): bool
    {
        if ($this->update($user, $project)) {
            return true;
        }

        $projectRole = $project->roleFor($user);

        return $projectRole !== null
            && $projectRole->canEditTasks()
            && $user->hasPermission(Module::Tasks, $action);
    }
}
