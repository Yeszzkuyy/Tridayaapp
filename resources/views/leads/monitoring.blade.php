<x-app-layout>
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-content-primary sm:text-3xl">{{ __('Monitoring') }}</h1>
            <p class="text-content-secondary mt-1">{{ __('Lead recap and latest activity of the Marketing & Sales team') }}</p>
        </div>
        <x-back-button :href="route('leads.index')" />
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 overflow-x-auto">
        @if($summary->flatten()->isEmpty())
            <p class="text-center text-sm text-content-secondary py-12">{{ __('No team members yet.') }}</p>
        @else
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-content-secondary border-b border-slate-200">
                        <th class="py-3 px-3 font-medium">{{ __('Name') }}</th>
                        @foreach($statuses as $status)
                            <th class="py-3 px-3 font-medium text-center">{{ ucfirst($status) }}</th>
                        @endforeach
                        <th class="py-3 px-3 font-medium text-center">{{ __('Total') }}</th>
                        <th class="py-3 px-3 font-medium">{{ __('Latest Activity') }}</th>
                        <th class="py-3 px-3"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($summary as $division => $rows)
                        <tr>
                            <td colspan="{{ count($statuses) + 4 }}" class="pt-5 pb-1 px-3">
                                <span class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-content-tertiary">
                                    {{ $division }}
                                </span>
                            </td>
                        </tr>
                        @foreach($rows as $row)
                            <tr class="border-b border-slate-100 hover:bg-slate-50 transition">
                                <td class="py-3 px-3 font-semibold text-content-primary">{{ $row->user->name }}</td>
                                @foreach($statuses as $status)
                                    <td class="py-3 px-3 text-center
                                        {{ $status === 'won' ? 'text-green-600' : ($status === 'lost' ? 'text-red-500' : 'text-content-secondary') }}">
                                        {{ $row->counts[$status] }}
                                    </td>
                                @endforeach
                                <td class="py-3 px-3 text-center font-bold text-accent-600">{{ $row->total }}</td>
                                <td class="py-3 px-3 text-content-secondary">
                                    {{ $row->lastActivityAt ? $row->lastActivityAt->diffForHumans() : __('No activity') }}
                                </td>
                                <td class="py-3 px-3 text-right">
                                    <a href="{{ route('leads.activities', ['user' => $row->user->id]) }}"
                                       class="text-xs font-medium text-accent-600 hover:underline whitespace-nowrap">
                                        {{ __('View Activity') }} &rarr;
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</x-app-layout>
