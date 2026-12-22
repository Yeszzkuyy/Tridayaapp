<x-app-layout>
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-content-primary">{{ __('Admin Panel') }}</h1>
            <p class="text-content-secondary mt-1">{{ __('User, Role & Permission Management (Super Admin)') }}</p>
        </div>
        <div class="flex gap-2">
            <x-icon-button as="a" href="{{ route('admin-panel.pricing.edit') }}" icon="edit" :label="__('Tax & Margin')" :title="__('Tax & Margin')" />
            <x-icon-button as="a" href="{{ route('admin-panel.roles.create') }}" title="{{ __('Add Role') }}">
                <x-icon name="users" class="h-5 w-5" />
            </x-icon-button>
            <x-icon-button as="a" href="{{ route('admin-panel.users.create') }}" title="{{ __('Add User') }}">
                <x-icon name="user" class="h-5 w-5" />
            </x-icon-button>
        </div>
    </div>

    {{-- Users --}}
    <div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-600 overflow-hidden">
            <form method="GET" action="{{ route('admin-panel.index') }}" class="flex flex-wrap items-end gap-3 border-b border-slate-200 bg-slate-50 p-4 dark:border-slate-600 dark:bg-slate-700">
                <div class="w-full sm:w-72">
                    <label for="admin-panel-search" class="mb-1 block text-xs font-medium text-content-secondary">{{ __('Search') }}</label>
                    <input id="admin-panel-search" type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('Search name, company, or email...') }}"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-content-primary focus:border-transparent focus:outline-none focus:ring-2 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                </div>
                <div class="flex gap-2">
                    <x-icon-button icon="search" type="submit" title="{{ __('Search') }}" />
                    <x-icon-button as="a" icon="reset" href="{{ route('admin-panel.index') }}" title="{{ __('Reset') }}" />
                </div>
            </form>
            <table class="w-full">
                <thead class="bg-slate-50 dark:bg-slate-700 border-b border-slate-200 dark:border-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-content-secondary uppercase tracking-wider w-16">{{ __('Photo') }}</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-content-secondary uppercase tracking-wider">{{ __('Name') }}</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-content-secondary uppercase tracking-wider">{{ __('Email') }}</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-content-secondary uppercase tracking-wider">{{ __('Role') }}</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-content-secondary uppercase tracking-wider">{{ __('Status') }}</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-content-secondary uppercase tracking-wider">{{ __('Created') }}</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-content-secondary uppercase tracking-wider">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-600">
                    @forelse($users as $user)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/50">
                            <td class="px-4 py-3">
                                <x-user-avatar :user="$user" size="w-10 h-10" text="text-sm" clickable />
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-content-primary">{{ $user->name }}</p>
                                @if($user->id === auth()->id())
                                    <span class="text-xs text-accent-600">{{ __('(You)') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-content-secondary">{{ $user->email }}</td>
                            <td class="px-4 py-3">
                                @forelse($user->roles as $role)
                                    <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800 mr-1 mb-1">{{ __(\Illuminate\Support\Str::headline($role->name)) }}</span>
                                @empty
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        {{ __('Pending Role') }}
                                    </span>
                                @endforelse
                            </td>
                            <td class="px-4 py-3">
                                @if($user->trashed())
                                    <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800">
                                        {{ __('Nonaktif') }}
                                    </span>
                                @elseif($user->roles->isEmpty())
                                    <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300">
                                        {{ __('Menunggu Role') }}
                                    </span>
                                @else
                                    <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">
                                        {{ __('Active') }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-content-secondary">{{ $user->created_at->format('d M Y') }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <x-icon-button as="a" icon="edit" href="{{ route('admin-panel.users.edit', $user) }}" title="{{ __('Edit user') }}" />
                                @if($user->id !== auth()->id())
                                    <form action="{{ route('admin-panel.users.destroy', $user) }}" method="POST" class="inline" data-confirm="{{ __('Delete this user?') }}" data-confirm-tone="danger">
                                        @csrf @method('DELETE')
                                        <x-icon-button icon="delete" type="submit" title="{{ __('Delete user') }}" />
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center text-content-tertiary">{{ __('No user data.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            {{-- Pagination --}}
            @if($users->hasPages())
                <div class="p-4 border-t border-slate-200">
                    {{ $users->links() }}
                </div>
            @endif
        </div>
    </div>

</x-app-layout>