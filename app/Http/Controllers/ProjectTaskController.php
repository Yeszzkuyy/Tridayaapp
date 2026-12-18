<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use App\Rules\EngineerUser;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProjectTaskController extends Controller
{
    public function create(Project $project)
    {
        $this->authorize('update', $project);

        $engineers = User::role(User::TECHNICIAN_ROLES)->orderBy('name')->get(['id', 'name']);

        return view(
            'project_tasks.create',
            compact(
                'project',
                'engineers'
            )
        );
    }

    public function store(
        Request $request,
        Project $project
    )
    {
        $this->authorize('update', $project);

        // Form lama mengirim label tampilan, bukan status yang dipakai database.
        $request->merge(['status' => match ($request->input('status')) {
            'Pending' => 'Open',
            'In Progress' => 'Progress',
            default => $request->input('status'),
        }]);

        $validated = $request->validate([
            'assigned_to' => ['bail', 'nullable', 'integer', new EngineerUser('The selected user is not a technician.')],
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => ['required', Rule::in(array_keys(ProjectTask::STATUSES))],
            'start_date' => 'nullable|date_format:Y-m-d',
            'due_date' => [
                'nullable',
                'date_format:Y-m-d',
                ...($request->filled('start_date') ? ['after_or_equal:start_date'] : []),
            ],
        ]);

        $project->tasks()->create(
            $validated
        );

        return redirect()
            ->route(
                'projects.show',
                $project
            );
    }

    public function destroy(
        ProjectTask $projectTask
    )
    {
        $this->authorize('update', $projectTask->project);

        $project = $projectTask->project;

        $projectTask->delete();

        return redirect()
            ->route(
                'projects.show',
                $project
            );
    }
}
