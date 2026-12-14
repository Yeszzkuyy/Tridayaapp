<x-app-layout>
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-slate-800">{{ __('Edit Task') }}</h1>
            <p class="text-slate-500 mt-1">{{ $task->lead?->customer?->name ?? '-' }}</p>
        </div>
        <x-back-button :href="route('lead-tasks.show', $task)" />
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-600 p-6">
        <form action="{{ route('lead-tasks.update', $task) }}" method="POST" class="space-y-6">
            @csrf @method('PUT')

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">{{ __('Request Type') }}</label>
                <p class="inline-flex items-center rounded-full border border-slate-200 px-3 py-1 text-xs font-semibold text-slate-600 dark:border-slate-600 dark:text-slate-300">
                    {{ $task->requestTypeBadge() }}
                </p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('The request type cannot be changed after it is sent.') }}</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">{{ __('Task Title') }} <span class="text-red-500">*</span></label>
                <input type="text" name="title" required value="{{ old('title', $task->title) }}"
                       class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">{{ __('Description') }}</label>
                <textarea name="description" rows="4"
                          class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">{{ old('description', $task->description) }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">{{ __('Opportunity Type') }}</label>
                <x-glide-select name="opportunity_type" size="field"
                    :options="collect(\App\Models\LeadTask::OPPORTUNITY_TYPES)->map(fn ($type) => ['value' => $type, 'label' => \App\Models\LeadTask::opportunityTypeLabel($type)])->all()"
                    :value="old('opportunity_type', $task->opportunity_type ?: ($task->lead?->opportunity_type ?? 'project'))" />
                @error('opportunity_type') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">{{ __('Assign to Inside Sales') }} <span class="text-red-500">*</span></label>
                    <select name="assigned_to" required
                            class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                        @foreach($insideSales as $user)
                            <option value="{{ $user->id }}" @selected(old('assigned_to', $task->assigned_to) == $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Selected user will see this request in the Inside Sales menu.') }}</p>
                    @error('assigned_to') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">{{ __('Due Date') }}</label>
                    <x-datepicker name="due_date" value="{{ old('due_date', $task->due_date?->format('Y-m-d')) }}"></x-datepicker>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">{{ __('Priority') }}</label>
                    <select name="priority"
                            class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                        <option value="">{{ __('-- Normal --') }}</option>
                        @foreach(\App\Models\LeadTask::PRIORITIES as $priority)
                            <option value="{{ $priority }}" @selected(old('priority', $task->priority) === $priority)>{{ ucfirst($priority) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">{{ __('Status') }} <span class="text-red-500">*</span></label>
                <select name="status" required
                        class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                    @foreach(array_filter(\App\Models\LeadTask::STATUSES, fn ($status) => $status !== 'cancelled' || old('status', $task->status) === 'cancelled') as $status)
                        <option value="{{ $status }}" @selected(old('status', $task->status) === $status)>
                            {{ \App\Models\LeadTask::statusLabel($status) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit"
                        class="group relative overflow-hidden px-6 py-2.5 rounded-xl bg-accent-600 hover:bg-accent-700 text-white text-sm font-medium transition-all duration-300 hover:shadow-xl hover:shadow-accent-500/50 hover:brightness-110 active:scale-95">
                    {{ __('Save') }}
                    <span class="pointer-events-none absolute inset-0 -translate-x-full -skew-x-12 bg-gradient-to-r from-transparent via-white/60 to-transparent transition-transform duration-700 ease-out group-hover:translate-x-full" aria-hidden="true"></span>
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
