<x-app-layout>
    <div class="mb-6 flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">{{ __('To Do List') }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Daily checklist and follow-up reminders.') }}</p>
        </div>
        <x-back-button :href="route('inside-sales.dashboard')" :label="__('Back')" />
    </div>

    <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach([
            ['label' => __('Pending'), 'value' => $counts['pending'], 'style' => 'text-slate-700 dark:text-slate-200'],
            ['label' => __('Due Today'), 'value' => $counts['today'], 'style' => 'text-amber-700 dark:text-amber-300'],
            ['label' => __('Overdue'), 'value' => $counts['overdue'], 'style' => 'text-red-600 dark:text-red-400'],
            ['label' => __('Completed'), 'value' => $counts['done'], 'style' => 'text-emerald-700 dark:text-emerald-300'],
        ] as $card)
            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $card['label'] }}</p>
                <p class="mt-1 text-2xl font-extrabold tabular-nums {{ $card['style'] }}">{{ number_format($card['value']) }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
        <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
            <h2 class="mb-4 font-semibold text-slate-700 dark:text-slate-200">{{ __('Add Task') }}</h2>
            <form action="{{ route('inside-sales.todos.store') }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label for="todo-title" class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Task') }}</label>
                    <input id="todo-title" type="text" name="title" value="{{ old('title') }}" required maxlength="255"
                           placeholder="{{ __('e.g. Follow up quotation to customer') }}"
                           class="h-10 w-full rounded-xl border border-slate-300 px-3 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/40 dark:text-slate-100">
                    <x-input-error :messages="$errors->get('title')" class="mt-1" />
                </div>
                <div>
                    <label for="todo-due" class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Due date') }}</label>
                    <input id="todo-due" type="date" name="due_date" value="{{ old('due_date', today()->toDateString()) }}"
                           class="h-10 w-full rounded-xl border border-slate-300 px-3 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/40 dark:text-slate-100">
                </div>
                <div>
                    <label for="todo-notes" class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Notes') }}</label>
                    <textarea id="todo-notes" name="notes" rows="3" maxlength="1000"
                              class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/40 dark:text-slate-100">{{ old('notes') }}</textarea>
                </div>
                <x-primary-button type="submit">{{ __('Add Task') }}</x-primary-button>
            </form>
        </div>

        <div class="space-y-5 xl:col-span-2">
            <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-700/60">
                    <h2 class="font-semibold text-slate-700 dark:text-slate-200">{{ __('Pending Tasks') }}</h2>
                    <span class="text-xs text-slate-400">{{ $counts['pending'] }} {{ __('task(s)') }}</span>
                </div>

                @if($pending->isEmpty())
                    <div class="px-5 py-10 text-center">
                        <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('All clear.') }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('No pending tasks right now.') }}</p>
                    </div>
                @else
                    <ul class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        @foreach($pending as $todo)
                            <li class="flex items-start gap-3 px-5 py-3 transition-colors hover:bg-slate-50/90 dark:hover:bg-slate-700/35">
                                <form action="{{ route('inside-sales.todos.toggle', $todo) }}" method="POST" class="pt-0.5">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="flex h-5 w-5 items-center justify-center rounded-md border border-slate-300 text-transparent transition-colors hover:border-emerald-500 hover:text-emerald-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-400/50 dark:border-slate-600" title="{{ __('Mark as done') }}" aria-label="{{ __('Mark as done') }}">
                                        <x-icon name="check-circle" class="h-3.5 w-3.5" />
                                    </button>
                                </form>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ $todo->title }}</p>
                                    @if($todo->notes)
                                        <p class="mt-0.5 line-clamp-2 text-xs text-slate-500 dark:text-slate-400">{{ $todo->notes }}</p>
                                    @endif
                                    <p class="mt-1 text-xs {{ $todo->isOverdue() ? 'font-semibold text-red-500' : ($todo->isDueToday() ? 'font-semibold text-amber-600 dark:text-amber-400' : 'text-slate-400') }}">
                                        @if($todo->isOverdue())
                                            {{ __('Overdue') }} · {{ $todo->due_date->format('d M Y') }}
                                        @elseif($todo->isDueToday())
                                            {{ __('Today') }}
                                        @elseif($todo->due_date)
                                            {{ $todo->due_date->format('d M Y') }}
                                        @else
                                            {{ __('No due date') }}
                                        @endif
                                    </p>
                                </div>
                                <form action="{{ route('inside-sales.todos.destroy', $todo) }}" method="POST"
                                      data-confirm="{{ __('This task will be removed from your list.') }}"
                                      data-confirm-title="{{ __('Delete this task?') }}"
                                      data-confirm-tone="danger"
                                      data-confirm-label="{{ __('Yes, delete') }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-icon-button icon="delete" type="submit" title="{{ __('Delete') }}" />
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-700/60">
                    <h2 class="font-semibold text-slate-700 dark:text-slate-200">{{ __('Completed') }}</h2>
                    <span class="text-xs text-slate-400">{{ $counts['done'] }} {{ __('task(s)') }}</span>
                </div>

                @if($completed->isEmpty())
                    <div class="px-5 py-8 text-center text-sm text-slate-500 dark:text-slate-400">{{ __('No completed tasks yet.') }}</div>
                @else
                    <ul class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        @foreach($completed as $todo)
                            <li class="flex items-start gap-3 px-5 py-3">
                                <form action="{{ route('inside-sales.todos.toggle', $todo) }}" method="POST" class="pt-0.5">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="flex h-5 w-5 items-center justify-center rounded-md border border-emerald-500 bg-emerald-500 text-white transition-colors hover:bg-emerald-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-400/50" title="{{ __('Reopen task') }}" aria-label="{{ __('Reopen task') }}">
                                        <x-icon name="check-circle" class="h-3.5 w-3.5" />
                                    </button>
                                </form>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-slate-500 line-through dark:text-slate-400">{{ $todo->title }}</p>
                                    <p class="mt-0.5 text-xs text-slate-400">{{ $todo->completed_at?->format('d M Y H:i') ?? '-' }}</p>
                                </div>
                                <form action="{{ route('inside-sales.todos.destroy', $todo) }}" method="POST"
                                      data-confirm="{{ __('This task will be removed from your list.') }}"
                                      data-confirm-title="{{ __('Delete this task?') }}"
                                      data-confirm-tone="danger"
                                      data-confirm-label="{{ __('Yes, delete') }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-icon-button icon="delete" type="submit" title="{{ __('Delete') }}" />
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
