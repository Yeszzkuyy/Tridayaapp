<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-content-primary">
            {{ __('Support Technicians') }} — {{ $project->project_name }}
        </h2>
    </x-slot>

    <div class="mx-auto max-w-3xl px-4 py-8">
        <form method="POST" action="{{ route('project-supports.store', $project) }}"
              class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-700 dark:bg-slate-800">
            @csrf
            <x-input-label value="{{ __('Engineer') }}" />
            <x-glide-select name="user_id" size="field" :label="__('Engineer')" :placeholder="__('-- Select Technician --')"
                :options="$engineers->pluck('name', 'id')" :value="old('user_id')"
                :error="$errors->first('user_id')" searchable required />

            <div class="flex items-center gap-3">
                <x-primary-button>{{ __('Add') }}</x-primary-button>
                <x-secondary-button as="a" :href="route('projects.show', $project)">{{ __('Cancel') }}</x-secondary-button>
            </div>
        </form>
    </div>
</x-app-layout>
