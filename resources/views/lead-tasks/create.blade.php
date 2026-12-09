<x-app-layout>
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-slate-800">{{ __('Request Quotation ke Inside Sales') }}</h1>
            <p class="text-slate-500 mt-1">
                {{ isset($lead) && $lead ? ($lead->customer?->name ?? 'Lead #'.$lead->id) : __('Select a lead first.') }}
                · {{ __('Status setelah dikirim: Menunggu Inside Sales') }}
            </p>
        </div>
        <x-icon-button as="a" icon="back" href="{{ url()->previous() }}" title="{{ __('Back') }}" />
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-600 p-6">
        <form action="{{ route('lead-tasks.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            <input type="hidden" name="request_type" value="quotation">
            @if(isset($lead) && $lead)
                <input type="hidden" name="lead_id" value="{{ $lead->id }}">
            @else
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">{{ __('Lead') }} <span class="text-red-500">*</span></label>
                    <select name="lead_id" required
                            class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                        <option value="">{{ __('-- Select Lead --') }}</option>
                        @foreach($leads ?? [] as $option)
                            <option value="{{ $option->id }}" @selected(old('lead_id') == $option->id)>
                                {{ $option->customer?->name ?? 'Lead #'.$option->id }} — {{ ucfirst($option->status) }}
                            </option>
                        @endforeach
                    </select>
                    @error('lead_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            @endif

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">{{ __('Task Title') }} <span class="text-red-500">*</span></label>
                <input type="text" name="title" required value="{{ old('title') }}"
                       placeholder="{{ __('e.g. Create a technical proposal for the customer') }}"
                       class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                @error('title') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">{{ __('Description') }}</label>
                <textarea name="description" rows="4"
                          placeholder="{{ __('Jelaskan kebutuhan / requirement customer...') }}"
                          class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">{{ old('description') }}</textarea>
                @error('description') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">{{ __('Opportunity Type') }}</label>
                <x-glide-select name="opportunity_type" size="field"
                    :options="collect(\App\Models\LeadTask::OPPORTUNITY_TYPES)->map(fn ($type) => ['value' => $type, 'label' => \App\Models\LeadTask::opportunityTypeLabel($type)])->all()"
                    :value="old('opportunity_type', $lead->opportunity_type ?? 'project')" />
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Inherited from the lead. Retail goes through the fast Inside Sales lane.') }}</p>
                @error('opportunity_type') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <div class="mb-2 flex flex-wrap items-center gap-2">
                    <span class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Supporting Attachments') }}</span>
                    <span class="rounded-full border border-slate-200 px-2.5 py-0.5 text-[11px] font-semibold text-slate-500 dark:border-slate-700 dark:text-slate-400">{{ __('Optional') }}</span>
                </div>
                <x-file-drop id="request_files_create" />
                @error('request_files') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                @error('request_files.*') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">{{ __('PIC Inside Sales') }}</label>
                    <select name="assigned_to"
                            class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                        <option value="">{{ __('Antrean umum (otomatis)') }}</option>
                        @foreach($insideSales as $user)
                            <option value="{{ $user->id }}" @selected(old('assigned_to') == $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Pilih Aldy/Dini, atau biarkan antrean umum agar sistem memilih PIC paling longgar.') }}</p>
                    @error('assigned_to') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">{{ __('Due Date') }}</label>
                    <x-datepicker name="due_date" value="{{ old('due_date') }}"></x-datepicker>
                    @error('due_date') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">{{ __('Priority') }}</label>
                    <select name="priority"
                            class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                        <option value="">{{ __('-- Normal --') }}</option>
                        @foreach(\App\Models\LeadTask::PRIORITIES as $priority)
                            <option value="{{ $priority }}" @selected(old('priority') === $priority)>{{ ucfirst($priority) }}</option>
                        @endforeach
                    </select>
                    @error('priority') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit"
                        class="group relative overflow-hidden px-6 py-2.5 rounded-xl bg-accent-600 hover:bg-accent-700 text-white text-sm font-medium transition-all duration-300 hover:shadow-xl hover:shadow-accent-500/50 hover:brightness-110 active:scale-95">
                    {{ __('Send Request') }}
                    <span class="pointer-events-none absolute inset-0 -translate-x-full -skew-x-12 bg-gradient-to-r from-transparent via-white/60 to-transparent transition-transform duration-700 ease-out group-hover:translate-x-full" aria-hidden="true"></span>
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
