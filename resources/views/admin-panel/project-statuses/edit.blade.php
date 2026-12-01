<x-app-layout>
    <div class="px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-content-primary sm:text-3xl">{{ __('Edit Project Status') }}</h1>
                <p class="text-content-secondary mt-1">{{ __('Edit:') }} <span class="font-semibold text-content-secondary">{{ $projectStatus->name }}</span></p>
            </div>
            <x-icon-button as="a" icon="back" href="{{ route('admin-panel.project-statuses.index') }}" title="{{ __('Back') }}" />
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 w-full max-w-2xl">
            <form action="{{ route('admin-panel.project-statuses.update', $projectStatus) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-content-secondary mb-1">{{ __('Status Name') }} <span class="text-red-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $projectStatus->name) }}" required
                               @readonly($projectStatus->isSystem())
                               class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500 read-only:bg-slate-100 read-only:text-content-tertiary">
                        @if($projectStatus->isSystem())
                            <p class="mt-1 text-xs text-content-tertiary">{{ __('System status name is locked. Color and default can still be changed.') }}</p>
                        @endif
                        @error('name') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-content-secondary mb-1">{{ __('Warna (Color)') }}</label>
                        <div class="flex items-center gap-3">
                            <input type="color" name="color" value="{{ old('color', $projectStatus->color ?? '#3b82f6') }}"
                                   class="w-12 h-12 rounded border-slate-300 cursor-pointer">
                            <input type="text" name="color_text" value="{{ old('color_text', $projectStatus->color ?? '#3b82f6') }}"
                                   class="flex-1 rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                        </div>
                        @error('color') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="checkbox" name="is_default" id="is_default" value="1" {{ old('is_default', $projectStatus->is_default) ? 'checked' : '' }}
                               class="w-5 h-5 rounded border-slate-300 text-accent-600 focus:ring-accent-500">
                        <label for="is_default" class="text-sm font-medium text-content-secondary">{{ __('Set as Default Status') }}</label>
                    </div>
                    @error('is_default') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="mt-6 flex gap-3">
                    <button type="submit"
                            class="group relative overflow-hidden px-6 py-2.5 rounded-xl bg-accent-600 hover:bg-accent-700 text-white text-sm font-medium transition-all duration-300 hover:shadow-xl hover:shadow-accent-500/50 hover:brightness-110 active:scale-95">
                        {{ __('Update') }}
                        <span class="pointer-events-none absolute inset-0 -translate-x-full -skew-x-12 bg-gradient-to-r from-transparent via-white/60 to-transparent transition-transform duration-700 ease-out group-hover:translate-x-full" aria-hidden="true"></span>
                    </button>
                    <a href="{{ route('admin-panel.project-statuses.index') }}" 
                       class="group relative overflow-hidden px-6 py-2.5 rounded-xl bg-accent-500 hover:bg-accent-600 text-white text-sm font-medium transition-all duration-300 hover:shadow-xl hover:shadow-accent-500/50 hover:brightness-110 active:scale-95 text-center">
                        {{ __('Cancel') }}
                        <span class="pointer-events-none absolute inset-0 -translate-x-full -skew-x-12 bg-gradient-to-r from-transparent via-white/60 to-transparent transition-transform duration-700 ease-out group-hover:translate-x-full" aria-hidden="true"></span>
                    </a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>