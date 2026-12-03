<?php

namespace App\Http\Controllers;

use App\Models\InsideSalesArchiveFile;
use App\Models\InsideSalesArchiveFolder;
use App\Rules\SecureFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class InsideSalesArchiveController extends Controller
{
    public function index(Request $request)
    {
        $ptFilter = $request->filled('pt_group') && in_array($request->pt_group, $this->ptOptions(), true)
            ? $request->pt_group
            : null;

        $rootQuery = InsideSalesArchiveFolder::query()
            ->whereNull('parent_id')
            ->withCount(['files', 'children'])
            ->with('creator')
            ->orderBy('pt_group')
            ->orderBy('name');

        if ($ptFilter) {
            $rootQuery->where('pt_group', $ptFilter);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $rootQuery->where(function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%")
                    ->orWhereHas('files', fn ($file) => $file->whereLike('title', "%{$search}%"))
                    ->orWhereHas('children', fn ($child) => $child->whereLike('name', "%{$search}%"));
            });
        }

        $rootFolders = $rootQuery->get();

        $selected = null;
        if ($request->filled('folder')) {
            $selected = InsideSalesArchiveFolder::query()
                ->with(['parent', 'creator'])
                ->withCount('files')
                ->find($request->integer('folder'));
        }

        $breadcrumb = collect();
        $node = $selected;
        $guard = 0;
        while ($node && $guard++ < 25) {
            $breadcrumb->prepend($node);
            $node = $node->parent;
        }

        $children = $selected
            ? $selected->children()->withCount(['files', 'children'])->get()
            : collect();

        $files = $selected
            ? $selected->files()->with('uploader')->get()
            : collect();

        $summary = [
            'folders' => InsideSalesArchiveFolder::query()
                ->when($ptFilter, fn ($q) => $q->where('pt_group', $ptFilter))
                ->count(),
            'files' => InsideSalesArchiveFile::query()
                ->when($ptFilter, fn ($q) => $q->whereHas(
                    'folder',
                    fn ($folder) => $folder->where('pt_group', $ptFilter)
                ))
                ->count(),
            'storage' => (int) InsideSalesArchiveFile::query()
                ->when($ptFilter, fn ($q) => $q->whereHas(
                    'folder',
                    fn ($folder) => $folder->where('pt_group', $ptFilter)
                ))
                ->sum('file_size'),
        ];

        $modalFolders = $rootFolders
            ->merge($breadcrumb)
            ->merge($children)
            ->filter()
            ->unique('id')
            ->values();

        return view('inside-sales.projects.archives', [
            'rootFolders' => $rootFolders,
            'selected' => $selected,
            'children' => $children,
            'breadcrumb' => $breadcrumb,
            'files' => $files,
            'summary' => $summary,
            'modalFolders' => $modalFolders,
            'ptOptions' => collect($this->ptOptions())
                ->map(fn ($pt) => ['value' => $pt, 'label' => $pt === 'UMUM' ? __('Umum') : $pt])
                ->all(),
        ]);
    }

    public function storeFolder(Request $request)
    {
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'parent_id' => ['nullable', 'integer', 'exists:inside_sales_archive_folders,id'],
        ];

        if (! $request->filled('parent_id')) {
            $rules['pt_group'] = ['required', 'in:'.implode(',', $this->ptOptions())];
        }

        $validated = $request->validate($rules);

        $parent = ! empty($validated['parent_id'])
            ? InsideSalesArchiveFolder::find($validated['parent_id'])
            : null;

        $ptGroup = $parent ? $parent->pt_group : $validated['pt_group'];

        $exists = InsideSalesArchiveFolder::query()
            ->where('name', $validated['name'])
            ->where('pt_group', $ptGroup)
            ->when(
                $parent,
                fn ($q) => $q->where('parent_id', $parent->id),
                fn ($q) => $q->whereNull('parent_id')
            )
            ->exists();

        if ($exists) {
            return back()->withInput()->withErrors([
                'name' => __('A folder with this name already exists for the selected company.'),
            ]);
        }

        $folder = InsideSalesArchiveFolder::create([
            'parent_id' => $parent?->id,
            'name' => $validated['name'],
            'pt_group' => $ptGroup,
            'description' => $validated['description'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('inside-sales.projects.archives', ['folder' => $folder->id])
            ->with('success', __('Folder created.'));
    }

    public function updateFolder(Request $request, InsideSalesArchiveFolder $folder)
    {
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];

        if (! $folder->parent_id) {
            $rules['pt_group'] = ['required', 'in:'.implode(',', $this->ptOptions())];
        }

        $validated = $request->validate($rules);
        $ptGroup = $folder->parent_id
            ? $folder->parent()->value('pt_group')
            : $validated['pt_group'];

        $duplicate = InsideSalesArchiveFolder::query()
            ->where('pt_group', $ptGroup)
            ->where('name', $validated['name'])
            ->whereKeyNot($folder->getKey())
            ->when(
                $folder->parent_id,
                fn ($q) => $q->where('parent_id', $folder->parent_id),
                fn ($q) => $q->whereNull('parent_id')
            )
            ->exists();

        if ($duplicate) {
            return back()->withInput()->withErrors([
                'name' => __('A folder with this name already exists for the selected company.'),
            ])->with('edit_folder', $folder->id);
        }

        $oldPt = $folder->pt_group;

        DB::transaction(function () use ($folder, $validated, $ptGroup, $oldPt) {
            $folder->update([
                'name' => $validated['name'],
                'pt_group' => $ptGroup,
                'description' => $validated['description'] ?? null,
            ]);

            if (! $folder->parent_id && $oldPt !== $ptGroup) {
                $this->propagatePt($folder, $ptGroup);
            }
        });

        return redirect()
            ->route('inside-sales.projects.archives', ['folder' => $folder->id])
            ->with('success', __('Folder updated.'));
    }

    public function destroyFolder(InsideSalesArchiveFolder $folder)
    {
        $parentId = $folder->parent_id;

        $this->deleteFolderTree($folder);

        return redirect()
            ->route('inside-sales.projects.archives', $parentId ? ['folder' => $parentId] : [])
            ->with('success', __('Folder and its files deleted.'));
    }

    public function storeFile(Request $request, InsideSalesArchiveFolder $folder)
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'file' => ['required', 'file', 'max:20480', $this->archiveFileRule()],
        ]);

        $file = $request->file('file');
        $originalName = SecureFile::sanitizeName($file->getClientOriginalName());
        $extension = strtolower($file->getClientOriginalExtension() ?: 'pdf');
        $path = $file->storeAs(
            'inside-sales-archives/'.$folder->id,
            Str::uuid().'.'.$extension,
            'private'
        );

        $folder->files()->create([
            'title' => filled($validated['title'] ?? null) ? $validated['title'] : $originalName,
            'file_name' => $originalName,
            'file_path' => $path,
            'mime_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize() ?: 0,
            'uploaded_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('inside-sales.projects.archives', ['folder' => $folder->id])
            ->with('success', __('File uploaded.'));
    }

    public function downloadFile(InsideSalesArchiveFile $file)
    {
        abort_unless(Storage::disk('private')->exists($file->file_path), 404, __('File not found.'));

        return Storage::disk('private')->download($file->file_path, $file->file_name);
    }

    public function destroyFile(InsideSalesArchiveFile $file)
    {
        Storage::disk('private')->delete($file->file_path);
        $folderId = $file->folder_id;
        $file->delete();

        return redirect()
            ->route('inside-sales.projects.archives', ['folder' => $folderId])
            ->with('success', __('File deleted.'));
    }

    private function deleteFolderTree(InsideSalesArchiveFolder $folder): void
    {
        $folder->loadMissing(['files', 'children']);

        foreach ($folder->children as $child) {
            $this->deleteFolderTree($child);
        }

        foreach ($folder->files as $file) {
            Storage::disk('private')->delete($file->file_path);
        }

        $folder->delete();
    }

    private function propagatePt(InsideSalesArchiveFolder $folder, string $ptGroup): void
    {
        foreach ($folder->children as $child) {
            $child->update(['pt_group' => $ptGroup]);
            $this->propagatePt($child, $ptGroup);
        }
    }

    private function archiveFileRule(): SecureFile
    {
        return new SecureFile(
            ['pdf', 'doc', 'docx', 'xls', 'xlsx'],
            [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-excel',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ],
        );
    }

    /** PT folder archive + folder umum lintas PT. */
    private function ptOptions(): array
    {
        return ['NTI', 'MGK', 'TPS', 'WANI', 'UMUM'];
    }
}
