<x-app-layout>
    <div class="px-4 sm:px-6 lg:px-8">
        <div class="w-full">
            <div class="mb-6 flex items-start gap-3">
                <x-back-button href="{{ $customer ? route('customers.show', $customer) : route('projects.index') }}" />
                <div class="min-w-0">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-3xl">{{ __('Add Project') }}</h1>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        @if($customer)
                            {{ __('Create a new project for:') }}
                            <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $customer->name }}</span>
                        @else
                            {{ __('Project selalu dibuat dari Lead. Satu Lead hanya boleh punya satu Project.') }}
                        @endif
                    </p>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800 sm:p-6">
                @if($lead)
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-600 dark:bg-slate-700/50">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Lead / Customer') }}</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900 dark:text-slate-100">
                            {{ $lead->customer?->name ?? __('Lead') . ' #' . $lead->id }}
                        </p>
                        @if($lead->customer?->company && $lead->customer->company !== $lead->customer->name)
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ $lead->customer->company }}</p>
                        @endif
                    </div>
                @endif

                <form action="{{ route('projects.store') }}" method="POST" class="mt-5" data-loading-text="{{ __('Saving…') }}">
                    @csrf

                    @if($lead)
                        <input type="hidden" name="lead_id" value="{{ $lead->id }}">
                    @else
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">
                                {{ __('Lead') }} <span class="text-red-500" aria-hidden="true">*</span>
                            </label>
                            @if($leadOptions === [])
                                <div class="rounded-xl border border-dashed border-slate-300 px-4 py-5 text-sm text-slate-500 dark:border-slate-600 dark:text-slate-400">
                                    @if($customer)
                                        {{ __('Belum ada Lead yang siap dibuatkan project untuk customer ini.') }}
                                    @else
                                        {{ __('Belum ada Lead yang siap dibuatkan project.') }}
                                    @endif
                                    <a href="{{ route('leads.index') }}" class="font-semibold text-accent-600 hover:underline dark:text-accent-400">{{ __('Buka Lead') }}</a>
                                </div>
                            @else
                                <x-searchable-select name="lead_id"
                                                     :options="$leadOptions"
                                                     :selected="old('lead_id')"
                                                     placeholder="{{ __('Cari Lead / Customer...') }}" />
                            @endif
                            @error('lead_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">
                                {{ __('Project Name') }} <span class="text-red-500" aria-hidden="true">*</span>
                            </label>
                            <input type="text" name="project_name" value="{{ old('project_name') }}" required maxlength="150"
                                   class="h-10 w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                            @error('project_name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">
                                {{ __('Jenis Pekerjaan') }} <span class="text-red-500" aria-hidden="true">*</span>
                            </label>
                            <select name="work_type_id" required
                                    class="h-10 w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                                <option value="">{{ __('Select Work Type') }}</option>
                                @foreach($workTypes as $workType)
                                    <option value="{{ $workType->id }}" @selected(old('work_type_id') == $workType->id)>{{ $workType->name }}</option>
                                @endforeach
                            </select>
                            @error('work_type_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <x-work-type-select name="technical_field_id" :work-types="$technicalFields" :value="old('technical_field_id')" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('PIC Engineer') }} <span class="text-slate-400">({{ __('Optional') }})</span></label>
                            <select name="teknisi_user_id"
                                    class="h-10 w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                                <option value="">{{ __('- Select Engineer -') }}</option>
                                @foreach($technicians as $tech)
                                    <option value="{{ $tech->id }}" @selected((string) old('teknisi_user_id') === (string) $tech->id)>{{ $tech->name }}</option>
                                @endforeach
                            </select>
                            @error('teknisi_user_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Notes') }} <span class="text-slate-400">({{ __('Optional') }})</span></label>
                            <input type="text" name="notes" value="{{ old('notes') }}" maxlength="2000"
                                   class="h-10 w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                        </div>
                    </div>

                    <div class="mt-4">
                        <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Support Technicians') }} <span class="text-slate-400">({{ __('Optional') }})</span></label>
                        <div class="grid max-h-44 grid-cols-1 gap-2 overflow-y-auto rounded-xl border border-slate-200 p-3 sm:grid-cols-2 dark:border-slate-600">
                            @foreach($technicians as $tech)
                                <label class="flex cursor-pointer items-center gap-2 rounded-lg px-1 py-1 text-sm text-slate-700 hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-700">
                                    <input type="checkbox" name="support_user_ids[]" value="{{ $tech->id }}"
                                           class="rounded border-slate-300 text-accent-600 focus:ring-accent-500"
                                           @checked(in_array((string) $tech->id, array_map('strval', (array) old('support_user_ids', [])), true))>
                                    <span class="truncate">{{ $tech->name }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('support_user_ids') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    <div class="mt-6 flex flex-wrap items-center gap-2">
                        <x-primary-button>{{ __('Simpan Project') }}</x-primary-button>
                        <a href="{{ $lead ? route('leads.show', $lead) : ($customer ? route('customers.show', $customer) : route('projects.index')) }}"
                           class="inline-flex h-10 items-center justify-center rounded-xl border border-slate-200 px-5 text-sm font-semibold text-slate-700 transition hover:border-accent-500 hover:text-accent-600 dark:border-slate-600 dark:text-slate-200">
                            {{ __('Cancel') }}
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
