<x-app-layout>
    @include('partials.live-feed')
    @php
        $insideContext = request()->routeIs('inside-sales.customers.*');
        $customerRoutePrefix = $insideContext ? 'inside-sales.customers.' : 'customers.';
        $contactRoutePrefix = $insideContext ? 'inside-sales.customer-contacts.' : 'customer-contacts.';
    @endphp
    <div class="px-4 sm:px-6 lg:px-8">
        
        {{-- Header ringkas (open header, tanpa banner dekoratif) --}}
        <div class="mb-6 flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:justify-between" data-rise>
            <div class="flex min-w-0 items-center gap-3.5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-accent-600 text-lg font-bold text-white shadow-sm">
                    {{ strtoupper(Str::substr($customer->name, 0, 1)) }}
                </span>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="truncate text-2xl font-bold tracking-tight text-content-primary sm:text-3xl">{{ $customer->name }}</h1>
                        @if($customer->pt_group)
                            <x-pt-badge :pt="$customer->pt_group" />
                        @endif
                        <span class="inline-flex rounded-lg px-2 py-0.5 text-xs font-semibold {{ $customer->isRetailCustomer() ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300' }}">
                            {{ $customer->isRetailCustomer() ? __('Retail (Inside Sales)') : __('Project (Sales)') }}
                        </span>
                        @if($customer->isArchived())
                            <x-status-badge color="slate">{{ __('Archived') }}</x-status-badge>
                        @endif
                    </div>
                    <p class="mt-1 flex items-center gap-1.5 truncate text-xs text-content-secondary">
                        <x-icon name="map-pin" class="h-3.5 w-3.5 shrink-0" />
                        {{ $customer->address ?? __('Address not available') }}
                    </p>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                @if($customer->isArchived())
                    @can('unarchive', $customer)
                        <form action="{{ route('customers.unarchive', $customer) }}" method="POST"
                              data-confirm="{{ __('This customer will be active again and can be used in new transactions.') }}"
                              data-confirm-title="{{ __('Unarchive this customer?') }}"
                              data-confirm-tone="success"
                              data-confirm-label="{{ __('Yes, unarchive') }}">
                            @csrf
                            @method('PATCH')
                            <x-flow-button as="button" type="submit" icon="unarchive"
                                           label="{{ __('Unarchive Customer') }}" title="{{ __('Unarchive Customer') }}" />
                        </form>
                    @endcan
                @else
                    @can('update', $customer)
                        <x-flow-button as="a" href="{{ route($customerRoutePrefix.'edit', $customer) }}"
                                       icon="edit"
                                       label="{{ __('Edit Customer') }}" title="{{ __('Edit Customer') }}" />
                    @endcan
                    @can('archive', $customer)
                        <form action="{{ route('customers.archive', $customer) }}" method="POST"
                              data-confirm="{{ __('This customer will be read-only and hidden from new transactions. Historical data stays available.') }}"
                              data-confirm-title="{{ __('Archive this customer?') }}"
                              data-confirm-tone="warning"
                              data-confirm-label="{{ __('Yes, archive') }}">
                            @csrf
                            @method('PATCH')
                            <x-icon-button icon="archive" type="submit" title="{{ __('Archive customer') }}" />
                        </form>
                    @endcan
                @endif
                <x-back-button href="{{ request()->routeIs('inside-sales.customers.*')
                    ? route('inside-sales.customers.index', ['tab' => request('tab', 'mine')])
                    : route('customers.index') }}" />
            </div>
        </div>

        @if($customer->isArchived())
            <div class="mb-5 flex flex-col gap-2 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 sm:flex-row sm:items-center sm:justify-between dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200" data-rise="1">
                <div class="flex items-start gap-2.5">
                    <x-icon name="archive" class="mt-0.5 h-4 w-4 shrink-0" />
                    <p>
                        <span class="font-semibold">{{ __('Archived') }}</span>
                        {{ __('Archived customers are read-only. Historical data stays available.') }}
                        @if($customer->archived_at)
                            <span class="block text-xs text-amber-800 dark:text-amber-300">
                                {{ __('Archived on :date by :name', [
                                    'date' => $customer->archived_at->format('d M Y H:i'),
                                    'name' => $customer->archivedBy?->name ?? '-',
                                ]) }}
                            </span>
                        @endif
                    </p>
                </div>
            </div>
        @endif

        {{-- Tabs --}}
        <div x-data="{
                tab: '{{ session('doc_uploaded') || $errors->has('file') || request()->filled('documents_q') || request()->filled('documents_category') || request()->filled('documents_page') ? 'documents' : 'overview' }}',
                docView: '{{ session('doc_uploaded') ? 'module' : 'all' }}',
                panelOpen: false,
                doc: null,
                moveIndicator(btn) {
                    if (!btn) return;
                    const i = this.$refs.indicator;
                    i.style.width = btn.offsetWidth + 'px';
                    i.style.left = btn.offsetLeft + 'px';
                }
             }"
             x-init="$nextTick(() => moveIndicator($refs.tabs.querySelector('.tab-active')))"
             @resize.window.debounce.150ms="moveIndicator($refs.tabs.querySelector('.tab-active'))"
             data-rise="1"
             class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-600">

            {{-- Tab Navigation: ikut tergulir bersama halaman (tidak menempel) --}}
            <div class="rounded-t-2xl border-b border-slate-200 bg-white dark:border-slate-600 dark:bg-slate-800">
                <nav x-ref="tabs" class="relative flex gap-4 sm:gap-6 px-4 sm:px-6 overflow-x-auto whitespace-nowrap scrollbar-hide">
                    <span x-ref="indicator" class="tab-indicator absolute bottom-0 left-0 h-0.5 w-0 rounded-full bg-accent-500"></span>

                    <button @click="tab = 'overview'; moveIndicator($el)"
                            :class="tab === 'overview' ? 'tab-active text-accent-600 dark:text-accent-400' : 'text-content-secondary hover:text-content-secondary dark:hover:text-content-tertiary'"
                            class="shrink-0 py-3 sm:py-4 px-1 font-medium text-xs sm:text-sm transition-colors duration-200">
                        <x-icon name="grid" class="h-4 w-4 mr-1.5 inline-block align-[-1px]" /> {{ __('Overview') }}
                    </button>
                    <button @click="tab = 'projects'; moveIndicator($el)"
                            :class="tab === 'projects' ? 'tab-active text-accent-600 dark:text-accent-400' : 'text-content-secondary hover:text-content-secondary dark:hover:text-content-tertiary'"
                            class="shrink-0 py-3 sm:py-4 px-1 font-medium text-xs sm:text-sm transition-colors duration-200">
                        <x-icon name="folder" class="h-4 w-4 mr-1.5 inline-block align-[-1px]" /> {{ __('Projects') }}
                    </button>
                    <button @click="tab = 'contacts'; moveIndicator($el)"
                            :class="tab === 'contacts' ? 'tab-active text-accent-600 dark:text-accent-400' : 'text-content-secondary hover:text-content-secondary dark:hover:text-content-tertiary'"
                            class="shrink-0 py-3 sm:py-4 px-1 font-medium text-xs sm:text-sm transition-colors duration-200">
                        <x-icon name="users" class="h-4 w-4 mr-1.5 inline-block align-[-1px]" /> {{ __('Contacts') }}
                    </button>
                    <button @click="tab = 'documents'; moveIndicator($el)"
                            :class="tab === 'documents' ? 'tab-active text-accent-600 dark:text-accent-400' : 'text-content-secondary hover:text-content-secondary dark:hover:text-content-tertiary'"
                            class="shrink-0 py-3 sm:py-4 px-1 font-medium text-xs sm:text-sm transition-colors duration-200">
                        <x-icon name="book" class="h-4 w-4 mr-1.5 inline-block align-[-1px]" /> {{ __('Documents') }}
                    </button>
                    @can('view-sales')
                    <button @click="tab = 'followups'; moveIndicator($el)"
                            :class="tab === 'followups' ? 'tab-active text-accent-600 dark:text-accent-400' : 'text-content-secondary hover:text-content-secondary dark:hover:text-content-tertiary'"
                            class="shrink-0 py-3 sm:py-4 px-1 font-medium text-xs sm:text-sm transition-colors duration-200">
                        <x-icon name="phone" class="h-4 w-4 mr-1.5 inline-block align-[-1px]" /> {{ __('Follow Up') }}
                    </button>
                    @endcan
                    <button @click="tab = 'activity'; moveIndicator($el)"
                            :class="tab === 'activity' ? 'tab-active text-accent-600 dark:text-accent-400' : 'text-content-secondary hover:text-content-secondary dark:hover:text-content-tertiary'"
                            class="shrink-0 py-3 sm:py-4 px-1 font-medium text-xs sm:text-sm transition-colors duration-200">
                        <x-icon name="activity" class="h-4 w-4 mr-1.5 inline-block align-[-1px]" /> {{ __('Activity') }}
                    </button>
                </nav>
            </div>

            {{-- Tab Content --}}
            <div class="p-6">
                
                {{-- TAB 1: OVERVIEW --}}
                <div x-show="tab === 'overview'" x-transition>
                    @php
                        $totalProjects = $customer->projects->count();
                        $doneProjects = $customer->projects->where('project_status_id', 5)->count();
                        $activeProjects = $customer->projects->where('project_status_id', '!=', 5)->where('project_status_id', '!=', 6)->count();
                        $totalContacts = $customer->contacts->count();
                        // Data finance (billing/PIC finance/NPWP) hanya untuk
                        // Admin/Finance/Purchasing/Management/CEO. Sales tetap
                        // melihat customer & quotation, tanpa data penagihan.
                        $canSeeFinance = auth()->user()?->can('view-customer-finance') ?? false;
                        $infoFields = [
                            ['icon' => 'building', 'label' => __('Name'), 'value' => $customer->name],
                            ['icon' => 'building', 'label' => __('Customers from Company'), 'value' => $customer->pt_group],
                            ['icon' => 'user', 'label' => __('PIC'), 'value' => $customer->picName()],
                            ['icon' => 'map-pin', 'label' => __('Address'), 'value' => $customer->address],
                            ['icon' => 'receipt', 'label' => __('Billing Address'), 'value' => $customer->billing_address],
                            ['icon' => 'cube', 'label' => __('Shipping Address'), 'value' => $customer->shipping_address],
                            ['icon' => 'phone', 'label' => __('Telepon'), 'value' => \App\Support\PhoneFormatter::format($customer->phone)],
                            ['icon' => 'chat', 'label' => __('Company WhatsApp'), 'value' => \App\Support\PhoneFormatter::format($customer->whatsapp), 'badge' => __('Company'), 'badgeColor' => 'blue'],
                            ['icon' => 'chat', 'label' => __('PIC WhatsApp'), 'value' => \App\Support\PhoneFormatter::format($customer->picWhatsapp()), 'badge' => __('PIC'), 'badgeColor' => 'emerald'],
                            ['icon' => 'user', 'label' => __('PIC Position'), 'value' => $customer->picPosition()],
                            ['icon' => 'mail', 'label' => __('PIC Email'), 'value' => $customer->preferredContact()?->email],
                            ['icon' => 'mail', 'label' => __('Email'), 'value' => $customer->email],
                            ['icon' => 'user', 'label' => __('Finance PIC'), 'value' => $customer->financeContact()],
                            ['icon' => 'file-text', 'label' => __('NPWP'), 'value' => $customer->npwp],
                        ];

                        if (! $canSeeFinance) {
                            $hiddenFinanceLabels = [
                                __('Billing Address'),
                                __('Finance PIC'),
                                __('NPWP'),
                            ];
                            $infoFields = array_values(array_filter(
                                $infoFields,
                                fn (array $field) => ! in_array($field['label'], $hiddenFinanceLabels, true)
                            ));
                        }

                        $stats = [
                            ['icon' => 'folder', 'label' => __('Total Projects'), 'value' => $totalProjects, 'chip' => 'bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400'],
                            ['icon' => 'check-circle', 'label' => __('Completed Projects'), 'value' => $doneProjects, 'chip' => 'bg-green-50 text-green-600 dark:bg-green-500/10 dark:text-green-400'],
                            ['icon' => 'bolt', 'label' => __('Active Projects'), 'value' => $activeProjects, 'chip' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400'],
                            ['icon' => 'users', 'label' => __('Total PICs'), 'value' => $totalContacts, 'chip' => 'bg-purple-50 text-purple-600 dark:bg-purple-500/10 dark:text-purple-400'],
                        ];
                    @endphp

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        {{-- Info Perusahaan --}}
                        <div data-rise="1" class="bg-slate-50 dark:bg-slate-900/50 rounded-xl p-6">
                            <h3 class="text-sm font-semibold text-content-secondary uppercase tracking-wider mb-4">{{ __('Company Information') }}</h3>
                            <div class="space-y-1">
                                @foreach($infoFields as $field)
                                    <div class="info-row flex items-start gap-3 rounded-lg px-3 py-2 -mx-3">
                                        <x-icon name="{{ $field['icon'] }}" class="w-4 h-4 mt-1 text-indigo-400 shrink-0" />
                                        <div class="min-w-0">
                                            <p class="text-xs text-content-tertiary">{{ $field['label'] }}</p>
                                            <p class="flex flex-wrap items-center gap-2 font-medium text-content-primary {{ empty($field['value']) ? 'text-content-tertiary' : '' }}">{{ $field['value'] ?: '-' }}@if(!empty($field['badge']))<x-status-badge :color="$field['badgeColor'] ?? 'slate'">{{ $field['badge'] }}</x-status-badge>@endif</p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            @if($canSeeFinance && $customer->npwp_document_path)
                                <a href="{{ route('customers.npwp', $customer) }}" target="_blank" rel="noopener" class="mt-3 inline-flex max-w-full items-center gap-1.5 text-sm text-indigo-600 hover:underline">
                                    <x-icon name="file-text" class="h-4 w-4 shrink-0" /><span class="truncate">{{ $customer->npwpDisplayName() }}</span>
                                </a>
                            @endif
                        </div>

                        {{-- Statistik --}}
                        <div data-rise="2" class="bg-slate-50 dark:bg-slate-900/50 rounded-xl p-6">
                            <h3 class="text-sm font-semibold text-content-secondary uppercase tracking-wider mb-4">{{ __('Statistics') }}</h3>
                            <div class="grid grid-cols-2 gap-3 sm:gap-4">
                                @foreach($stats as $i => $stat)
                                    <div class="stat-card bg-white dark:bg-slate-800 rounded-xl p-4 shadow-sm flex items-center gap-3" data-rise="{{ $i + 1 }}">
                                        <span class="flex h-10 w-10 items-center justify-center rounded-lg {{ $stat['chip'] }} shrink-0">
                                            <x-icon name="{{ $stat['icon'] }}" class="w-5 h-5" />
                                        </span>
                                        <div class="min-w-0">
                                            <p class="text-2xl font-bold tabular-nums text-content-primary"
                                               x-data="countUp({{ $stat['value'] }})" x-text="n"></p>
                                            <p class="text-xs sm:text-xs text-content-secondary">{{ $stat['label'] }}</p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                {{-- TAB 2: PROJECTS --}}
                <div x-show="tab === 'projects'" x-transition>
                    <x-section-header title="{{ __('Project List') }}">
                        @if(! $customer->isArchived() && auth()->user()->can('create', App\Models\Project::class))
                            <x-flow-button as="a" href="{{ route('projects.create', ['customer_id' => $customer->id]) }}"
                                           icon="folder"
                                           label="{{ __('Add Project') }}" title="{{ __('Add Project') }}" />
                        @endif
                    </x-section-header>

                    @if($customer->projects->isNotEmpty())
                        {{-- Satu kartu per project, 3 kolom seperti kartu dokumen. --}}
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach($customer->projects as $project)
                                @include('customers.project-card', ['project' => $project])
                            @endforeach
                        </div>
                    @else
                        <x-empty-state label="{{ __('projects') }}" />
                    @endif
                </div>

                {{-- TAB 3: CONTACTS --}}
                <div x-show="tab === 'contacts'" x-transition>
                    <x-section-header title="{{ __('PIC / Customer Contacts List') }}">
                        @if(! $customer->isArchived())
                            @can('update', $customer)
                                <x-flow-button as="a" href="{{ route($contactRoutePrefix.'create', $customer) }}"
                                               icon="users"
                                               label="{{ __('Add PIC') }}" title="{{ __('Add PIC') }}" />
                            @endcan
                        @endif
                    </x-section-header>

                    @if($customer->contacts->isNotEmpty())
                        <x-data-table>
                            <thead class="bg-slate-50 dark:bg-slate-700">
                                <tr>
                                    <x-th>{{ __('Name') }}</x-th>
                                    <x-th>{{ __('Position') }}</x-th>
                                    <x-th>{{ __('WA & Email') }}</x-th>
                                    <x-th>{{ __('Status') }}</x-th>
                                    <x-th class="text-right">{{ __('Actions') }}</x-th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-600">
                                @foreach($customer->contacts as $contact)
                                    <tr class="{{ $contact->is_primary ? 'bg-accent-50 dark:bg-accent-900/30' : '' }}">
                                        <td class="px-6 py-3 font-medium text-content-primary align-middle">{{ $contact->name }}</td>
                                        <td class="px-6 py-3 text-sm text-content-secondary align-middle">{{ $contact->position ?? '-' }}</td>
                                        <td class="px-6 py-3 text-sm text-content-secondary align-middle">
                                            @if($contact->whatsapp)<span>{{ __('WA:') }} {{ \App\Support\PhoneFormatter::format($contact->whatsapp) }}</span><br>@endif
                                            <span class="text-xs text-content-tertiary">{{ $contact->email ?? '-' }}</span>
                                        </td>
                                        <td class="px-6 py-3 align-middle">
                                            @if(! $customer->isArchived())
                                                @can('update', $customer)
                                                    <form action="{{ route($contactRoutePrefix.'primary', $contact) }}" method="POST">
                                                        @csrf @method('PATCH')
                                                        <label class="flex cursor-pointer items-center gap-1.5">
                                                            <input type="checkbox" value="1" {{ $contact->is_primary ? 'checked' : '' }}
                                                                   onchange="this.form.submit()"
                                                                   class="h-5 w-5 rounded border-slate-300 text-accent-600 focus:ring-accent-500">
                                                            <span class="text-xs text-content-secondary">{{ __('Primary') }}</span>
                                                        </label>
                                                    </form>
                                                @else
                                                    @if($contact->is_primary)
                                                        <x-status-badge color="green">{{ __('Primary') }}</x-status-badge>
                                                    @endif
                                                @endcan
                                            @elseif($contact->is_primary)
                                                <x-status-badge color="green">{{ __('Primary') }}</x-status-badge>
                                            @endif
                                        </td>
                                        <td class="px-6 py-3 text-right align-middle">
                                            @if(! $customer->isArchived())
                                                @can('update', $customer)
                                                    <a href="{{ route($contactRoutePrefix.'edit', $contact) }}"
                                                       class="text-amber-600 hover:text-amber-800 text-sm inline-block align-middle">{{ __('Edit') }}</a>
                                                @endcan
                                                @can('update', $customer)
                                                    <form action="{{ route($contactRoutePrefix.'destroy', $contact) }}"
                                                          method="POST"
                                                          data-confirm="{{ __('Delete this PIC?') }}" data-confirm-tone="danger"
                                                          class="inline-block align-middle ml-2">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit"
                                                                class="text-red-600 hover:text-red-800 text-sm inline-block align-middle bg-transparent border-0 cursor-pointer p-0">
                                                            {{ __('Delete') }}
                                                        </button>
                                                    </form>
                                                @endcan
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </x-data-table>
                    @else
                        <x-empty-state label="{{ __('PIC') }}" />
                    @endif
                </div>
                
                {{-- TAB 4: DOCUMENTS --}}
                <div x-show="tab === 'documents'" x-transition>
                    @php
                        $canUploadDocs = ! $customer->isArchived()
                            && (auth()->user()->can('update', $customer) || auth()->user()->can('manage-technician'));
                        $canUploadAnyDoc = ! $customer->isArchived()
                            && ($canUploadDocs || auth()->user()->can('manage-admin'));
                        // Split dokumen berdasarkan jenis: project & general
                        // (dokumen transaksi sudah dipisah di controller).
                        $projectDocuments = $documents->whereNotNull('project_id');
                        $generalDocuments = $documents->whereNull('project_id');
                    @endphp

                    {{-- Header: judul, switch tampilan, satu tombol upload. --}}
                    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-3">
                            <h2 class="text-xl font-bold text-content-primary dark:text-white">{{ __('Documents') }}</h2>
                            <div class="inline-flex gap-1 rounded-xl bg-slate-100 p-1 dark:bg-slate-700">
                                <button type="button" @click="docView = 'all'"
                                        :class="docView === 'all' ? 'bg-white text-content-primary shadow-sm dark:bg-slate-800' : 'text-content-secondary hover:text-content-primary dark:hover:text-content-tertiary'"
                                        class="rounded-lg px-3 py-1.5 text-xs font-medium transition-colors">
                                    {{ __('All Documents') }}
                                </button>
                                <button type="button" @click="docView = 'module'"
                                        :class="docView === 'module' ? 'bg-white text-content-primary shadow-sm dark:bg-slate-800' : 'text-content-secondary hover:text-content-primary dark:hover:text-content-tertiary'"
                                        class="rounded-lg px-3 py-1.5 text-xs font-medium transition-colors">
                                    {{ __('By Module') }}
                                </button>
                            </div>
                        </div>
                        @if($canUploadAnyDoc)
                            <div class="shrink-0">
                                <x-flow-button as="button" icon="upload"
                                               label="{{ __('Upload Document') }}" title="{{ __('Upload Document') }}"
                                               data-doc-upload-open />
                            </div>
                        @endif
                    </div>

                    <div x-show="docView === 'all'">
                        @include('customers.partials.all-documents', [
                            'customer' => $customer,
                            'customerDocuments' => $customerDocuments,
                            'customerDocumentFilters' => $customerDocumentFilters,
                            'canUploadDocs' => $canUploadDocs,
                            'documentCategories' => $documentCategories,
                            'documentLinkOptions' => $documentLinkOptions,
                            'canReclassifyDocs' => $canReclassifyDocs,
                        ])
                    </div>

                    <div x-show="docView === 'module'" class="space-y-8">
                        {{-- Section 1: Project Documents (kelompokkan per project) --}}
                        @include('customers.partials.project-documents', [
                            'projectDocuments' => $projectDocuments,
                            'projects' => $customer->projects,
                            'canUploadDocs' => $canUploadDocs,
                            'customer' => $customer,
                        ])

                        {{-- Section 2: General Documents (dokumen umum customer) --}}
                        @include('customers.partials.general-documents', [
                            'generalDocuments' => $generalDocuments,
                            'canUploadDocs' => $canUploadDocs,
                        ])
                    </div>
                </div>

                {{-- TAB 5: TRANSACTION DOCUMENTS (Invoice, PO, Payment, Quotation) --}}
                @canany(['view-admin', 'view-sales'])
                @php
                    $custQuotations = \App\Models\Proposal::whereHas('lead', fn ($q) => $q->where('customer_id', $customer->id))
                        ->with(['lead', 'creator'])
                        ->latest('proposal_date')
                        ->get();
                @endphp
                <div x-show="tab === 'documents' && docView === 'module'" x-transition class="space-y-6">
                    {{-- Section Quotation / Penawaran Harga (Mirroring dari Sales) --}}
                    <div class="border-t border-slate-200 dark:border-slate-600 pt-6">
                        <div class="mb-3 flex items-center justify-between gap-2">
                            <h3 class="text-base font-semibold text-content-primary">{{ __('Quotation') }}</h3>
                            <a href="{{ route('sales.proposals.index') }}"
                               class="text-sm font-medium text-accent-600 hover:text-accent-700 dark:text-accent-400 dark:hover:text-accent-300">
                                {{ __('View all') }}
                            </a>
                        </div>

                        @if($custQuotations->isNotEmpty())
                            <div class="divide-y divide-slate-100 overflow-hidden rounded-xl border border-slate-200 dark:divide-slate-700 dark:border-slate-700">
                                @foreach($custQuotations as $quo)
                                    <div class="flex items-center gap-3 px-3 py-2.5">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-950 dark:text-indigo-400">
                                            <x-icon name="file-text" class="h-4 w-4" />
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <a href="{{ route('sales.proposals.show', $quo) }}"
                                               class="truncate font-mono text-sm font-semibold text-content-primary hover:text-accent-600 dark:hover:text-accent-400">
                                                {{ $quo->proposal_number }}
                                            </a>
                                            <p class="mt-0.5 truncate text-xs text-content-secondary">
                                                {{ $quo->proposal_date?->format('d M Y') ?? '-' }} · Rp {{ number_format($quo->grand_total, 0, ',', '.') }}
                                            </p>
                                        </div>
                                        <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-semibold {{ \App\Models\Proposal::statusBadgeClasses($quo->status) }}">
                                            {{ \App\Models\Proposal::statusLabel($quo->status) }}
                                        </span>
                                        <x-icon-button as="a" icon="view" href="{{ route('sales.proposals.preview', $quo) }}" target="_blank" title="{{ __('Preview PDF') }}" />
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="rounded-xl border border-dashed border-slate-200 px-4 py-6 text-center dark:border-slate-700">
                                <p class="text-sm text-content-secondary">{{ __('No quotations yet.') }}</p>
                                @canany(['manage-inside-sales', 'manage-sales-leads'])
                                    <a href="{{ route('sales.proposals.create') }}"
                                       class="mt-1 inline-block text-sm font-medium text-accent-600 hover:text-accent-700 dark:text-accent-400 dark:hover:text-accent-300">
                                        {{ __('Create quotation') }}
                                    </a>
                                @endcanany
                            </div>
                        @endif
                    </div>

                    @include('customers.partials.transaction-documents', [
                        'custInvoices' => $custInvoices,
                        'custPos' => $custPos,
                        'custDeliveries' => $custDeliveries,
                        'custPayments' => $custPayments,
                        'typedDocs' => $typedDocs,
                        'canUploadDocs' => $canUploadDocs,
                    ])
                </div>
                @endcanany

                    {{-- Modul popup dokumen (dipakai oleh doc-thumbs.js) --}}
                    @if($canUploadAnyDoc)
                        {{-- Popup upload --}}
                        <div id="doc-upload-modal" class="fixed inset-0 z-[90] {{ $errors->has('file') ? 'doc-open' : 'hidden' }} items-center justify-center bg-slate-950/70 p-4" data-doc-modal>
                            <div class="max-h-full w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl dark:bg-slate-900">
                                <div class="mb-4 flex items-center justify-between">
                                    <div>
                                        <h3 class="text-lg font-bold text-content-primary">{{ __('Upload File') }}</h3>
                                        <p id="doc-upload-target" class="hidden text-xs text-content-secondary"></p>
                                    </div>
                                    <button type="button" data-doc-modal-close aria-label="{{ __('Close') }}"
                                            class="flex h-9 w-9 items-center justify-center rounded-full text-content-secondary hover:bg-slate-100 dark:hover:bg-slate-800">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>
                                <form action="{{ route('customer-documents.store', $customer) }}" method="POST" enctype="multipart/form-data"
                                      x-data="{ dragging: false, fileName: '', formType: '{{ auth()->user()->can('manage-admin') ? old('doc_type', '') : '' }}' }">
                                    @csrf
                                    @can('manage-admin')
                                        <div class="mb-3">
                                            <label class="mb-1 block text-sm font-medium text-content-secondary">{{ __('Document type') }}</label>
                                            <select name="doc_type" id="doc-doc-type" x-model="formType"
                                                    class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                                                <option value="">{{ __('General') }}</option>
                                                <option value="invoice">{{ __('Invoice') }}</option>
                                                <option value="po">{{ __('PO') }}</option>
                                                <option value="payment">{{ __('Payment') }}</option>
                                            </select>
                                        </div>

                                        <div class="mb-3 grid grid-cols-1 gap-3 md:grid-cols-2" x-show="formType !== ''" x-cloak>
                                            <div x-show="formType === 'invoice'">
                                                <label class="mb-1 block text-sm font-medium text-content-secondary">{{ __('Related Invoice') }}</label>
                                                <select name="transaction_id" :disabled="formType !== 'invoice'"
                                                        class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                                                    <option value="">{{ __('Choose invoice') }}</option>
                                                    @foreach($custInvoices as $invoice)
                                                        @if($invoice->status !== 'cancelled')
                                                            <option value="{{ $invoice->id }}">{{ $invoice->invoice_number }}</option>
                                                        @endif
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div x-show="formType === 'po'">
                                                <label class="mb-1 block text-sm font-medium text-content-secondary">{{ __('Related Purchase Order') }}</label>
                                                <select name="transaction_id" :disabled="formType !== 'po'"
                                                        class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                                                    <option value="">{{ __('Choose purchase order') }}</option>
                                                    @foreach($custPos as $order)
                                                        @if($order->status !== 'dibatalkan')
                                                            <option value="{{ $order->id }}">{{ $order->po_number }}</option>
                                                        @endif
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div x-show="formType === 'payment'">
                                                <label class="mb-1 block text-sm font-medium text-content-secondary">{{ __('Related Payment') }}</label>
                                                <select name="transaction_id" :disabled="formType !== 'payment'"
                                                        class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                                                    <option value="">{{ __('Choose payment') }}</option>
                                                    @foreach($custPayments as $payment)
                                                        <option value="{{ $payment->id }}">{{ $payment->invoice?->invoice_number }} · {{ $payment->payment_date?->format('d M Y') }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                    @else
                                        <input type="hidden" name="doc_type" id="doc-doc-type" value="{{ old('doc_type') }}">
                                    @endcan
                                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                                        <div x-show="formType === ''">
                                            <label class="mb-1 block text-sm font-medium text-content-secondary">{{ __('Category') }}</label>
                                            <select name="document_category_id" :disabled="formType !== ''"
                                                    class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                                                <option value="">{{ __('Tanpa Kategori') }}</option>
                                                @foreach(($documentCategories ?? []) as $categoryId => $categoryName)
                                                    <option value="{{ $categoryId }}" @selected((string) old('document_category_id') === (string) $categoryId)>{{ $categoryName }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        @if($customer->projects->isNotEmpty())
                                            <div id="doc-project-field" x-show="formType === ''">
                                                <label class="mb-1 block text-sm font-medium text-content-secondary">{{ __('Project') }}</label>
                                                <select name="project_id" class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                                                    <option value="">{{ __('General') }}</option>
                                                    @foreach($customer->projects as $p)
                                                        <option value="{{ $p->id }}">{{ $p->project_name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        @endif
                                        <div>
                                            <label class="mb-1 block text-sm font-medium text-content-secondary">{{ __('Notes') }}</label>
                                            <input type="text" name="notes" value="{{ old('notes') }}" placeholder="{{ __('Document notes') }}"
                                                   class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                                        </div>
                                    </div>
                                    <div class="relative mt-3 rounded-xl border-2 border-dashed p-4 text-center transition-all duration-200"
                                         :class="dragging ? 'border-accent-500 bg-accent-50 dark:bg-accent-900/40 dark:border-accent-400' : 'border-slate-300 dark:border-slate-600 hover:border-accent-500 hover:bg-accent-50 dark:hover:bg-accent-900/40'"
                                         @dragover.prevent="dragging = true"
                                         @dragenter.prevent="dragging = true"
                                         @dragleave.prevent="dragging = false"
                                         @drop.prevent="dragging = false; if ($event.dataTransfer.files.length) { $refs.fileInput.files = $event.dataTransfer.files; fileName = $event.dataTransfer.files[0].name; }">
                                        <input type="file"
                                               name="file"
                                               x-ref="fileInput"
                                               @change="fileName = $event.target.files.length ? $event.target.files[0].name : ''"
                                               class="absolute inset-0 h-full w-full cursor-pointer opacity-0">
                                        <svg class="mx-auto mb-2 h-8 w-8 text-content-tertiary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                                        </svg>
                                        <p class="text-sm font-medium text-content-secondary">{{ __('Drag & drop files here') }}</p>
                                        <p class="text-xs text-content-tertiary">{{ __('or click to browse') }} · {{ __('Maximum 20MB') }}</p>
                                        <p class="mt-2 text-sm text-content-secondary" x-text="fileName || '{{ __('No file selected') }}'"></p>
                                        @error('file')
                                            <p class="mt-2 text-sm text-red-500">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div class="mt-4 flex justify-end gap-3">
                                        <button type="button" data-doc-modal-close
                                                class="rounded-xl px-5 py-2.5 text-sm font-medium text-content-secondary hover:bg-slate-100 dark:hover:bg-slate-800">
                                            {{ __('Cancel') }}
                                        </button>
                                        <button type="submit" data-doc-upload-submit
                                                :disabled="!fileName"
                                                :class="!fileName ? 'opacity-50 cursor-not-allowed' : ''"
                                                class="group relative overflow-hidden rounded-xl bg-accent-600 px-6 py-2.5 text-sm font-medium text-white transition-all duration-300 hover:bg-accent-700 hover:shadow-xl hover:shadow-accent-500/50 hover:brightness-110 active:scale-95">
                                            {{ __('Upload') }}
                                            <span class="pointer-events-none absolute inset-0 -translate-x-full -skew-x-12 bg-gradient-to-r from-transparent via-white/60 to-transparent transition-transform duration-700 ease-out group-hover:translate-x-full" aria-hidden="true"></span>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endif
                    {{-- Lightbox global dipasang di layout; rename tetap di sini karena khusus halaman ini. --}}

                        {{-- Popup ubah nama --}}
                        <div id="doc-rename-modal" class="fixed inset-0 z-[95] hidden items-center justify-center bg-slate-950/70 p-4" data-doc-modal>
                            <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-2xl dark:bg-slate-900">
                                <h3 class="mb-4 text-lg font-bold text-content-primary">{{ __('Rename') }}</h3>
                                <form id="doc-rename-form" method="POST" action="#">
                                    @csrf @method('PATCH')
                                    <input type="text" name="name" id="doc-rename-input" required maxlength="255"
                                           class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                                    <p class="mt-1 text-xs text-content-tertiary">{{ __('File extension is kept automatically.') }}</p>
                                    <div class="mt-4 flex justify-end gap-3">
                                        <button type="button" data-doc-modal-close
                                                class="rounded-xl px-5 py-2.5 text-sm font-medium text-content-secondary hover:bg-slate-100 dark:hover:bg-slate-800">
                                            {{ __('Cancel') }}
                                        </button>
                                        <button type="submit"
                                                class="rounded-xl bg-accent-600 px-6 py-2.5 text-sm font-medium text-white transition hover:bg-accent-700 active:scale-95">
                                            {{ __('Save') }}
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                {{-- TAB 6: FOLLOW UPS --}}
                @can('view-sales')
                <div x-show="tab === 'followups'" x-transition>
                    <div class="space-y-8">
                        <div>
                            <x-section-header title="{{ __('Follow Up') }}">
                                @if(! $customer->isArchived())
                                    @can('update', $customer)
                                        <x-flow-button as="a" href="{{ route('sales.follow-ups.create', ['customer_id' => $customer->id]) }}"
                                                       icon="phone"
                                                       label="{{ __('Add Follow Up') }}" title="{{ __('Add Follow Up') }}" />
                                    @endcan
                                @endif
                            </x-section-header>
                            @php $followups = $customer->followUps()->with(['creator'])->latest('follow_up_date')->get(); @endphp
                            @if($followups->isNotEmpty())
                                <div class="space-y-3">
                                    @foreach($followups as $fu)
                                        <div class="bg-slate-50 dark:bg-slate-900/50 rounded-xl p-4 border border-slate-200">
                                            <div class="flex items-start justify-between">
                                                <div class="flex-1">
                                                    <p class="text-sm text-content-secondary">{{ $fu->description }}</p>
                                                    <div class="flex gap-3 mt-2 text-xs text-content-tertiary">
                                                        <span>{{ $fu->creator?->name ?? '-' }}</span>
                                                        @if($fu->follow_up_date)
                                                            <span>· {{ $fu->follow_up_date->format('d M Y') }}</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <x-empty-state label="{{ __('follow ups') }}" />
                            @endif
                        </div>
                    </div>
                </div>
                @endcan

                {{-- Panel detail dokumen (dipakai tabel All Documents) --}}
                @include('documents.partials.detail-panel')

                {{-- TAB 10: ACTIVITY --}}
                <div x-show="tab === 'activity'" x-transition>
                    <x-section-header title="{{ __('Activity Timeline') }}" />

                    <div x-data="liveFeed(@js(request()->routeIs('inside-sales.customers.*')
                        ? route('inside-sales.customers.timeline', $customer)
                        : route('customers.timeline', $customer)), 60000)">
                        @include('customers.partials.timeline', ['timeline' => $timeline])
                    </div>
                </div>

            </div>
        </div>

    </div>

    <script>
        function countUp(target, duration = 400) {
            return {
                n: 0,
                init() {
                    if (!target || matchMedia('(prefers-reduced-motion: reduce)').matches) {
                        this.n = target;
                        return;
                    }
                    const t0 = performance.now();
                    const step = (t) => {
                        const p = Math.min((t - t0) / duration, 1);
                        this.n = Math.round(target * (1 - Math.pow(1 - p, 3)));
                        if (p < 1) requestAnimationFrame(step);
                    };
                    requestAnimationFrame(step);
                },
            };
        }

    </script>
    {{-- Thumbnail PDF + popup/filter/preview dokumen (script langsung, bukan @push
         yang ternyata terbuang di komponen layout). --}}
    <script type="module" src="{{ \Illuminate\Support\Facades\Vite::asset('resources/js/doc-thumbs.js') }}"></script>
</x-app-layout>