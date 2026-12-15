@php
    $hasFilter = request()->filled('search')
        || request()->filled('pt_group')
        || request()->filled('pic')
        || (request()->filled('status') && request('status') !== 'all');
    $resetUrl = route($listRoute, $isInsideSales ? ['tab' => $activeTab] : []);
    // Satu daftar, dikelompokkan per company (PT). Urutan baris sudah
    // diurutkan controller supaya baris satu PT bersebelahan.
    $grouped = $customers->getCollection()->groupBy(fn ($customer) => $customer->pt_group ?: 'TANPA_PT');
    $columnCount = $showSalesOwner ? 7 : 6;
@endphp

@if($customers->isEmpty())
    <div class="px-6 py-16 text-center">
        <div class="mx-auto flex max-w-sm flex-col items-center">
            <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-content-tertiary dark:bg-slate-700">
                <x-icon name="users" class="h-6 w-6" />
            </span>
            @if($hasFilter)
                <p class="mt-4 text-sm font-semibold text-content-secondary">{{ __('Customer not found') }}</p>
                <p class="mt-1 text-sm text-content-secondary">{{ __('Try another name, company, or email.') }}</p>
                <a href="{{ $resetUrl }}" class="mt-4 text-sm font-semibold text-accent-600 hover:text-accent-700 dark:text-accent-400">
                    {{ __('Reset filter') }}
                </a>
            @elseif($isInsideSales && $activeTab === 'mine')
                <p class="mt-4 text-sm font-semibold text-content-primary">{{ __('No clients assigned to you yet') }}</p>
                <p class="mt-1 text-sm text-content-secondary">{{ __('Open All Clients to find a field Sales client and prepare the quotation.') }}</p>
                <a href="{{ route($listRoute, ['tab' => 'all']) }}" class="mt-4 text-sm font-semibold text-accent-600 hover:text-accent-700 dark:text-accent-400">
                    {{ __('Browse All Clients') }}
                </a>
            @else
                <p class="mt-4 text-sm font-semibold text-content-secondary">{{ __('No customers yet') }}</p>
                <p class="mt-1 text-sm text-content-secondary">{{ __('Newly added customer data will appear here.') }}</p>
                @can('create', \App\Models\Customer::class)
                    <x-icon-button as="a" variant="solid" icon="add" href="{{ route($isInsideSales ? 'inside-sales.customers.create' : 'customers.create') }}"
                                   label="{{ __('Add Customer') }}" title="{{ __('Add Customer') }}" class="mt-4" />
                @endcan
            @endif
        </div>
    </div>
