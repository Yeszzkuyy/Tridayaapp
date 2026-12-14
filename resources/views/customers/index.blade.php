<x-app-layout>
    <div class="w-full space-y-6">
        {{-- Open header: judul + deskripsi singkat + CTA utama --}}
        <div class="flex flex-col gap-4 pt-1 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h1 class="text-2xl font-bold tracking-tight text-content-primary sm:text-3xl">
                    {{ $isInsideSales ? __('Clients & PIC') : __('Customer List') }}
                </h1>
                <p class="mt-1 text-sm text-content-secondary">
                    {{ $isInsideSales
                        ? __('Find customer data and contacts to prepare quotations.')
                        : __('Manage all Tridaya App customer data.') }}
                </p>
            </div>

            @can('manage-sales')
                <x-icon-button as="a" variant="solid" reveal icon="add"
                               href="{{ route('customers.create') }}"
                               label="{{ __('Add Customer') }}"
                               title="{{ __('Add Customer') }}"
                               class="shrink-0" />
            @endcan
        </div>

        @if(request('pick') === 'project')
            <div class="flex items-start gap-3 rounded-xl border border-accent-200 bg-accent-50 px-4 py-3 dark:border-accent-500/30 dark:bg-accent-500/10">
                <x-icon name="folder" class="mt-0.5 h-4 w-4 shrink-0 text-accent-600 dark:text-accent-300" />
                <div>
                    <p class="text-sm font-semibold text-accent-800 dark:text-accent-200">{{ __('Create a project') }}</p>
                    <p class="mt-0.5 text-sm leading-5 text-accent-700 dark:text-accent-300">
                        {{ __('Choose a customer first, then open the Projects tab and click Add Project.') }}
                    </p>
                </div>
            </div>
        @endif

        @if($isInsideSales)
            @php
                $tabQuery = request()->except('tab', 'page');
            @endphp
            <nav class="flex w-full gap-1 overflow-x-auto rounded-2xl border border-slate-100 bg-white p-1.5 shadow-sm sm:w-fit dark:border-slate-800/60 dark:bg-slate-800/90"
                 aria-label="{{ __('Customer ownership') }}">
                <a href="{{ route($listRoute, array_merge($tabQuery, ['tab' => 'mine'])) }}"
                   aria-current="{{ $activeTab === 'mine' ? 'page' : 'false' }}"
                   class="whitespace-nowrap rounded-xl px-4 py-2 text-sm font-semibold transition-colors duration-200 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-800 {{ $activeTab === 'mine' ? 'bg-accent-600 text-white shadow-sm' : 'text-content-secondary hover:bg-slate-100 dark:hover:bg-slate-700/60' }}">
                    {{ __('My Clients (Inside Sales)') }}
                </a>
                <a href="{{ route($listRoute, array_merge($tabQuery, ['tab' => 'all'])) }}"
                   aria-current="{{ $activeTab === 'all' ? 'page' : 'false' }}"
                   class="whitespace-nowrap rounded-xl px-4 py-2 text-sm font-semibold transition-colors duration-200 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-800 {{ $activeTab === 'all' ? 'bg-accent-600 text-white shadow-sm' : 'text-content-secondary hover:bg-slate-100 dark:hover:bg-slate-700/60' }}">
                    {{ __('All Clients (Help Sales Requests)') }}
                </a>
            </nav>
        @endif

        <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
            <div class="border-b border-slate-100 p-4 sm:p-5 dark:border-slate-700/70">
                <form method="GET" action="{{ route($listRoute) }}"
                      class="flex flex-col gap-3 sm:flex-row sm:items-center"
                      x-data="{ timer: null, loading: false, error: false }"
                      :aria-busy="loading">
                    @if($activeTab)
                        <input type="hidden" name="tab" value="{{ $activeTab }}">
                    @endif
                    <div class="relative min-w-0 flex-1 sm:max-w-xl">
                        <label for="customer-search" class="sr-only">{{ __('Search customer') }}</label>
                        <div class="relative">
                            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-content-tertiary" />
                            <input id="customer-search"
                                   type="search"
                                   name="search"
                                   value="{{ request('search') }}"
                                   placeholder="{{ __('Search name, company, or email...') }}"
                                   autocomplete="off"
                                   class="h-10 w-full rounded-xl border border-slate-300 pl-10 pr-4 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600"
                                   x-on:input.debounce.400ms="
                                       loading = true;
                                       error = false;
                                       clearTimeout(timer);
                                        timer = setTimeout(() => {
                                            const pt = document.getElementById('customer-pt')?.value.trim() ?? '';
                                            const status = document.getElementById('customer-status')?.value.trim() ?? '';
                                            const params = new URLSearchParams();
                                            if ($el.value.trim()) params.set('search', $el.value.trim());
                                            if (pt) params.set('pt_group', pt);
                                            if (status) params.set('status', status);
                                            @if($activeTab)
                                                params.set('tab', @js($activeTab));
                                            @endif
                                            fetch('{{ route($listRoute) }}?' + params.toString(), {
                                                headers: { 'X-Requested-With': 'XMLHttpRequest' }
                                            })
                                            .then(response => {
                                                if (!response.ok) throw new Error('Search failed');
                                                return response.text();
                                            })
                                            .then(html => {
                                                document.getElementById('customer-table').innerHTML = html;
                                                const url = params.toString()
                                                    ? '{{ route($listRoute) }}?' + params.toString()
                                                    : '{{ route($listRoute) }}';
                                                history.replaceState(null, '', url);
                                            })
                                           .catch(() => { error = true; })
                                           .finally(() => { loading = false; });
                                        }, 100);
                                   "
                            >
                        </div>
                        {{-- Status pencarian diposisikan absolut agar tinggi baris
                             filter tetap 40px dan sejajar dengan dropdown/tombol. --}}
                        <div class="pointer-events-none absolute left-1 top-full mt-1 text-xs" aria-live="polite">
                            <span x-cloak x-show="loading" class="text-content-tertiary">{{ __('Searching customers...') }}</span>
                            <span x-cloak x-show="error" class="text-red-500">{{ __('Search failed. Try again.') }}</span>
                        </div>
                    </div>

                    @if($showCompanyFilter ?? true)
                        <div class="w-full sm:w-44 sm:shrink-0">
                            <label for="customer-pt" class="sr-only">{{ __('Filter by Company') }}</label>
                            <x-glide-select id="customer-pt" name="pt_group" size="field" :label="__('Filter by Company')"
                                :options="collect($ptGroups)->all()"
                                :value="$ptGroup ?? ''" :empty-label="__('All Companies')" autosubmit />
                        </div>
                    @endif

                    <div class="w-full sm:w-40 sm:shrink-0">
                        <label for="customer-status" class="sr-only">{{ __('Status') }}</label>
                        <x-glide-select id="customer-status" name="status" size="field" :label="__('Status')"
                            :options="[
                                ['value' => 'lead', 'label' => __('Prospects')],
                                ['value' => 'all', 'label' => __('Customers & Prospects')],
                                ['value' => 'archived', 'label' => __('Archived')],
                            ]"
                            :value="request('status', '')" :empty-label="__('Customers')" autosubmit />
                    </div>

                    <x-icon-button icon="search" type="submit" title="{{ __('Search') }}" class="shrink-0" />
                </form>
            </div>

            <div id="customer-table">
                @include('customers._list')
            </div>

            <div class="border-t border-slate-100 px-4 py-3 sm:px-5 dark:border-slate-700/70">
                {{ $customers->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
