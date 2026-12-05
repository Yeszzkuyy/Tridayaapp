@php
    $companyStyles = [
        'NTI' => 'bg-sky-500 text-white',
        'MGK' => 'bg-blue-900 text-white',
        'TPS' => 'bg-red-500 text-white',
        'WANI' => 'bg-orange-500 text-white',
        'ALL' => 'bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-200',
    ];
    $userOptions = $users
        ->map(fn ($user) => [
            'value' => (string) $user->id,
            'label' => $user->name.($user->email ? ' - '.$user->email : ''),
        ])
        ->all();
@endphp

<x-app-layout>
    <div class="mb-6 flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">{{ __('Spreadsheet & API Settings') }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Google Sheets connection and Sales x company mapping for quotation numbering.') }}</p>
        </div>
        <x-back-button :href="route('inside-sales.dashboard')" :label="__('Back')" />
    </div>

    @if(! $configured)
        <div class="mb-5 rounded-2xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-500/30 dark:bg-amber-500/10">
            <p class="text-sm font-semibold text-amber-800 dark:text-amber-200">{{ __('Google OAuth is not configured yet.') }}</p>
            <p class="mt-1 text-sm text-amber-700 dark:text-amber-300">
                {{ __('Add GOOGLE_SHEETS_CLIENT_ID and GOOGLE_SHEETS_CLIENT_SECRET to the local .env file, then reload this page.') }}
            </p>
        </div>
    @endif

    @if($connection->last_error)
        <div class="mb-5 rounded-2xl border border-red-200 bg-red-50 p-4 dark:border-red-500/30 dark:bg-red-500/10">
            <p class="text-sm font-semibold text-red-800 dark:text-red-200">{{ __('Google connection needs attention') }}</p>
            <p class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $connection->last_error }}</p>
            <p class="mt-1 text-sm text-red-700 dark:text-red-300">{{ __('Click "Connect Google Account" below to reconnect without losing the saved spreadsheet mapping.') }}</p>
        </div>
    @endif

    <div class="mb-6 rounded-2xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-start gap-3.5">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300">
                    <x-icon name="settings" class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-semibold text-slate-800 dark:text-slate-100">{{ __('Google Sheets OAuth 2.0') }}</h2>
                        @if($connection->needsReconnect())
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-700 dark:bg-red-900/30 dark:text-red-300">
                                <span class="h-1.5 w-1.5 rounded-full bg-red-500" aria-hidden="true"></span>
                                {{ __('Needs Reconnect') }}
                            </span>
                        @elseif($connection->isConnected())
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                                {{ __('Connected') }}
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600 dark:bg-slate-700 dark:text-slate-300">
                                <span class="h-1.5 w-1.5 rounded-full bg-slate-400" aria-hidden="true"></span>
                                {{ __('Not Connected') }}
                            </span>
                        @endif
                    </div>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        @if($connection->connected_email)
                            {{ __('Connected account: :email', ['email' => $connection->connected_email]) }}
                        @elseif($connection->isConnected())
                            {{ __('Connected. Google account email is not available.') }}
                        @else
                            {{ __('No Google account is connected yet.') }}
                        @endif
                    </p>
                    <p class="mt-1 text-xs text-slate-400 dark:text-slate-500">
                        {{ __('Callback URL: :url', ['url' => $redirectUri]) }}
                    </p>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                @if($connection->isConnected())
                    <form action="{{ route('inside-sales.settings.spreadsheets.disconnect') }}" method="POST"
                          data-confirm="{{ __('Spreadsheet access will stop until a Google account is connected again. Saved spreadsheet IDs are not deleted.') }}"
                          data-confirm-title="{{ __('Disconnect Google account?') }}"
                          data-confirm-tone="danger"
                          data-confirm-label="{{ __('Yes, disconnect') }}">
                        @csrf
                        <x-icon-button icon="delete" type="submit" title="{{ __('Disconnect Google Account') }}" />
                    </form>
                @endif
                <x-flow-button as="a" :href="route('inside-sales.settings.spreadsheets.connect')"
                               icon="upload"
                               target="_blank" rel="noopener noreferrer"
                               :label="$connection->isConnected() ? __('Reconnect Google Account') : __('Connect Google Account')" />
            </div>
        </div>

        <p class="mt-4 border-t border-slate-100 pt-3 text-xs text-slate-500 dark:border-slate-700/60 dark:text-slate-400">
            {{ __('Scopes: Google Sheets and Google Drive. Access is requested offline so the connection keeps working in the background.') }}
        </p>
    </div>

    <form action="{{ route('inside-sales.settings.spreadsheets.update') }}" method="POST">
        @csrf

        <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
            <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-700/60 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-semibold text-slate-800 dark:text-slate-100">{{ __('Sales x Company Mapping') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ __('Quotation numbers and spreadsheet targets follow the client Sales owner, not the Inside Sales user who creates the quotation.') }}</p>
                </div>
                <x-primary-button type="submit">{{ __('Save Mapping') }}</x-primary-button>
            </div>

            @if($errors->any())
                <div class="border-b border-red-100 bg-red-50 px-5 py-3 dark:border-red-500/20 dark:bg-red-500/10">
                    <ul class="list-inside list-disc space-y-0.5 text-sm text-red-700 dark:text-red-300">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="min-w-full w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-400 dark:bg-slate-900/40">
                        <tr>
                            <th class="px-4 py-3">{{ __('Sales') }}</th>
                            <th class="px-4 py-3">{{ __('Company') }}</th>
                            <th class="px-4 py-3">{{ __('Code') }}</th>
                            <th class="px-4 py-3">{{ __('Spreadsheet URL / ID') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3">{{ __('Tab') }}</th>
                            <th class="px-4 py-3">{{ __('Linked User') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('Active') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Test') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        @forelse($mappings as $mapping)
                            @php($mappingId = $mapping->id)
                            <tr class="align-top transition-colors hover:bg-slate-50/90 dark:hover:bg-slate-700/35">
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-800 dark:text-slate-100">{{ $mapping->sales_name }}</p>
                                    <p class="mt-0.5 max-w-[220px] truncate text-xs text-slate-400 dark:text-slate-500" title="{{ $mapping->spreadsheet_title }}">{{ $mapping->spreadsheet_title }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $companyStyles[$mapping->company_code] ?? $companyStyles['ALL'] }}">
                                        {{ $mapping->companyLabel() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-xl bg-accent-500/10 px-2.5 py-1 font-mono text-xs font-bold text-accent-700 dark:bg-accent-500/15 dark:text-accent-300">{{ $mapping->sales_code }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <input type="text"
                                           name="mappings[{{ $mappingId }}][spreadsheet]"
                                           value="{{ old('mappings.'.$mappingId.'.spreadsheet', $mapping->spreadsheet_id) }}"
                                           placeholder="https://docs.google.com/spreadsheets/d/..."
                                           class="h-10 w-[280px] rounded-xl border border-slate-300 px-3 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/40 dark:text-slate-100">
                                    @if($mapping->spreadsheet_id)
                                        <a href="https://docs.google.com/spreadsheets/d/{{ $mapping->spreadsheet_id }}/edit"
                                           target="_blank" rel="noopener noreferrer"
                                           class="mt-1 inline-flex text-xs font-medium text-accent-600 hover:underline dark:text-accent-400">
                                            {{ __('Open spreadsheet') }}
                                        </a>
                                    @endif
                                    @error('mappings.'.$mappingId.'.spreadsheet')
                                        <p class="mt-1 max-w-[280px] text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                                    @enderror
                                </td>
                                <td class="px-4 py-3">
                                    @if(! $mapping->spreadsheet_id)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 dark:bg-slate-700 dark:text-slate-300">
                                            <span class="h-1.5 w-1.5 rounded-full bg-slate-400" aria-hidden="true"></span>
                                            {{ __('Not filled') }}
                                        </span>
                                    @elseif($mapping->last_test_status === \App\Models\SalesQuotationMapping::TEST_STATUS_SUCCESS)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                                            {{ __('Verified') }}
                                        </span>
                                        @if($mapping->last_tested_at)
                                            <p class="mt-1 text-xs text-slate-400 dark:text-slate-500">{{ __('Last tested :time', ['time' => $mapping->last_tested_at->format('d M Y H:i')]) }}</p>
                                        @endif
                                    @elseif($mapping->last_test_status === \App\Models\SalesQuotationMapping::TEST_STATUS_FAILED)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700 dark:bg-red-900/30 dark:text-red-300">
                                            <span class="h-1.5 w-1.5 rounded-full bg-red-500" aria-hidden="true"></span>
                                            {{ __('Failed') }}
                                        </span>
                                        @if($mapping->last_tested_at)
                                            <p class="mt-1 text-xs text-slate-400 dark:text-slate-500">{{ __('Last tested :time', ['time' => $mapping->last_tested_at->format('d M Y H:i')]) }}</p>
                                        @endif
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 dark:bg-slate-700 dark:text-slate-300">
                                            <span class="h-1.5 w-1.5 rounded-full bg-slate-400" aria-hidden="true"></span>
                                            {{ __('Not tested') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($mapping->company_code === 'ALL')
                                        <input type="hidden" name="mappings[{{ $mappingId }}][template_tab_name]" value="CURRENT_MONTH">
                                        <span class="inline-flex h-10 items-center rounded-xl bg-slate-100 px-3 font-mono text-xs font-semibold text-slate-600 dark:bg-slate-700 dark:text-slate-300">CURRENT_MONTH</span>
                                        <p class="mt-1 max-w-[150px] text-xs text-slate-400 dark:text-slate-500">{{ __('Monthly tab is resolved automatically.') }}</p>
                                    @else
                                        <input type="text"
                                               name="mappings[{{ $mappingId }}][template_tab_name]"
                                               value="{{ old('mappings.'.$mappingId.'.template_tab_name', $mapping->template_tab_name) }}"
                                               maxlength="100" required
                                               class="h-10 w-[150px] rounded-xl border border-slate-300 px-3 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/40 dark:text-slate-100">
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($mapping->company_code === 'ALL')
                                        <input type="hidden" name="mappings[{{ $mappingId }}][user_id]" value="">
                                        <span class="inline-flex h-10 items-center text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Recap file (no user)') }}</span>
                                    @else
                                        <x-glide-select
                                            :name="'mappings['.$mappingId.'][user_id]'"
                                            :options="$userOptions"
                                            :value="old('mappings.'.$mappingId.'.user_id', $mapping->user_id)"
                                            size="field"
                                            searchable
                                            :search-placeholder="__('Search user...')"
                                            :empty-label="__('Not linked')"
                                            :label="__('Linked User')"
                                            class="w-[240px]" />
                                        @error('mappings.'.$mappingId.'.user_id')
                                            <p class="mt-1 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                                        @enderror
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <input type="hidden" name="mappings[{{ $mappingId }}][is_active]" value="0">
                                    <input type="checkbox"
                                           name="mappings[{{ $mappingId }}][is_active]"
                                           value="1"
                                           @checked((bool) old('mappings.'.$mappingId.'.is_active', $mapping->is_active))
                                           class="h-4 w-4 rounded border-slate-300 text-accent-600 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900">
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end">
                                        <x-icon-button icon="search"
                                                       type="submit"
                                                       formaction="{{ route('inside-sales.settings.spreadsheets.test', $mapping) }}"
                                                       formmethod="POST"
                                                       formnovalidate
                                                       title="{{ __('Test Connection') }}" />
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-5 py-10 text-center">
                                    <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('No mapping rows yet.') }}</p>
                                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Run the SalesQuotationMappingSeeder to create the 21 default rows.') }}</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-100 px-5 py-4 dark:border-slate-700/60">
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ __('"List Quotation" is the central recap file with six columns: date, customer, sales, quotation number, requirement, and notes.') }}
                </p>
            </div>
        </div>
    </form>
</x-app-layout>