@else
    {{-- Desktop: tabel, dikelompokkan per PT --}}
    <div class="hidden overflow-x-auto sm:block">
        <table class="w-full {{ $showSalesOwner ? 'min-w-[880px]' : 'min-w-[720px]' }}">
            <thead class="sticky top-0 z-10 bg-slate-50/95 backdrop-blur dark:bg-slate-800/95">
                <tr>
                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold text-content-secondary sm:px-6">{{ __('Customer') }}</th>
                    <th scope="col" class="px-5 py-3 text-center text-xs font-semibold text-content-secondary sm:px-6">{{ __('Company') }}</th>
                    @if($showSalesOwner)
                        <th scope="col" class="px-5 py-3 text-center text-xs font-semibold text-content-secondary sm:px-6">{{ __('Sales Owner') }}</th>
                    @endif
                    <th scope="col" class="px-5 py-3 text-center text-xs font-semibold text-content-secondary sm:px-6">{{ __('Source') }}</th>
                    <th scope="col" class="px-5 py-3 text-center text-xs font-semibold text-content-secondary sm:px-6">{{ __('PIC') }}</th>
                    <th scope="col" class="px-5 py-3 text-center text-xs font-semibold text-content-secondary sm:px-6">{{ __('Projects') }}</th>
                    <th scope="col" class="px-5 py-3 text-right text-xs font-semibold text-content-secondary sm:px-6">{{ __('Actions') }}</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                @foreach($grouped as $ptKey => $rows)
                    <tr class="bg-slate-50/80 dark:bg-slate-700/30">
                        <td colspan="{{ $columnCount }}" class="px-5 py-2.5 sm:px-6">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-semibold text-content-secondary">{{ __('Company') }}</span>
                                @if($ptKey === 'TANPA_PT')
                                    <span class="inline-flex items-center rounded-lg bg-slate-100 px-2 py-0.5 text-xs font-semibold text-content-secondary dark:bg-slate-700">
                                        {{ __('No Company') }}
                                    </span>
                                @else
                                    <x-pt-badge :pt="$ptKey" />
                                @endif
                            </div>
                        </td>
                    </tr>

                    @foreach($rows as $customer)
                        @php
                            $picName = $customer->picName();
                            $picWhatsapp = $customer->picWhatsapp();
                            $picEmail = $customer->picEmail();
                            $customerUrl = route($showRoute, $customer)
                                . ($isInsideSales ? '?tab='.$activeTab : '');
                        @endphp
                        <tr class="transition-colors duration-200 hover:bg-slate-50/80 dark:hover:bg-slate-700/25">
                            <td class="px-5 py-4 sm:px-6">
                                <a href="{{ $customerUrl }}" class="font-semibold text-content-primary hover:text-accent-600 dark:hover:text-accent-400">
                                    {{ $customer->name }}
                                </a>
                                @if($customer->isArchived())
                                    <span class="ml-2 inline-flex align-middle">
                                        <x-status-badge color="slate">{{ __('Archived') }}</x-status-badge>
                                    </span>
                                @endif
                                <p class="mt-1 max-w-sm truncate text-xs text-content-secondary">
                                    {{ $customer->address ?: __('Address not filled') }}
                                </p>
                            </td>

                            <td class="px-5 py-4 text-center sm:px-6">
                                @if($customer->pt_group)
                                    <x-pt-badge :pt="$customer->pt_group" />
                                @else
                                    <span class="inline-flex items-center rounded-lg bg-slate-100 px-2 py-0.5 text-xs font-semibold text-content-secondary dark:bg-slate-700">
                                        {{ __('No Company') }}
                                    </span>
                                @endif
                            </td>

                            @if($showSalesOwner)
                                <td class="px-5 py-4 text-center sm:px-6">
                                    @php
                                        $owners = $customer->salesOwners();
                                    @endphp
                                    @if($owners->isNotEmpty())
                                        <div class="flex flex-wrap justify-center gap-1">
                                            @foreach($owners as $owner)
                                                <span class="inline-flex rounded-lg bg-slate-100 px-2 py-0.5 text-xs font-semibold text-content-secondary dark:bg-slate-700">
                                                    {{ $owner->name }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-content-tertiary">-</span>
                                    @endif
                                </td>
                            @endif

                            <td class="px-5 py-4 text-center sm:px-6">
                                @if($customer->isRetailCustomer())
                                    <span class="inline-flex rounded-lg bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300" title="{{ $customer->journeyLabel() }}">
                                        {{ __('Retail') }}
                                    </span>
                                    <p class="mt-1 text-xs text-content-tertiary">{{ __('Inside Sales') }}</p>
                                @else
                                    <span class="inline-flex rounded-lg bg-sky-50 px-2 py-0.5 text-xs font-semibold text-sky-700 dark:bg-sky-500/10 dark:text-sky-300" title="{{ $customer->journeyLabel() }}">
                                        {{ __('Project') }}
                                    </span>
                                    <p class="mt-1 text-xs text-content-tertiary">{{ __('Sales') }}</p>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-center sm:px-6">
                                @if($picName)
                                    <p class="truncate text-sm font-semibold text-content-secondary">{{ $picName }}</p>
                                    <p class="mt-0.5 truncate text-xs text-content-secondary tabular-nums">
                                        {{ $picWhatsapp ? \App\Support\PhoneFormatter::format($picWhatsapp) : ($picEmail ?: '—') }}
                                    </p>
                                @else
                                    <x-status-badge color="yellow">{{ __('No PIC yet') }}</x-status-badge>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-center sm:px-6">
                                <span class="inline-flex min-h-8 min-w-8 items-center justify-center rounded-full bg-accent-100 px-2.5 text-sm font-bold tabular-nums text-accent-700 dark:bg-accent-500/10 dark:text-accent-300">
                                    {{ $customer->projects_count }}
                                </span>
                            </td>

                            <td class="px-5 py-4 sm:px-6">
                                <div class="flex justify-end gap-2">
                                    <x-icon-button as="a" icon="view" href="{{ $customerUrl }}" title="{{ __('View customer') }}" />

                                    @if($customer->isArchived())
                                        @can('unarchive', $customer)
                                            <form action="{{ route('customers.unarchive', $customer) }}" method="POST" class="inline-flex"
                                                  data-confirm="{{ __('This customer will be active again and can be used in new transactions.') }}"
                                                  data-confirm-title="{{ __('Unarchive this customer?') }}"
                                                  data-confirm-tone="success"
                                                  data-confirm-label="{{ __('Yes, unarchive') }}">
                                                @csrf
                                                @method('PATCH')
                                                <x-icon-button icon="unarchive" type="submit" title="{{ __('Unarchive customer') }}" />
                                            </form>
                                        @endcan
                                    @else
                                        @can('update', $customer)
                                            <x-icon-button as="a" icon="edit" href="{{ route($isInsideSales ? 'inside-sales.customers.edit' : 'customers.edit', $customer) }}" title="{{ __('Edit customer') }}" />
                                        @endcan

                                        @can('archive', $customer)
                                            <form action="{{ route('customers.archive', $customer) }}" method="POST" class="inline-flex"
                                                  data-confirm="{{ __('This customer will be read-only and hidden from new transactions. Historical data stays available.') }}"
                                                  data-confirm-title="{{ __('Archive this customer?') }}"
                                                  data-confirm-tone="warning"
                                                  data-confirm-label="{{ __('Yes, archive') }}">
                                                @csrf
                                                @method('PATCH')
                                                <x-icon-button icon="archive" type="submit" title="{{ __('Archive customer') }}" />
                                            </form>
                                        @endcan

                                        @can('delete', $customer)
                                            <form action="{{ route('customers.destroy', $customer) }}" method="POST" class="inline-flex" data-confirm="{{ __('Delete this customer?') }}" data-confirm-tone="danger">
                                                @csrf
                                                @method('DELETE')
                                                <x-icon-button icon="delete" type="submit" title="{{ __('Delete customer') }}" />
                                            </form>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Mobile: kartu ringkas, dikelompokkan per PT --}}
    <div class="sm:hidden">
        @foreach($grouped as $ptKey => $rows)
            <div class="flex items-center gap-2 border-y border-slate-100 bg-slate-50/80 px-4 py-2.5 dark:border-slate-700/60 dark:bg-slate-700/30">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold text-content-secondary">{{ __('Company') }}</span>
                    @if($ptKey === 'TANPA_PT')
                        <span class="inline-flex items-center rounded-lg bg-slate-100 px-2 py-0.5 text-xs font-semibold text-content-secondary dark:bg-slate-700">
                            {{ __('No Company') }}
                        </span>
                    @else
                        <x-pt-badge :pt="$ptKey" />
                    @endif
                </div>
            </div>

            <div class="divide-y divide-slate-100 dark:divide-slate-700/60">
                @foreach($rows as $customer)
                    @php
                        $picName = $customer->picName();
                        $customerUrl = route($showRoute, $customer)
                            . ($isInsideSales ? '?tab='.$activeTab : '');
                    @endphp
                    <div class="p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ $customerUrl }}" class="block truncate font-semibold text-content-primary">
                                    {{ $customer->name }}
                                </a>
                                @if($customer->isArchived())
                                    <span class="mt-1 inline-flex">
                                        <x-status-badge color="slate">{{ __('Archived') }}</x-status-badge>
                                    </span>
                                @endif
                                <p class="mt-0.5 truncate text-xs text-content-secondary">
                                    {{ $customer->address ?: __('Address not filled') }}
                                </p>
                            </div>
                            <div class="flex shrink-0 gap-1.5">
                                <x-icon-button as="a" icon="view" href="{{ $customerUrl }}" title="{{ __('View customer') }}" />
                                @if($customer->isArchived())
                                    @can('unarchive', $customer)
                                        <form action="{{ route('customers.unarchive', $customer) }}" method="POST" class="inline-flex"
                                              data-confirm="{{ __('This customer will be active again and can be used in new transactions.') }}"
                                              data-confirm-title="{{ __('Unarchive this customer?') }}"
                                              data-confirm-tone="success"
                                              data-confirm-label="{{ __('Yes, unarchive') }}">
                                            @csrf
                                            @method('PATCH')
                                            <x-icon-button icon="unarchive" type="submit" title="{{ __('Unarchive customer') }}" />
                                        </form>
                                    @endcan
                                @else
                                    @can('update', $customer)
                                        <x-icon-button as="a" icon="edit" href="{{ route($isInsideSales ? 'inside-sales.customers.edit' : 'customers.edit', $customer) }}" title="{{ __('Edit customer') }}" />
                                    @endcan
                                @endif
                            </div>
                        </div>

                        <div class="mt-2.5 flex flex-wrap items-center gap-2 text-xs">
                            @if($showSalesOwner)
                                @foreach($customer->salesOwners() as $owner)
                                    <span class="inline-flex rounded-lg bg-slate-100 px-2 py-0.5 text-xs font-semibold text-content-secondary dark:bg-slate-700">
                                        {{ $owner->name }}
                                    </span>
                                @endforeach
                            @endif

                            <span class="inline-flex rounded-lg px-2 py-0.5 text-xs font-semibold {{ $customer->isRetailCustomer() ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300' }}">
                                {{ $customer->isRetailCustomer() ? __('Retail') : __('Project') }}
                            </span>

                            <span class="inline-flex items-center gap-1 text-content-secondary">
                                <x-icon name="users" class="h-3.5 w-3.5" />
                                {{ $picName ?: __('No PIC yet') }}
                            </span>

                            <span class="inline-flex items-center gap-1 font-semibold text-accent-700 tabular-nums dark:text-accent-300">
                                <x-icon name="folder" class="h-3.5 w-3.5" />
                                {{ $customer->projects_count }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
@endif
