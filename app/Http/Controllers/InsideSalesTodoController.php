<?php

namespace App\Http\Controllers;

use App\Models\InsideSalesTodo;
use Illuminate\Http\Request;

class InsideSalesTodoController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $pending = InsideSalesTodo::where('user_id', $user->id)
            ->pending()
            ->get();

        $completed = InsideSalesTodo::where('user_id', $user->id)
            ->where('is_done', true)
            ->latest('completed_at')
            ->limit(30)
            ->get();

        $counts = [
            'pending' => $pending->count(),
            'overdue' => $pending->filter->isOverdue()->count(),
            'today' => $pending->filter->isDueToday()->count(),
            'done' => InsideSalesTodo::where('user_id', $user->id)->where('is_done', true)->count(),
        ];

        return view('inside-sales.todos.index', compact('pending', 'completed', 'counts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'due_date' => ['nullable', 'date'],
        ]);

        InsideSalesTodo::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'notes' => $validated['notes'] ?? null,
            'due_date' => $validated['due_date'] ?? null,
        ]);

        return back()->with('success', __('Task added.'));
    }

    public function toggle(Request $request, InsideSalesTodo $todo)
    {
        $this->authorizeTodo($request, $todo);

        $done = ! $todo->is_done;

        $todo->update([
            'is_done' => $done,
            'completed_at' => $done ? now() : null,
        ]);

        return back()->with('success', $done ? __('Task marked as done.') : __('Task reopened.'));
    }

    public function destroy(Request $request, InsideSalesTodo $todo)
    {
        $this->authorizeTodo($request, $todo);

        $todo->delete();

        return back()->with('success', __('Task deleted.'));
    }

    private function authorizeTodo(Request $request, InsideSalesTodo $todo): void
    {
        abort_unless((int) $todo->user_id === (int) $request->user()->id, 403);
    }
}
