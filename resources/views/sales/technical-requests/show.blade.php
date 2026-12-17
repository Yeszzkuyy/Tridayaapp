<x-app-layout>
    @php
        $user = auth()->user();
        $fromTasks = $fromTasks ?? false;
        $readOnly = $readOnly ?? false;
        $isSuperAdmin = $user?->hasRole('super-admin') ?? false;
        $isTechnicianArea = $user?->can('view-technician') ?? false;
        $isCoordinator = $user?->hasAnyRole(['lead-technician', 'super-admin']) ?? false;
        $backUrl = $fromTasks
            ? route('teknisi.work.index')
            : ($isTechnicianArea
                ? route('teknisi.requests.index', ['tab' => 'engineer'])
                : route('sales.requests.index', ['tab' => 'engineer']));
        $leadLabel = $technicalRequest->lead?->customer?->name ?? __('Lead').' #'.$technicalRequest->lead_id;
        $customer = $technicalRequest->lead?->customer;
        $displayLocation = $technicalRequest->location ?: $customer?->address;
        $displayPicName = $technicalRequest->pic_contact_name ?: $customer?->picName();
        $displayPicPhone = $technicalRequest->pic_contact_phone ?: ($customer?->whatsapp ?: $customer?->phone);
        $attachmentName = $technicalRequest->attachment_path
            ? preg_replace('/^\d+_/', '', basename($technicalRequest->attachment_path))
            : null;
        $statusColors = [
            'waiting_lead' => 'bg-slate-200 text-slate-700 dark:bg-slate-600 dark:text-slate-200',
            'accepted' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
            'rejected' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
            'assigned' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300',
            'in_progress' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
            'completed' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
            'cancelled' => 'bg-slate-200 text-slate-500 dark:bg-slate-600 dark:text-slate-300',
        ];
        $canReview = $isCoordinator && $technicalRequest->status === 'waiting_lead';
        $canAssign = $isCoordinator && in_array($technicalRequest->status, ['accepted', 'assigned'], true);
        $canWork = ($isSuperAdmin || $isCoordinator || $technicalRequest->isAssignedTo($user))
            && in_array($technicalRequest->status, ['assigned', 'in_progress'], true);
        $canCancel = ! in_array($technicalRequest->status, ['completed', 'cancelled'], true)
            && ((int) $technicalRequest->requested_by === (int) $user?->id || $user?->can('manage-sales-leads'));
        $canCreateQuotation = $technicalRequest->status === 'completed'
            && (($user?->can('manage-inside-sales') ?? false) || ($user?->can('manage-sales-leads') ?? false));
        $hasSidebarActions = ! $readOnly && ($canReview || $canCancel || $canCreateQuotation || $canWork);
        $hasWorkDetails = collect([
            $technicalRequest->purpose,
            $displayLocation,
            $displayPicName,
            $displayPicPhone,
            $technicalRequest->requirement,
            $technicalRequest->problem_description,
            $technicalRequest->scope,
            $technicalRequest->notes,
        ])->contains(fn ($value) => filled($value));
        $survey = $technicalRequest->survey;
        $surveyHasReport = $survey?->hasReport() ?? false;
        $installation = $technicalRequest->installation;
        $installationHasReport = $installation?->hasReport() ?? false;
        $progressFiles = $technicalRequest->progressFiles;
        $nextStep = collect($workflow['steps'])->first(fn (array $step) => ! $step['done']);
    @endphp

    <div class="px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-6xl">
            {{-- Header: identitas tugas, bukan kartu --}}
            <div class="flex items-start gap-3">
                <x-back-button href="{{ $backUrl }}" />
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-lg bg-accent-50 px-2.5 py-1 text-xs font-semibold text-accent-700 dark:bg-accent-500/15 dark:text-accent-300">
                            {{ \App\Models\TechnicalRequest::typeLabel($technicalRequest->request_type) }}
                        </span>
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusColors[$technicalRequest->status] ?? 'bg-slate-200 text-slate-700' }}">
                            {{ \App\Models\TechnicalRequest::statusLabel($technicalRequest->status) }}
                        </span>
                        @if($technicalRequest->priority === 'urgent')
                            <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700 dark:bg-red-900/40 dark:text-red-300">{{ __('Urgent') }}</span>
                        @endif
                        <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 dark:bg-slate-700 dark:text-slate-300">#{{ $technicalRequest->id }}</span>
                    </div>

                    <h1 class="mt-2 break-words text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-3xl">
                        {{ $technicalRequest->title }}
                    </h1>

                    <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-slate-500 dark:text-slate-400">
                        <span class="font-medium text-slate-700 dark:text-slate-200">{{ $leadLabel }}</span>
                        @if($displayLocation)
                            <span class="text-slate-300 dark:text-slate-600" aria-hidden="true">/</span>
                            <span class="min-w-0 truncate">{{ $displayLocation }}</span>
                        @endif
                    </p>
                </div>
            </div>

            {{-- Workflow: strip tipis, bukan kartu bertumpuk --}}
            <section class="mt-5 border-y border-slate-200 py-4 dark:border-slate-700" aria-labelledby="field-job-workflow-heading">
                <div class="flex items-center justify-between gap-3">
                    <h2 id="field-job-workflow-heading" class="text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Workflow Progress') }}</h2>
                    <span class="shrink-0 text-xs font-semibold tabular-nums text-slate-500 dark:text-slate-400">
                        {{ $workflow['done'] }}/{{ $workflow['total'] }} {{ __('steps completed') }}
                    </span>
                </div>

                <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-700"
                     role="progressbar"
                     aria-valuenow="{{ $workflow['progress'] }}"
                     aria-valuemin="0"
                     aria-valuemax="100"
                     aria-label="{{ __('Workflow Progress') }}">
                    <div class="h-full rounded-full bg-accent-600 transition-all duration-500" style="width: {{ $workflow['progress'] }}%"></div>
                </div>

                <ol class="mt-4 space-y-0 sm:flex sm:items-start">
                    @foreach($workflow['steps'] as $index => $step)
                        @php $isCurrent = $nextStep !== null && $nextStep['key'] === $step['key']; @endphp
                        <li class="relative flex flex-1 gap-3 pb-4 last:pb-0 sm:block sm:gap-0 sm:pb-0">
                            @unless($loop->last)
                                <span class="absolute bottom-0 left-[11px] top-6 w-0.5 bg-slate-200 dark:bg-slate-700 sm:hidden" aria-hidden="true"></span>
                            @endunless

                            <div class="relative z-10 flex items-center sm:w-full">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-bold {{ $step['done']
                                    ? 'bg-green-500 text-white'
                                    : ($isCurrent
                                        ? 'bg-accent-600 text-white ring-4 ring-accent-100 dark:ring-accent-500/20'
                                        : 'bg-slate-200 text-slate-500 dark:bg-slate-700 dark:text-slate-300') }}">
                                    @if($step['done'])
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                    @else
                                        {{ $index + 1 }}
                                    @endif
                                </span>

                                @unless($loop->last)
                                    <span class="hidden h-0.5 flex-1 sm:block {{ $step['done'] ? 'bg-green-400 dark:bg-green-500/60' : 'bg-slate-200 dark:bg-slate-700' }}" aria-hidden="true"></span>
                                @endunless
                            </div>

                            <p class="min-w-0 text-xs font-semibold leading-tight sm:mt-2 sm:pr-2 {{ $step['done']
                                ? 'text-slate-700 dark:text-slate-200'
                                : ($isCurrent ? 'text-accent-700 dark:text-accent-300' : 'text-slate-500 dark:text-slate-400') }}">
                                {{ $step['label'] }}
                            </p>
                        </li>
                    @endforeach
                </ol>

                @if($nextStep)
                    <p class="mt-3 flex items-start gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                        <x-icon name="clock" class="mt-px h-3.5 w-3.5 shrink-0" />
                        <span><span class="font-semibold text-slate-600 dark:text-slate-300">{{ __('Next step') }}:</span> {{ $nextStep['detail'] }}</span>
                    </p>
                @else
                    <p class="mt-3 flex items-center gap-1.5 text-xs font-medium text-green-600 dark:text-green-400">
                        <x-icon name="check-circle" class="h-3.5 w-3.5 shrink-0" />
                        {{ __('All steps completed') }}
                    </p>
                @endif
            </section>

            @if($fromTasks && $readOnly)
                <div class="mt-4 flex items-start gap-3 rounded-xl border border-accent-200 bg-accent-50 px-4 py-3 dark:border-accent-500/30 dark:bg-accent-500/10">
                    <x-icon name="eye" class="mt-0.5 h-4 w-4 shrink-0 text-accent-600 dark:text-accent-300" />
                    <div>
                        <p class="text-sm font-semibold text-accent-800 dark:text-accent-200">{{ __('Read-only task view') }}</p>
                        <p class="mt-0.5 text-sm leading-5 text-accent-700 dark:text-accent-300">
                            {{ __('This task is read-only. Contact your Lead Technician to change the schedule or assignment.') }}
                        </p>
                    </div>
                </div>
            @endif

            <div class="mt-5 grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
                <main class="min-w-0 space-y-6">
                    {{-- Assign: hanya Lead Engineer, satu-satunya input jam --}}
                    @if($canAssign)
                        @php
                            $supportOptions = $technicians
                                ->map(fn ($tech) => ['id' => (int) $tech->id, 'name' => $tech->name])
                                ->values();
                            $selectedSupportIds = $technicalRequest->supportUsers
                                ->pluck('id')
                                ->map(fn ($id) => (int) $id)
                                ->values();
                        @endphp
                        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800" aria-labelledby="technical-request-assign-heading">
                            <div>
                                <h2 id="technical-request-assign-heading" class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ __('Atur Penugasan') }}</h2>
                                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Pilih PIC Engineer, jam, dan support engineer.') }}</p>
                            </div>

                            <form action="{{ route('sales.technical-requests.assign', $technicalRequest) }}" method="POST"
                                  class="mt-4" data-loading-text="{{ __('Assigning…') }}"
                                  x-data="{
                                      mainId: @js((int) old('technician_id', $technicalRequest->assigned_technician_id) ?: null),
                                      supportOpen: false,
                                      supportQuery: '',
                                      supportIds: @js($selectedSupportIds),
                                      supportOptions: @js($supportOptions),
                                      get filteredSupports() {
                                          const q = this.supportQuery.toLowerCase().trim();
                                          return this.supportOptions.filter(t => Number(t.id) !== Number(this.mainId) && (!q || t.name.toLowerCase().includes(q)));
                                      },
                                      get supportSummary() {
                                          const names = this.supportIds.map(id => this.supportOptions.find(t => Number(t.id) === Number(id))?.name).filter(Boolean);
                                          return names.length ? names.join(', ') : '{{ __('Choose support engineers (optional)') }}';
                                      },
                                      syncMain() {
                                          this.supportIds = this.supportIds.filter(id => Number(id) !== Number(this.mainId));
                                      },
                                      toggleSupport(id) {
                                          const i = this.supportIds.indexOf(id);
                                          if (i === -1) this.supportIds.push(id); else this.supportIds.splice(i, 1);
                                      }
                                  }">
                                @csrf
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('PIC Engineer') }} <span class="text-red-500" aria-hidden="true">*</span></label>
                                        <select name="technician_id" x-model.number="mainId" @change="syncMain()" required
                                                class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                                            <option value="">{{ __('-- Select Technician --') }}</option>
                                            @foreach($technicians as $tech)
                                                <option value="{{ $tech->id }}">{{ $tech->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('technician_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">
                                            {{ __('Jam') }} <span class="text-slate-400">({{ __('Optional') }})</span>
                                        </label>
                                        <input type="time" name="target_time"
                                               value="{{ old('target_time', $technicalRequest->target_time ? substr((string) $technicalRequest->target_time, 0, 5) : '') }}"
                                               ondblclick="try { this.showPicker() } catch (e) {}"
                                               title="{{ __('Double-click to open the time picker') }}"
                                               class="h-10 w-32 rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                                        @error('target_time') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Support Technicians') }}</label>
                                        <div class="relative" @click.outside="supportOpen = false">
                                            <button type="button" @click="supportOpen = !supportOpen"
                                                    class="flex w-full items-center justify-between gap-2 rounded-xl border border-slate-300 bg-white px-3 py-2 text-left text-sm dark:border-slate-600 dark:bg-slate-800 focus:border-accent-500 focus:ring-accent-500">
                                                <span class="truncate" :class="supportIds.length ? 'text-slate-800 dark:text-slate-100' : 'text-slate-400'" x-text="supportSummary"></span>
                                                <svg class="h-4 w-4 shrink-0 text-slate-400" :class="supportOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                                            </button>

                                            <div x-show="supportOpen" x-cloak x-transition
                                                 class="absolute z-30 mt-1 w-full rounded-xl border border-slate-200 bg-white shadow-lg dark:border-slate-600 dark:bg-slate-800">
                                                <div class="p-2">
                                                    <input type="text" x-model="supportQuery" placeholder="{{ __('Search support engineer...') }}"
                                                           class="w-full rounded-lg border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-200">
                                                </div>
                                                <div class="max-h-52 overflow-y-auto pb-1">
                                                    <template x-for="tech in filteredSupports" :key="tech.id">
                                                        <label class="flex cursor-pointer items-center gap-2.5 px-3 py-2 text-sm text-slate-700 transition hover:bg-accent-50 dark:text-slate-200 dark:hover:bg-slate-700">
                                                            <input type="checkbox" :value="tech.id" :checked="supportIds.includes(tech.id)"
                                                                   @change="toggleSupport(tech.id)"
                                                                   class="rounded border-slate-300 text-accent-600 focus:ring-accent-500">
                                                            <span class="truncate" x-text="tech.name"></span>
                                                        </label>
                                                    </template>
                                                    <p x-show="filteredSupports.length === 0" class="px-3 py-2 text-sm text-slate-400">{{ __('No results.') }}</p>
                                                </div>
                                            </div>

                                            <input type="hidden" name="support_present" value="1">
                                            <template x-for="id in supportIds" :key="id">
                                                <input type="hidden" name="support_ids[]" :value="id">
                                            </template>
                                        </div>
                                        @error('support_ids') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                                        @error('support_ids.*') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                                    </div>
                                </div>

                                <div class="mt-4 flex justify-end">
                                    <x-primary-button>{{ __('Save Assignment') }}</x-primary-button>
                                </div>
                            </form>
                        </section>
                    @endif

                    {{-- Detail request + pekerjaan, digabung agar tidak jadi kartu bertumpuk --}}
                    @if($customer || $hasWorkDetails)
                        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800" aria-labelledby="technical-request-details-heading">
                            <h2 id="technical-request-details-heading" class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ __('Request details') }}</h2>

                            <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                                <div class="min-w-0">
                                    <dt class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Customer') }}</dt>
                                    <dd class="mt-1 font-semibold text-slate-900 dark:text-slate-100">{{ $customer?->name ?? $leadLabel }}</dd>
                                    @if($customer?->company && $customer->company !== $customer->name)
                                        <dd class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ $customer->company }}</dd>
                                    @endif
                                </div>

                                <div class="min-w-0">
                                    <dt class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Location') }}</dt>
                                    <dd class="mt-1 text-sm text-slate-700 dark:text-slate-200">
                                        @if($displayLocation)
                                            <x-location-link :location="$displayLocation" />
                                        @else
                                            -
                                        @endif
                                    </dd>
                                </div>

                                <div class="min-w-0">
                                    <dt class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('PIC Contact') }}</dt>
                                    <dd class="mt-1 text-sm text-slate-700 dark:text-slate-200">
                                        {{ $displayPicName ?: '-' }}
                                        @if($displayPicPhone)
                                            <span class="text-slate-300 dark:text-slate-600" aria-hidden="true">/</span>
                                            <a href="tel:{{ $displayPicPhone }}" class="font-medium text-accent-600 hover:underline dark:text-accent-400">{{ $displayPicPhone }}</a>
                                        @endif
                                    </dd>
                                </div>

                                @if($customer && ($customer->phone || $customer->whatsapp || $customer->email))
                                    <div class="min-w-0">
                                        <dt class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Customer Contact') }}</dt>
                                        <dd class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-slate-700 dark:text-slate-200">
                                            @if($customer->phone || $customer->whatsapp)
                                                <a href="tel:{{ $customer->whatsapp ?: $customer->phone }}" class="font-medium text-accent-600 hover:underline dark:text-accent-400">
                                                    {{ $customer->whatsapp ?: $customer->phone }}
                                                </a>
                                            @endif
                                            @if($customer->email)
                                                <span class="text-slate-300 dark:text-slate-600" aria-hidden="true">/</span>
                                                <a href="mailto:{{ $customer->email }}" class="break-all font-medium text-accent-600 hover:underline dark:text-accent-400">{{ $customer->email }}</a>
                                            @endif
                                        </dd>
                                    </div>
                                @endif
                            </dl>

                            @if($technicalRequest->purpose || $technicalRequest->requirement || $technicalRequest->problem_description || $technicalRequest->scope || $technicalRequest->notes)
                                <div class="mt-5 border-t border-slate-200 pt-4 dark:border-slate-700">
                                    <h3 class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Work details') }}</h3>

                                    <div class="mt-3 grid grid-cols-1 gap-4 text-sm md:grid-cols-2">
                                        @if($technicalRequest->purpose)
                                            <div class="md:col-span-2">
                                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Purpose') }}</p>
                                                <p class="mt-1 whitespace-pre-wrap leading-6 text-slate-700 dark:text-slate-200">{{ $technicalRequest->purpose }}</p>
                                            </div>
                                        @endif
                                        @if($technicalRequest->requirement)
                                            <div>
                                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Requirement') }}</p>
                                                <p class="mt-1 whitespace-pre-wrap leading-6 text-slate-700 dark:text-slate-200">{{ $technicalRequest->requirement }}</p>
                                            </div>
                                        @endif
                                        @if($technicalRequest->problem_description)
                                            <div>
                                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Problem Description') }}</p>
                                                <p class="mt-1 whitespace-pre-wrap leading-6 text-slate-700 dark:text-slate-200">{{ $technicalRequest->problem_description }}</p>
                                            </div>
                                        @endif
                                        @if($technicalRequest->scope)
                                            <div>
                                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Scope') }}</p>
                                                <p class="mt-1 whitespace-pre-wrap leading-6 text-slate-700 dark:text-slate-200">{{ $technicalRequest->scope }}</p>
                                            </div>
                                        @endif
                                        @if($technicalRequest->notes)
                                            <div class="md:col-span-2">
                                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Notes') }}</p>
                                                <p class="mt-1 whitespace-pre-wrap leading-6 text-slate-700 dark:text-slate-200">{{ $technicalRequest->notes }}</p>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </section>
                    @endif

                    {{-- Progress files: pekerjaan utama engineer --}}
                    @if($progressFiles->isNotEmpty() || $canWork)
                        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800" aria-labelledby="technical-request-progress-files-heading">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h2 id="technical-request-progress-files-heading" class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ __('Progress Files') }}</h2>
                                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Photos, reports, or field documents from the engineer.') }}</p>
                                </div>
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold tabular-nums text-slate-600 dark:bg-slate-700 dark:text-slate-300">
                                    {{ $progressFiles->count() }} {{ __('files') }}
                                </span>
                            </div>

                            @if($canWork)
                                <form action="{{ route('sales.technical-requests.progress', $technicalRequest) }}" method="POST" enctype="multipart/form-data"
                                      class="mt-4" data-loading-text="{{ __('Uploading…') }}"
                                      x-data="{ files: [], get totalSize() { return this.files.reduce((sum, file) => sum + file.size, 0); }, get tooLarge() { return this.totalSize > 20 * 1024 * 1024; } }">
                                    @csrf
                                    <label for="progress-files" class="group flex cursor-pointer flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50/70 px-4 py-6 text-center transition hover:border-accent-500 hover:bg-accent-50/50 dark:border-slate-600 dark:bg-slate-900/30 dark:hover:border-accent-500 dark:hover:bg-accent-500/10">
                                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-accent-600 shadow-sm dark:bg-slate-800 dark:text-accent-300">
                                            <x-icon name="file-plus" class="h-5 w-5" />
                                        </span>
                                        <span class="mt-2 text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Choose files') }}</span>
                                        <span class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ __('Up to 5 files, 4 MB each.') }}</span>
                                    </label>
                                    <input id="progress-files" type="file" name="files[]" multiple required
                                           accept=".pdf,.jpg,.jpeg,.png,.gif,.webp,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.rar,.txt,.csv"
                                           class="sr-only" x-ref="files"
                                           x-on:change="files = Array.from($event.target.files).map(file => ({ name: file.name, size: file.size }))">

                                    <template x-if="files.length">
                                        <div class="mt-3">
                                            <div class="flex items-center justify-between gap-2">
                                                <p class="text-xs font-semibold text-slate-600 dark:text-slate-300">{{ __('Selected files') }}</p>
                                                <button type="button" class="text-xs font-semibold text-slate-400 transition hover:text-red-500"
                                                        x-on:click="files = []; $refs.files.value = ''">{{ __('Clear all') }}</button>
                                            </div>
                                            <ul class="mt-2 space-y-1.5">
                                                <template x-for="(file, index) in files" :key="index">
                                                    <li class="flex items-center justify-between gap-3 rounded-lg bg-slate-50 px-3 py-2 text-xs dark:bg-slate-900/40">
                                                        <span class="truncate font-medium text-slate-700 dark:text-slate-200" x-text="file.name"></span>
                                                        <span class="shrink-0 tabular-nums text-slate-400" x-text="(file.size / 1024 / 1024).toFixed(1) + ' MB'"></span>
                                                    </li>
                                                </template>
                                            </ul>
                                        </div>
                                    </template>

                                    <p x-show="tooLarge" x-cloak class="mt-2 text-xs font-medium text-red-500">
                                        {{ __('Total file size must not exceed 20 MB.') }}
                                    </p>

                                    <div class="mt-3 flex justify-end">
                                        <x-icon-button type="submit" icon="upload" label="{{ __('Upload') }}" title="{{ __('Upload') }}" x-bind:disabled="tooLarge" />
                                    </div>
                                    @error('files') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                                    @error('files.*') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                                </form>
                            @endif

                            @if($progressFiles->isEmpty())
                                <div class="mt-4 flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 px-4 py-8 text-center dark:border-slate-700">
                                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-400 dark:bg-slate-700 dark:text-slate-300">
                                        <x-icon name="file-text" class="h-5 w-5" />
                                    </span>
                                    <p class="mt-3 text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('No progress files yet.') }}</p>
                                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Progress files uploaded by the engineer will appear here.') }}</p>
                                </div>
                            @else
                                <ul class="mt-4 divide-y divide-slate-100 dark:divide-slate-700/60">
                                    @foreach($progressFiles as $file)
                                        @php
                                            $previewUrl = $fromTasks
                                                ? route('teknisi.technical-requests.progress-file.preview', [$technicalRequest, $file])
                                                : route('sales.technical-requests.progress-file.preview', [$technicalRequest, $file]);
                                            $downloadUrl = $fromTasks
                                                ? route('teknisi.technical-requests.progress-file', [$technicalRequest, $file])
                                                : route('sales.technical-requests.progress-file', [$technicalRequest, $file]);
                                        @endphp
                                        <li class="flex flex-col gap-3 py-3 sm:flex-row sm:items-center sm:gap-4">
                                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500 dark:bg-slate-700 dark:text-slate-300">
                                                <x-icon name="file-text" class="h-5 w-5" />
                                            </span>
                                            <div class="min-w-0 flex-1">
                                                <p class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $file->file_name }}</p>
                                                <p class="mt-0.5 flex flex-wrap items-center gap-x-1.5 text-xs text-slate-500 dark:text-slate-400">
                                                    <span>{{ $file->humanSize() }}</span>
                                                    <span class="text-slate-400 dark:text-slate-500" aria-hidden="true">•</span>
                                                    <span>{{ $file->uploader?->name ?? __('System') }}</span>
                                                    <span class="text-slate-400 dark:text-slate-500" aria-hidden="true">•</span>
                                                    <span>{{ $file->created_at?->format('d M Y H:i') }}</span>
                                                </p>
                                            </div>
                                            <div class="flex shrink-0 items-center gap-2">
                                                <x-file-preview :url="$previewUrl" :download="$downloadUrl" :name="$file->file_name" />
                                                <x-icon-button as="a" icon="download" href="{{ $downloadUrl }}" title="{{ __('Download') }}" />
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </section>
                    @endif

                    {{-- Keterangan pekerjaan: hasil tersimpan tampil terpisah --}}
                    @if($technicalRequest->resultNotes->isNotEmpty() || filled($technicalRequest->technical_result) || $canWork)
                        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800" aria-labelledby="technical-request-result-heading">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h2 id="technical-request-result-heading" class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ __('Keterangan') }}</h2>
                                @if(filled($technicalRequest->technical_result))
                                    <span class="inline-flex items-center gap-1 rounded-full bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-700 dark:bg-green-900/30 dark:text-green-300">
                                        <x-icon name="check-circle" class="h-3.5 w-3.5" />
                                        {{ __('Tersimpan') }}
                                    </span>
                                @endif
                            </div>

                            @if($technicalRequest->resultNotes->isNotEmpty())
                                <ol class="mt-3 space-y-2">
                                    @foreach($technicalRequest->resultNotes as $note)
                                        @php
                                            $canManageNote = $isSuperAdmin
                                                || $isCoordinator
                                                || (int) $note->user_id === (int) $user?->id
                                                || $technicalRequest->isAssignedTo($user);
                                        @endphp
                                        <li class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-600 dark:bg-slate-700/40"
                                            x-data="{ editing: false }">
                                            <div class="flex flex-wrap items-start justify-between gap-x-3 gap-y-2">
                                                <div class="min-w-0">
                                                    <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">{{ $note->author?->name ?? __('System') }}</p>
                                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $note->created_at?->format('d M Y H:i') }}</p>
                                                </div>
                                                @if($canManageNote)
                                                    <div class="flex shrink-0 items-center gap-1.5">
                                                        <button type="button" x-show="!editing" @click="editing = true"
                                                                class="rounded-lg px-2 py-1 text-xs font-semibold text-accent-600 transition hover:bg-accent-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-500 dark:text-accent-400 dark:hover:bg-accent-500/10">
                                                            {{ __('Edit') }}
                                                        </button>
                                                        <form action="{{ route('sales.technical-requests.notes.destroy', [$technicalRequest, $note]) }}" method="POST"
                                                              data-confirm="{{ __('Delete this note?') }}" data-confirm-tone="danger">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit"
                                                                    class="rounded-lg px-2 py-1 text-xs font-semibold text-red-600 transition hover:bg-red-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 dark:text-red-400 dark:hover:bg-red-500/10">
                                                                {{ __('Delete') }}
                                                            </button>
                                                        </form>
                                                    </div>
                                                @endif
                                            </div>

                                            <p x-show="!editing" class="mt-1 whitespace-pre-wrap text-sm leading-6 text-slate-700 dark:text-slate-200">{{ $note->body }}</p>

                                            @if($canManageNote)
                                                <form x-show="editing" x-cloak
                                                      action="{{ route('sales.technical-requests.notes.update', [$technicalRequest, $note]) }}"
                                                      method="POST" class="mt-2"
                                                      data-loading-text="{{ __('Saving…') }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <textarea name="body" rows="3" required
                                                              aria-label="{{ __('Edit') }}"
                                                              class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">{{ $note->body }}</textarea>
                                                    <div class="mt-2 flex justify-end gap-2">
                                                        <button type="button" @click="editing = false"
                                                                class="inline-flex h-9 items-center justify-center rounded-xl px-3 text-xs font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700">
                                                            {{ __('Cancel') }}
                                                        </button>
                                                        <x-primary-button class="!h-9 !px-3 !text-xs">{{ __('Save') }}</x-primary-button>
                                                    </div>
                                                </form>
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                            @elseif(filled($technicalRequest->technical_result))
                                <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-600 dark:bg-slate-700/40">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('Keterangan tersimpan') }}</p>
                                    <p class="mt-1 whitespace-pre-wrap text-sm leading-6 text-slate-700 dark:text-slate-200">{{ $technicalRequest->technical_result }}</p>
                                </div>
                            @endif

                            @if($canWork)
                                <form action="{{ route('sales.technical-requests.result', $technicalRequest) }}" method="POST"
                                      class="mt-4"
                                      data-loading-text="{{ __('Saving…') }}">
                                    @csrf
                                    <label for="technical-result" class="mb-1 block text-xs font-semibold text-slate-500 dark:text-slate-400">
                                        {{ ($technicalRequest->resultNotes->isNotEmpty() || filled($technicalRequest->technical_result)) ? __('Tambah keterangan') : __('Keterangan') }}
                                    </label>
                                    <textarea id="technical-result" name="technical_result" rows="4" required
                                              aria-label="{{ __('Keterangan') }}"
                                              class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">{{ old('technical_result') }}</textarea>
                                    @error('technical_result') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                                    <div class="mt-2 flex justify-end">
                                        <x-primary-button>{{ __('Simpan Keterangan') }}</x-primary-button>
                                    </div>
                                </form>
                            @endif
                        </section>
                    @endif

                    {{-- Dokumen terkait: satu daftar, bukan tiga kartu --}}
                    @if($technicalRequest->attachment_path || $survey || $installation)
                        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800" aria-labelledby="technical-request-documents-heading">
                            <h2 id="technical-request-documents-heading" class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ __('Documents') }}</h2>

                            <ul class="mt-3 divide-y divide-slate-100 dark:divide-slate-700/60">
                                @if($technicalRequest->attachment_path)
                                    <li class="flex flex-col gap-3 py-3 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="min-w-0">
                                            <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $attachmentName }}</p>
                                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ __('Attachment') }}</p>
                                        </div>
                                        <div class="flex shrink-0 items-center gap-2">
                                            <x-file-preview
                                                :url="$fromTasks ? route('teknisi.technical-requests.attachment.preview', $technicalRequest) : route('sales.technical-requests.attachment.preview', $technicalRequest)"
                                                :download="$fromTasks ? route('teknisi.technical-requests.attachment', $technicalRequest) : route('sales.technical-requests.attachment', $technicalRequest)"
                                                :name="$attachmentName" />
                                            <x-icon-button as="a" icon="download" href="{{ $fromTasks ? route('teknisi.technical-requests.attachment', $technicalRequest) : route('sales.technical-requests.attachment', $technicalRequest) }}" title="{{ __('Download Attachment') }}" />
                                        </div>
                                    </li>
                                @endif

                                @if($survey)
                                    <li class="flex flex-col gap-3 py-3 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="min-w-0">
                                            <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $survey->title }}</p>
                                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                                {{ __('Related Survey') }}
                                                <span class="text-slate-300 dark:text-slate-600" aria-hidden="true">/</span>
                                                {{ $surveyHasReport ? __('Report has been uploaded') : __('Report not uploaded yet') }}
                                            </p>
                                        </div>
                                        <x-icon-button as="a" icon="view" href="{{ route('teknisi.surveys.show', $survey) }}" label="{{ __('View') }}" title="{{ $survey->title }}" class="shrink-0" />
                                    </li>
                                @endif

                                @if($installation)
                                    <li class="flex flex-col gap-3 py-3 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="min-w-0">
                                            <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Related Installation') }}</p>
                                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                                {{ $installationHasReport ? __('Report has been uploaded') : __('Report not uploaded yet') }}
                                                <span class="text-slate-300 dark:text-slate-600" aria-hidden="true">/</span>
                                                {{ $installation->isBastReady() ? __('BAST signed') : __('BAST not signed yet') }}
                                            </p>
                                        </div>
                                        <x-icon-button as="a" icon="view" href="{{ $fromTasks ? route('teknisi.instalasis.show', $installation) : route('sales.installations.show', $installation) }}" label="{{ __('Installation Detail') }}" title="{{ __('Installation Detail') }}" class="shrink-0" />
                                    </li>
                                @endif
                            </ul>
                        </section>
                    @endif
                </main>

                <aside class="space-y-4 self-start lg:sticky lg:top-6">
                    {{-- Penugasan: ringkas, tanpa kotak-kotak kecil --}}
                    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800" aria-labelledby="technical-request-assignment-heading">
                        <h2 id="technical-request-assignment-heading" class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Penugasan') }}</h2>

                        <dl class="mt-2 divide-y divide-slate-100 text-sm dark:divide-slate-700/60">
                            <div class="flex items-start justify-between gap-3 py-2.5">
                                <dt class="shrink-0 text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Diminta oleh') }}</dt>
                                <dd class="min-w-0 text-right font-medium text-slate-800 dark:text-slate-100">{{ $technicalRequest->requester?->name ?? '-' }}</dd>
                            </div>
                            <div class="flex items-start justify-between gap-3 py-2.5">
                                <dt class="shrink-0 text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('PIC Engineer') }}</dt>
                                <dd class="flex min-w-0 items-center justify-end gap-2 text-right font-medium text-slate-800 dark:text-slate-100">
                                    @if($technicalRequest->technician)
                                        <x-user-avatar :user="$technicalRequest->technician" size="h-6 w-6" text="text-[9px]" :clickable="false" />
                                        <span class="truncate">{{ $technicalRequest->technician->name }}</span>
                                    @else
                                        <span class="text-slate-400">{{ __('Not assigned yet') }}</span>
                                    @endif
                                </dd>
                            </div>
                            <div class="flex items-start justify-between gap-3 py-2.5">
                                <dt class="shrink-0 text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Support') }}</dt>
                                <dd class="min-w-0 text-right text-slate-700 dark:text-slate-200">
                                    {{ $technicalRequest->supportUsers->isNotEmpty() ? $technicalRequest->supportUsers->pluck('name')->implode(', ') : '-' }}
                                </dd>
                            </div>
                            <div class="flex items-start justify-between gap-3 py-2.5">
                                <dt class="shrink-0 text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Jam') }}</dt>
                                <dd class="text-right font-medium tabular-nums text-slate-800 dark:text-slate-100">
                                    {{ $technicalRequest->target_time ? substr((string) $technicalRequest->target_time, 0, 5) : '-' }}
                                </dd>
                            </div>
                            <div class="flex items-start justify-between gap-3 py-2.5">
                                <dt class="shrink-0 text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Created') }}</dt>
                                <dd class="text-right text-slate-700 dark:text-slate-200">{{ $technicalRequest->created_at?->format('d M Y H:i') ?? '-' }}</dd>
                            </div>
                            @if($technicalRequest->completed_at)
                                <div class="flex items-start justify-between gap-3 py-2.5">
                                    <dt class="shrink-0 text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Completed') }}</dt>
                                    <dd class="text-right text-slate-700 dark:text-slate-200">{{ $technicalRequest->completed_at->format('d M Y H:i') }}</dd>
                                </div>
                            @endif
                        </dl>

                        @if(! $technicalRequest->target_time)
                            <p class="mt-2 text-[11px] leading-relaxed text-slate-400">{{ __('Diisi Lead Engineer saat assign') }}</p>
                        @endif
                    </section>

                    {{-- Aksi: hanya aksi yang tidak butuh form lebar --}}
                    @if($hasSidebarActions)
                        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800" aria-labelledby="technical-request-actions-heading">
                            <h2 id="technical-request-actions-heading" class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Request actions') }}</h2>

                            <div class="mt-3 space-y-2">
                                @if($canReview)
                                    <div class="flex flex-wrap gap-2">
                                        <form action="{{ route('sales.technical-requests.review', $technicalRequest) }}" method="POST" class="inline" data-loading-text="{{ __('Processing…') }}">
                                            @csrf
                                            <input type="hidden" name="decision" value="accepted">
                                            <x-icon-button type="submit" icon="sparkles" label="{{ __('Accept') }}" title="{{ __('Accept') }}" />
                                        </form>
                                        <form action="{{ route('sales.technical-requests.review', $technicalRequest) }}" method="POST" class="inline" data-loading-text="{{ __('Processing…') }}"
                                              data-confirm="{{ __('Reject this request?') }}" data-confirm-tone="danger">
                                            @csrf
                                            <input type="hidden" name="decision" value="rejected">
                                            <x-icon-button type="submit" icon="delete" label="{{ __('Reject') }}" title="{{ __('Reject') }}" />
                                        </form>
                                    </div>
                                @endif

                                @if($canWork)
                                    <form action="{{ route('sales.technical-requests.complete', $technicalRequest) }}" method="POST" data-loading-text="{{ __('Completing…') }}"
                                          data-confirm="{{ __('Complete this job?') }}" data-confirm-tone="success">
                                        @csrf
                                        <x-icon-button type="submit" icon="sparkles" label="{{ __('Complete') }}" title="{{ __('Complete') }}" />
                                    </form>
                                @endif

                                @if($canCancel)
                                    <form action="{{ route('sales.technical-requests.cancel', $technicalRequest) }}" method="POST" data-loading-text="{{ __('Cancelling…') }}"
                                          data-confirm="{{ __('Cancel this request?') }}" data-confirm-tone="danger">
                                        @csrf
                                        <x-icon-button type="submit" icon="delete" label="{{ __('Cancel') }}" title="{{ __('Cancel') }}" />
                                    </form>
                                @endif

                                @if($canCreateQuotation)
                                    <x-icon-button as="a" icon="add" href="{{ route('sales.proposals.create', ['lead_id' => $technicalRequest->lead_id]) }}" label="{{ __('Create Quotation') }}" title="{{ __('Create Quotation') }}" />
                                @endif
                            </div>
                        </section>
                    @endif
                </aside>
            </div>
        </div>
    </div>
</x-app-layout>
