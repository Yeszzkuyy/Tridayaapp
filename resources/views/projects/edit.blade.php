
<x-app-layout>
<div class="px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-slate-800">{{ __('Edit Project') }}</h1>
            <p class="text-slate-500 mt-1">{{ __('Edit:') }} {{ $project->project_name }}</p>
        </div>
        <x-icon-button as="a" icon="back" href="{{ route('projects.show', $project) }}" title="{{ __('Back') }}" />
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 w-full">
        <form action="{{ route('projects.update', $project) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('Project Name') }}</label>
                    <input type="text" name="project_name" value="{{ old('project_name', $project->project_name) }}" class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('Customer') }}</label>
                    <select name="customer_id" class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" {{ $project->customer_id == $customer->id ? 'selected' : '' }}>{{ $customer->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('Jenis Pekerjaan') }}</label>
                    <select name="work_type_id" class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                        @foreach($workTypes as $workType)
                            <option value="{{ $workType->id }}" {{ $project->work_type_id == $workType->id ? 'selected' : '' }}>
                                {{ $workType->name }}@if(! $workType->isActive()) ({{ __('Inactive') }})@endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <x-work-type-select name="technical_field_id" :work-types="$technicalFields" :value="old('technical_field_id', $project->technical_field_id)" />

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('Workflow Requirements') }}</label>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        @foreach([
                            'requires_survey' => __('Survey'),
                            'requires_sizing' => __('Sizing'),
                            'requires_installation' => __('Installation / BAST'),
                            'requires_delivery' => __('Delivery'),
                        ] as $field => $label)
                            <label class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50 cursor-pointer">
                                <input type="hidden" name="{{ $field }}" value="0">
                                <input type="checkbox" name="{{ $field }}" value="1"
                                       class="rounded border-slate-300 text-accent-600 focus:ring-accent-500"
                                       @checked(old($field, $project->{$field}))>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    <p class="text-xs text-slate-400 mt-1">{{ __('Uncheck steps that are not needed. Progress only counts the checked steps.') }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('Account Manager') }}</label>
                    <select name="account_manager_id" class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                        <option value="">{{ __('Select') }}</option>
                        @foreach($accountManagers as $am)
                            <option value="{{ $am->id }}" {{ $project->account_manager_id == $am->id ? 'selected' : '' }}>{{ $am->name }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- PIC Engineer --}}
                @php
                    $selectedPicName = old('pic_engineer', $project->pic_engineer);
                    $selectedPicId = old(
                        'teknisi_user_id',
                        $project->teknisi_user_id ?? $technicians->firstWhere('name', $selectedPicName)?->id
                    );
                    $selectedSupport = collect((array) old('support_technicians', $project->support_technicians))
                        ->flatMap(fn ($v) => explode(',', (string) $v))
                        ->map(fn ($v) => trim($v))
                        ->filter()
                        ->unique()
                        ->values();
                    $selectedSupportIds = collect(old('support_user_ids', $project->supportUsers->pluck('id')->all()))
                        ->map(fn ($v) => (string) $v)
                        ->all();
                @endphp
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">
                        {{ __('PIC Engineer') }} <span class="text-slate-400 text-xs">{{ __('(Optional)') }}</span>
                    </label>
                    <select name="teknisi_user_id"
                            class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                        <option value="">{{ __('- Select Engineer -') }}</option>
                        @foreach($technicians as $tech)
                            <option value="{{ $tech->id }}" {{ (string) $selectedPicId === (string) $tech->id ? 'selected' : '' }}>{{ $tech->name }}</option>
                        @endforeach
                        @if($selectedPicName && !$technicians->pluck('name')->contains($selectedPicName))
                            <option value="{{ $selectedPicId }}" selected>{{ $selectedPicName }} {{ __('(old data)') }}</option>
                        @endif
                    </select>
                    @error('teknisi_user_id') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Support Technicians --}}
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">
                        {{ __('Support Technicians') }} <span class="text-slate-400 text-xs">{{ __('(Optional)') }}</span>
                    </label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                        @foreach($technicians as $tech)
                            <label class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50 cursor-pointer">
                                <input type="checkbox" name="support_user_ids[]" value="{{ $tech->id }}"
                                       class="rounded border-slate-300 text-accent-600 focus:ring-accent-500"
                                       {{ in_array((string) $tech->id, $selectedSupportIds, true) ? 'checked' : '' }}>
                                {{ $tech->name }}
                            </label>
                        @endforeach
                    </div>
                    <p class="text-xs text-slate-400 mt-1">{{ __('Check the supporting technicians (more than one allowed).') }}</p>
                    @error('support_user_ids') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('Status') }}</label>
                    <select name="project_status_id" class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->id }}" {{ (old('project_status_id', $project->project_status_id) == $status->id) ? 'selected' : '' }}>
                                {{ $status->name }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-400">{{ __('Workflow status is automatic. Manual changes are limited to Hold, Cancelled, Warranty, or Maintenance.') }}</p>
                    @error('project_status_id') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Progress otomatis dari workflow --}}
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">
                        {{ __('Progress') }}
                    </label>
                    <p class="text-2xl font-bold text-slate-800 dark:text-slate-100">{{ $project->progress ?? 0 }}%</p>
                    <p class="mt-1 text-xs text-slate-400">{{ __('Calculated automatically from the workflow steps.') }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('Description') }}</label>
                    <textarea name="description" rows="3" class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">{{ $project->description }}</textarea>
                </div>
            </div>

            <div class="mt-6 flex gap-3">
                <button type="submit"
                        class="group relative overflow-hidden px-6 py-2.5 rounded-xl bg-accent-600 hover:bg-accent-700 text-white text-sm font-medium transition-all duration-300 hover:shadow-xl hover:shadow-accent-500/50 hover:brightness-110 active:scale-95">
                    {{ __('Update') }}
                    <span class="pointer-events-none absolute inset-0 -translate-x-full -skew-x-12 bg-gradient-to-r from-transparent via-white/60 to-transparent transition-transform duration-700 ease-out group-hover:translate-x-full" aria-hidden="true"></span>
                </button>
                <a href="{{ route('projects.show', $project) }}"
                   class="group relative overflow-hidden px-6 py-2.5 rounded-xl bg-accent-500 hover:bg-accent-600 text-white text-sm font-medium transition-all duration-300 hover:shadow-xl hover:shadow-accent-500/50 hover:brightness-110 active:scale-95 text-center">
                    {{ __('Cancel') }}
                    <span class="pointer-events-none absolute inset-0 -translate-x-full -skew-x-12 bg-gradient-to-r from-transparent via-white/60 to-transparent transition-transform duration-700 ease-out group-hover:translate-x-full" aria-hidden="true"></span>
                </a>
            </div>
        </form>
    </div>
</div>
</x-app-layout>
