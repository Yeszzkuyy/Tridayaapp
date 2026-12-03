<x-app-layout>
    @php
        $storageLabel = $summary['storage'] >= 1048576
            ? number_format($summary['storage'] / 1048576, 1, ',', '.').' MB'
            : number_format($summary['storage'] / 1024, 0, ',', '.').' KB';
        $folderLink = fn ($folder) => route('inside-sales.projects.archives', array_filter([
            'folder' => $folder->id,
            'pt_group' => request('pt_group'),
            'search' => request('search'),
        ]));
        $rootLink = route('inside-sales.projects.archives', array_filter([
            'pt_group' => request('pt_group'),
            'search' => request('search'),
        ]));
        $activeRootId = $breadcrumb->first()?->id;
    @endphp

    {{-- x-data wajib: tombol New Folder/Rename memakai $dispatch Alpine. --}}
    <div x-data>
        <div class="mb-6 flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">{{ __('Folders & Letter Archive') }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Digital folders and correspondence archive per company.') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-icon-button variant="solid" icon="add" label="{{ __('New Folder') }}"
                               x-on:click="$dispatch('open-modal', 'create-folder')" title="{{ __('New Folder') }}" />
                <x-back-button :href="route('inside-sales.dashboard')" :label="__('Back')" />
            </div>
        </div>

        <div class="mb-5 grid grid-cols-3 gap-3">
            @foreach([
                ['label' => __('Folders'), 'value' => $summary['folders'], 'style' => 'text-slate-800 dark:text-slate-100'],
                ['label' => __('Files'), 'value' => $summary['files'], 'style' => 'text-accent-700 dark:text-accent-300'],
                ['label' => __('Storage'), 'value' => $storageLabel, 'style' => 'text-violet-700 dark:text-violet-300'],
            ] as $card)
                <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $card['label'] }}</p>
                    <p class="mt-1 text-xl font-extrabold tabular-nums {{ $card['style'] }}">{{ $card['value'] }}</p>
                </div>
            @endforeach
        </div>

        <form method="GET" action="{{ route('inside-sales.projects.archives') }}" class="mb-4 flex flex-wrap items-end gap-2">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('Search folder or file...') }}"
                   class="h-10 w-64 rounded-xl border border-slate-300 px-3 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
            <x-glide-select name="pt_group" size="field" :options="$ptOptions" :value="request('pt_group')"
                            :label="__('Company')" :empty-label="__('All Companies')" class="w-40" />
            <x-icon-button icon="filter" type="submit" title="{{ __('Filter') }}" />
            @if(request()->hasAny(['search', 'pt_group']))
                <x-icon-button as="a" icon="reset" href="{{ route('inside-sales.projects.archives') }}" title="{{ __('Reset') }}" />
            @endif
        </form>

        {{-- Breadcrumb: Root > PT > folder > subfolder --}}
        <nav aria-label="{{ __('Breadcrumb') }}" class="mb-4 flex flex-wrap items-center gap-1.5 rounded-2xl border border-slate-100 bg-white px-4 py-3 text-sm shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
            <a href="{{ $rootLink }}" class="inline-flex items-center gap-1.5 font-medium text-accent-600 transition hover:text-accent-700 dark:text-accent-400 dark:hover:text-accent-300">
                <x-icon name="archive" class="h-3.5 w-3.5" />
                {{ __('Root') }}
            </a>
            @if($selected)
                <span class="text-slate-300 dark:text-slate-600">/</span>
                <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600 dark:bg-slate-700 dark:text-slate-300">{{ $selected->ptLabel() }}</span>
                @foreach($breadcrumb as $node)
                    <span class="text-slate-300 dark:text-slate-600">/</span>
                    @if($loop->last)
                        <span class="font-semibold text-slate-800 dark:text-slate-100">{{ $node->name }}</span>
                    @else
                        <a href="{{ $folderLink($node) }}" class="font-medium text-accent-600 transition hover:text-accent-700 dark:text-accent-400 dark:hover:text-accent-300">{{ $node->name }}</a>
                    @endif
                @endforeach
            @endif
        </nav>

        <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
            <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-700/60">
                    <h2 class="font-semibold text-slate-700 dark:text-slate-200">{{ __('Folders') }}</h2>
                    <span class="text-xs text-slate-400">{{ $rootFolders->count() }}</span>
                </div>

                @if($rootFolders->isEmpty())
                    <div class="px-5 py-10 text-center">
                        <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('No folders yet.') }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Create a folder to start archiving letters and vendor documents.') }}</p>
                    </div>
                @else
                    <ul class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        @foreach($rootFolders as $folder)
                            @php $isSelected = $activeRootId === $folder->id; @endphp
                            <li>
                                <a href="{{ $folderLink($folder) }}"
                                   class="flex items-start gap-3 px-5 py-3 transition-colors {{ $isSelected ? 'bg-accent-500/10' : 'hover:bg-slate-50/90 dark:hover:bg-slate-700/35' }}">
                                    <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $isSelected ? 'bg-accent-600 text-white' : 'bg-slate-100 text-slate-500 dark:bg-slate-700 dark:text-slate-300' }}">
                                        <x-icon name="folder" class="h-4 w-4" />
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-semibold {{ $isSelected ? 'text-accent-700 dark:text-accent-300' : 'text-slate-700 dark:text-slate-200' }}">{{ $folder->name }}</p>
                                        <p class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-slate-400">
                                            <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 font-semibold text-slate-600 dark:bg-slate-700 dark:text-slate-300">{{ $folder->ptLabel() }}</span>
                                            {{ $folder->files_count }} {{ __('file(s)') }} · {{ $folder->children_count }} {{ __('Subfolders') }}
                                        </p>
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="space-y-5 xl:col-span-2">
                @if($selected)
                    <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
                        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-accent-500/10 text-accent-600 dark:text-accent-300">
                                        <x-icon name="folder" class="h-5 w-5" />
                                    </span>
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h2 class="text-lg font-semibold text-slate-800 dark:text-slate-100">{{ $selected->name }}</h2>
                                            <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600 dark:bg-slate-700 dark:text-slate-300">{{ $selected->ptLabel() }}</span>
                                        </div>
                                        <p class="mt-1 text-xs text-slate-400">{{ $selected->files_count }} {{ __('file(s)') }} · {{ $children->count() }} {{ __('Subfolders') }}</p>
                                    </div>
                                </div>
                                @if($selected->description)
                                    <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">{{ $selected->description }}</p>
                                @endif
                            </div>
                            <div class="flex items-center gap-2">
                                <x-icon-button icon="edit" x-on:click="$dispatch('open-modal', 'edit-folder-{{ $selected->id }}')" title="{{ __('Rename folder') }}" />
                                <form action="{{ route('inside-sales.projects.archives.folders.destroy', $selected) }}" method="POST"
                                      data-confirm="{{ __('This folder, its subfolders, and all files inside will be deleted permanently.') }}"
                                      data-confirm-title="{{ __('Delete this folder?') }}"
                                      data-confirm-tone="danger"
                                      data-confirm-label="{{ __('Yes, delete folder') }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-icon-button icon="delete" type="submit" title="{{ __('Delete folder') }}" />
                                </form>
                            </div>
                        </div>

                        {{-- Subfolder di dalam folder aktif --}}
                        <div class="mb-5">
                            <div class="mb-2 flex items-center justify-between gap-2">
                                <h3 class="text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Subfolders') }}</h3>
                                <button type="button" x-on:click="$dispatch('open-modal', 'create-folder')"
                                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-accent-600 transition hover:text-accent-700 dark:text-accent-400 dark:hover:text-accent-300">
                                    <x-icon name="add" class="h-3.5 w-3.5" />
                                    {{ __('New Folder') }}
                                </button>
                            </div>

                            @if($children->isEmpty())
                                <div class="rounded-xl border border-dashed border-slate-200 px-4 py-5 text-center text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400">
                                    {{ __('No subfolders yet.') }}
                                </div>
                            @else
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    @foreach($children as $child)
                                        <a href="{{ $folderLink($child) }}"
                                           class="group flex items-start gap-3 rounded-xl border border-slate-100 bg-slate-50/60 p-3 transition hover:-translate-y-0.5 hover:border-accent-200 hover:bg-white hover:shadow-sm dark:border-slate-700/60 dark:bg-slate-900/30 dark:hover:border-accent-500/40 dark:hover:bg-slate-800">
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-accent-600 shadow-sm dark:bg-slate-800 dark:text-accent-300">
                                                <x-icon name="folder" class="h-4 w-4" />
                                            </span>
                                            <div class="min-w-0 flex-1">
                                                <p class="truncate text-sm font-semibold text-slate-700 group-hover:text-accent-700 dark:text-slate-200 dark:group-hover:text-accent-300">{{ $child->name }}</p>
                                                <p class="mt-0.5 text-xs text-slate-400">{{ $child->files_count }} {{ __('file(s)') }} · {{ $child->children_count }} {{ __('Subfolders') }}</p>
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <form action="{{ route('inside-sales.projects.archives.files.store', $selected) }}" method="POST" enctype="multipart/form-data"
                              class="grid grid-cols-1 gap-3 rounded-xl border border-dashed border-slate-200 p-4 sm:grid-cols-[1fr_auto_auto] dark:border-slate-700">
                            @csrf
                            <div>
                                <label for="archive-title" class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Document title') }}</label>
                                <input id="archive-title" type="text" name="title" maxlength="255" placeholder="{{ __('Optional, defaults to file name') }}"
                                       class="h-10 w-full rounded-xl border border-slate-300 px-3 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/40 dark:text-slate-100">
                            </div>
                            <div>
                                <label for="archive-file" class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('File') }}</label>
                                <input id="archive-file" type="file" name="file" required accept=".pdf,.doc,.docx,.xls,.xlsx"
                                       class="h-10 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-accent-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/40 dark:text-slate-100">
                            </div>
                            <div class="flex items-end">
                                <x-primary-button type="submit">{{ __('Upload') }}</x-primary-button>
                            </div>
                        </form>
                        <p class="mt-2 text-xs text-slate-400">{{ __('PDF, DOC, DOCX, XLS, or XLSX. Maximum 20 MB.') }}</p>
                        <x-input-error :messages="$errors->get('file')" class="mt-1" />
                        <x-input-error :messages="$errors->get('title')" class="mt-1" />
                    </div>

                    <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
                        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-700/60">
                            <h2 class="font-semibold text-slate-700 dark:text-slate-200">{{ __('Files') }}</h2>
                            <span class="text-xs text-slate-400">{{ $files->count() }}</span>
                        </div>

                        @if($files->isEmpty())
                            <div class="px-5 py-10 text-center">
                                <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('No files in this folder.') }}</p>
                                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Upload a PDF, DOCX, or XLSX file above.') }}</p>
                            </div>
                        @else
                            <ul class="divide-y divide-slate-100 dark:divide-slate-700/60">
                                @foreach($files as $file)
                                    <li class="flex items-center gap-3 px-5 py-3 transition-colors hover:bg-slate-50/90 dark:hover:bg-slate-700/35">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500 dark:bg-slate-700 dark:text-slate-300">
                                            <x-icon name="file-text" class="h-4 w-4" />
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-medium text-slate-800 dark:text-slate-100">{{ $file->title }}</p>
                                            <p class="mt-0.5 truncate text-xs text-slate-400">
                                                {{ $file->file_name }} · {{ $file->sizeLabel() }} · {{ $file->created_at?->format('d M Y') }}
                                                @if($file->uploader)
                                                    · {{ $file->uploader->name }}
                                                @endif
                                            </p>
                                        </div>
                                        <div class="flex shrink-0 items-center gap-2">
                                            <x-icon-button as="a" icon="download" href="{{ route('inside-sales.projects.archives.files.download', $file) }}" title="{{ __('Download') }}" />
                                            <form action="{{ route('inside-sales.projects.archives.files.destroy', $file) }}" method="POST"
                                                  data-confirm="{{ __('This file will be deleted permanently.') }}"
                                                  data-confirm-title="{{ __('Delete this file?') }}"
                                                  data-confirm-tone="danger"
                                                  data-confirm-label="{{ __('Yes, delete file') }}">
                                                @csrf
                                                @method('DELETE')
                                                <x-icon-button icon="delete" type="submit" title="{{ __('Delete') }}" />
                                            </form>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @else
                    <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
                        <div class="mb-3 flex items-center justify-between gap-2">
                            <h2 class="font-semibold text-slate-700 dark:text-slate-200">{{ __('Folders') }}</h2>
                            <x-icon-button variant="solid" icon="add" label="{{ __('New Folder') }}"
                                           x-on:click="$dispatch('open-modal', 'create-folder')" title="{{ __('New Folder') }}" />
                        </div>

                        @if($rootFolders->isEmpty())
                            <div class="rounded-xl border border-dashed border-slate-200 px-6 py-14 text-center dark:border-slate-700">
                                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-accent-500/10 text-accent-600 dark:text-accent-300">
                                    <x-icon name="folder" class="h-6 w-6" />
                                </span>
                                <p class="mt-4 text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Create your first folder.') }}</p>
                                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Group vendor documents and letters by company and topic.') }}</p>
                            </div>
                        @else
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                @foreach($rootFolders as $folder)
                                    <a href="{{ $folderLink($folder) }}"
                                       class="group flex items-start gap-3 rounded-xl border border-slate-100 bg-slate-50/60 p-4 transition hover:-translate-y-0.5 hover:border-accent-200 hover:bg-white hover:shadow-sm dark:border-slate-700/60 dark:bg-slate-900/30 dark:hover:border-accent-500/40 dark:hover:bg-slate-800">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-accent-600 shadow-sm dark:bg-slate-800 dark:text-accent-300">
                                            <x-icon name="folder" class="h-5 w-5" />
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-semibold text-slate-700 group-hover:text-accent-700 dark:text-slate-200 dark:group-hover:text-accent-300">{{ $folder->name }}</p>
                                            <p class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-slate-400">
                                                <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 font-semibold text-slate-600 dark:bg-slate-700 dark:text-slate-300">{{ $folder->ptLabel() }}</span>
                                                {{ $folder->files_count }} {{ __('file(s)') }} · {{ $folder->children_count }} {{ __('Subfolders') }}
                                            </p>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        {{-- Modal: buat folder / subfolder --}}
        <x-modal name="create-folder" :show="$errors->has('name') && ! session('edit_folder')" maxWidth="md">
            <form action="{{ route('inside-sales.projects.archives.folders.store') }}" method="POST" class="space-y-4 p-6">
                @csrf
                @if($selected)
                    <input type="hidden" name="parent_id" value="{{ old('parent_id', $selected->id) }}">
                @endif
                <div>
                    <h2 class="text-lg font-semibold text-slate-800 dark:text-slate-100">{{ __('New Folder') }}</h2>
                    @if($selected)
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Create inside :folder', ['folder' => $selected->name]) }}</p>
                        <span class="mt-2 inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600 dark:bg-slate-700 dark:text-slate-300">{{ $selected->ptLabel() }}</span>
                    @else
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Group documents by company and topic.') }}</p>
                    @endif
                </div>
                <div>
                    <label for="folder-name" class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Folder name') }}</label>
                    <input id="folder-name" type="text" name="name" value="{{ old('name') }}" required maxlength="120"
                           class="h-10 w-full rounded-xl border border-slate-300 px-3 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/40 dark:text-slate-100">
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>
                @if(! $selected)
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Company') }}</label>
                        <x-glide-select name="pt_group" :options="$ptOptions" :value="old('pt_group', 'NTI')" :label="__('Company')" required />
                        <x-input-error :messages="$errors->get('pt_group')" class="mt-1" />
                    </div>
                @endif
                <div>
                    <label for="folder-description" class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Description') }}</label>
                    <textarea id="folder-description" name="description" rows="3" maxlength="1000"
                              class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/40 dark:text-slate-100">{{ old('description') }}</textarea>
                </div>
                <div class="flex items-center justify-end gap-2">
                    <x-secondary-button type="button" x-on:click="$dispatch('close-modal', 'create-folder')">{{ __('Cancel') }}</x-secondary-button>
                    <x-primary-button type="submit">{{ __('Create Folder') }}</x-primary-button>
                </div>
            </form>
        </x-modal>

        {{-- Modal: ubah folder --}}
        @foreach($modalFolders as $folder)
            <x-modal name="edit-folder-{{ $folder->id }}" :show="(int) session('edit_folder') === $folder->id" maxWidth="md">
                <form action="{{ route('inside-sales.projects.archives.folders.update', $folder) }}" method="POST" class="space-y-4 p-6">
                    @csrf
                    @method('PUT')
                    <div>
                        <h2 class="text-lg font-semibold text-slate-800 dark:text-slate-100">{{ __('Edit Folder') }}</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $folder->name }}</p>
                    </div>
                    <div>
                        <label for="folder-name-{{ $folder->id }}" class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Folder name') }}</label>
                        <input id="folder-name-{{ $folder->id }}" type="text" name="name" value="{{ $folder->name }}" required maxlength="120"
                               class="h-10 w-full rounded-xl border border-slate-300 px-3 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/40 dark:text-slate-100">
                        <x-input-error :messages="$errors->get('name')" class="mt-1" />
                    </div>
                    @if($folder->parent_id)
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Company') }}</label>
                            <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600 dark:bg-slate-700 dark:text-slate-300">{{ $folder->ptLabel() }}</span>
                        </div>
                    @else
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Company') }}</label>
                            <x-glide-select name="pt_group" :options="$ptOptions" :value="$folder->pt_group" :label="__('Company')" required />
                        </div>
                    @endif
                    <div>
                        <label for="folder-description-{{ $folder->id }}" class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Description') }}</label>
                        <textarea id="folder-description-{{ $folder->id }}" name="description" rows="3" maxlength="1000"
                                  class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/40 dark:text-slate-100">{{ $folder->description }}</textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2">
                        <x-secondary-button type="button" x-on:click="$dispatch('close-modal', 'edit-folder-{{ $folder->id }}')">{{ __('Cancel') }}</x-secondary-button>
                        <x-primary-button type="submit">{{ __('Save Changes') }}</x-primary-button>
                    </div>
                </form>
            </x-modal>
        @endforeach
    </div>
</x-app-layout>
