<x-app-layout>
    <div class="px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-content-primary sm:text-3xl">{{ __('Document Category') }}</h1>
                <p class="text-content-secondary mt-1">{{ __('Manage document categories') }}</p>
            </div>
            <x-icon-button as="a" icon="add" href="{{ route('admin-panel.document-categories.create') }}" label="{{ __('Add Category') }}" title="{{ __('Add Category') }}" />
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-600 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-600">
                    <thead class="bg-slate-50 dark:bg-slate-700">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-medium text-content-secondary uppercase tracking-wider">{{ __('Category Name') }}</th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-content-secondary uppercase tracking-wider">{{ __('Created At') }}</th>
                            <th class="px-6 py-4 text-right text-xs font-medium text-content-secondary uppercase tracking-wider">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-600">
                        @forelse($categories as $category)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-6 py-4 font-medium text-content-primary">{{ __($category->name) }}</td>
                                <td class="px-6 py-4 text-content-secondary">{{ $category->created_at->format('d M Y H:i') }}</td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex justify-end gap-3">
                                        <x-icon-button as="a" icon="edit" href="{{ route('admin-panel.document-categories.edit', $category) }}" title="{{ __('Edit') }}" />
                                        <form action="{{ route('admin-panel.document-categories.destroy', $category) }}" 
                                              method="POST" 
                                              data-confirm="{{ __('Delete this category?') }}" data-confirm-tone="danger"
                                              class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <x-icon-button icon="delete" type="submit" title="{{ __('Delete') }}" />
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-16 text-center text-content-tertiary">
                                    {{ __('No document categories yet.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout> 