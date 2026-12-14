<x-app-layout>
    @php
        // Pilihan lead untuk kolom pencarian: hanya lead milik user sendiri
        // (kecuali management/marketing yang memang meng-assign lead).
        $leadOptions = collect($leads ?? [])->mapWithKeys(fn ($item) => [
            (string) $item->id => ($item->customer?->name ?? 'Lead #'.$item->id)
                .' · '.\App\Models\Lead::salesStatusLabel($item->status)
                .($item->project_name ? ' · '.$item->project_name : ''),
        ])->all();
    @endphp

    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-slate-800 dark:text-slate-100">{{ __('Request to Inside Sales') }}</h1>
            <p class="mt-1 text-slate-500 dark:text-slate-400">
                {{ isset($lead) && $lead ? ($lead->customer?->name ?? 'Lead #'.$lead->id) : __('Select a lead first.') }}
                · {{ __('Status after sending: Waiting for Inside Sales') }}
            </p>
        </div>
        <x-icon-button as="a" icon="back" href="{{ url()->previous() }}" title="{{ __('Back') }}" />
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-600 dark:bg-slate-800"
         x-data="{ requestType: @js(old('request_type', \App\Models\LeadTask::REQUEST_TYPE_QUOTATION)) }"
         x-on:change="if ($event.target.name === 'request_type') requestType = $event.target.value">
        <form action="{{ route('lead-tasks.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @if(isset($lead) && $lead)
                <input type="hidden" name="lead_id" value="{{ $lead->id }}">
            @else
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">{{ __('Lead') }} <span class="text-red-500">*</span></label>
                    <x-searchable-select name="lead_id" :options="$leadOptions"
                        :selected="old('lead_id')"
                        :placeholder="__('Search customer or project...')" />
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Only leads assigned to you appear here.') }}</p>
                    @error('lead_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            @endif

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">{{ __('Request Type') }} <span class="text-red-500">*</span></label>
                    <x-glide-select name="request_type" size="field" :label="__('Request Type')"
                        :options="collect($requestTypes ?? \App\Models\LeadTask::REQUEST_TYPES)->map(fn ($type) => ['value' => $type, 'label' => \App\Models\LeadTask::requestTypeLabel($type)])->all()"
                        :value="old('request_type', \App\Models\LeadTask::REQUEST_TYPE_QUOTATION)" />
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Quotation to be drafted, or an administrative document to be prepared.') }}</p>
                    @error('request_type') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div x-show="requestType === 'document'" x-cloak>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">{{ __('Document Type') }} <span class="text-red-500">*</span></label>
                    <x-glide-select name="document_type" size="field" :label="__('Document Type')"
                        :options="collect($documentTypes ?? \App\Models\LeadTask::ENABLED_DOCUMENT_TYPES)->map(fn ($type) => ['value' => $type, 'label' => \App\Models\LeadTask::documentTypeLabel($type)])->all()"
                        :value="old('document_type', \App\Models\LeadTask::ENABLED_DOCUMENT_TYPES[0] ?? '')" />
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Supplier/Vendor and SPK will be available later.') }}</p>
                    @error('document_type') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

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

            <div x-show="requestType === 'document'" x-cloak>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">{{ __('Reference Link') }}</label>
                <input type="url" name="reference_link" value="{{ old('reference_link') }}"
                       placeholder="https://..."
                       class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Link to the tender portal, form, or vendor page.') }}</p>
                @error('reference_link') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1">{{ __('Opportunity Type') }}</label>
                <x-glide-select name="opportunity_type" size="field"
                    :options="collect(\App\Models\LeadTask::OPPORTUNITY_TYPES)->map(fn ($type) => ['value' => $type, 'label' => \App\Models\LeadTask::opportunityTypeLabel($type)])->all()"
                    :value="old('opportunity_type', $lead->opportunity_type ?? 'project')" />
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Inherited from the lead. Retail goes through the fast Inside Sales lane.') }}</p>
                @error('opportunity_type') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            @if($estimatorRequests->isNotEmpty())
                <div x-show="requestType === 'quotation'" x-cloak
                     x-data="{
                        estimatorId: @js((string) old('estimator_request_id', '')),
                        requests: @js($estimatorDetails),
                        showItems: false,
                     }"
                     @searchable-select:changed="if ($event.detail.name === 'estimator_request_id' && $event.detail.id !== null) { estimatorId = String($event.detail.id); showItems = false; }"
                     class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/60">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-accent-500/10 text-accent-600 dark:bg-accent-500/15 dark:text-accent-300">
                            <x-icon name="cube" class="h-5 w-5" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Price Source from Estimator') }}</p>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ __('Search your own estimator request. Its items become cost prices, Inside Sales sets the selling price.') }}</p>
                        </div>
                    </div>

                    <div class="mt-4">
                        <x-searchable-select name="estimator_request_id"
                            :options="$estimatorOptions"
                            :selected="old('estimator_request_id') ? (string) old('estimator_request_id') : null"
                            :placeholder="__('Search estimator request or customer...')" />
                        @error('estimator_request_id') <p class="mt-2 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    <div x-show="estimatorId && requests[estimatorId]" x-cloak
                         class="mt-3 rounded-xl border border-slate-200 bg-white px-4 py-3 dark:border-slate-700 dark:bg-slate-800">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">
                                    #<span x-text="estimatorId"></span> · <span x-text="requests[estimatorId]?.customer ?? '-'"></span>
                                </p>
                                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                    <span x-text="requests[estimatorId]?.date ?? '-'"></span>
                                    · <span x-text="(requests[estimatorId]?.count ?? 0) + ' ' + @js(__('item(s)'))"></span>
                                </p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Total Cost') }}</p>
                                <p class="text-sm font-semibold tabular-nums text-slate-800 dark:text-slate-100">Rp <span x-text="requests[estimatorId]?.total ?? '0'"></span></p>
                            </div>
                        </div>

                        <button type="button" @click="showItems = !showItems"
                                class="mt-3 inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 transition-colors duration-200 hover:border-slate-300 hover:text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-500/40 dark:border-slate-600 dark:text-slate-300 dark:hover:border-slate-500 dark:hover:text-slate-100">
                            <span x-text="showItems ? @js(__('Hide item details')) : @js(__('Show item details'))"></span>
                        </button>

                        <ul x-show="showItems" x-cloak x-transition.duration.150ms
                            class="mt-2 divide-y divide-slate-100 dark:divide-slate-700/60">
                            <template x-for="item in (requests[estimatorId]?.items ?? [])" :key="item.description + '|' + item.quantity + '|' + item.cost">
                                <li class="flex items-center justify-between gap-3 py-1.5 text-xs">
                                    <span class="min-w-0 truncate text-slate-600 dark:text-slate-300" x-text="item.description"></span>
                                    <span class="shrink-0 tabular-nums text-slate-700 dark:text-slate-200">
                                        <span x-text="item.quantity + ' ' + item.unit"></span>
                                        <span class="mx-1 text-slate-300 dark:text-slate-600">·</span>
                                        <span>Rp <span x-text="item.cost"></span></span>
                                    </span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </div>
            @endif

            <div>
                <div class="mb-2 flex flex-wrap items-center gap-2">
                    <span class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ __('Supporting Attachments') }}</span>
                    <span class="rounded-full border border-slate-200 px-2.5 py-0.5 text-[11px] font-semibold text-slate-500 dark:border-slate-700 dark:text-slate-400">{{ __('Optional') }}</span>
                </div>
                <p class="mb-2 text-xs text-slate-500 dark:text-slate-400">{{ __('Attach the document format to be filled, or the customer brief.') }}</p>
                <x-file-drop id="request_files_create" />
                @error('request_files') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                @error('request_files.*') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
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
                        class="group relative overflow-hidden rounded-xl bg-accent-600 px-6 py-2.5 text-sm font-medium text-white transition-all duration-300 hover:bg-accent-700 hover:shadow-xl hover:shadow-accent-500/50 hover:brightness-110 active:scale-95">
                    {{ __('Send Request') }}
                    <span class="pointer-events-none absolute inset-0 -translate-x-full -skew-x-12 bg-gradient-to-r from-transparent via-white/60 to-transparent transition-transform duration-700 ease-out group-hover:translate-x-full" aria-hidden="true"></span>
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
