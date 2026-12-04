<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\ProjectStatus;
use Illuminate\Http\Request;

class InsideSalesProjectController extends Controller
{
    public function documents(Request $request)
    {
        $query = Project::query()
            ->with([
                'customer',
                'status',
                'proposal',
                'documents.category',
            ])
            ->latest();

        if ($request->filled('pt_group') && in_array($request->pt_group, Lead::PT_GROUPS, true)) {
            $query->whereHas('customer', fn ($customer) => $customer->where('pt_group', $request->pt_group));
        }

        if ($request->filled('status')) {
            $query->where('project_status_id', $request->integer('status'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->whereLike('project_name', "%{$search}%")
                    ->orWhereLike('project_code', "%{$search}%")
                    ->orWhereHas('customer', fn ($customer) => $customer->whereLike('name', "%{$search}%"));
            });
        }

        $summaryBase = clone $query;

        $summary = [
            'projects' => (clone $summaryBase)->count(),
            'po' => (clone $summaryBase)->whereHas('proposal', fn ($proposal) => $proposal->where(function ($q) {
                $q->whereNotNull('po_document_path')->orWhereNotNull('po_number');
            }))->count(),
            'bast' => (clone $summaryBase)->where(function ($q) {
                $q->whereNotNull('bast_number')
                    ->orWhereNotNull('bast_document_id')
                    ->orWhereHas('documents', fn ($document) => $document->whereLike('file_name', '%bast%'));
            })->count(),
            'documents' => ProjectDocument::query()
                ->whereIn('project_id', (clone $summaryBase)->reorder()->select('projects.id'))
                ->count(),
        ];

        $projects = $query->paginate(20)->withQueryString();

        $projects->getCollection()->transform(function (Project $project) {
            $project->document_checks = $this->documentChecks($project);
            $project->document_score = count(array_filter($project->document_checks));

            return $project;
        });

        $retailQuotations = \App\Models\Proposal::query()
            ->where('is_retail', true)
            ->where(function ($q) {
                $q->where('status', 'accepted')
                    ->orWhereNotNull('client_po_number')
                    ->orWhereNotNull('po_number');
            })
            ->with('items')
            ->latest('id')
            ->limit(50)
            ->get();

        return view('inside-sales.projects.documents', [
            'projects' => $projects,
            'retailQuotations' => $retailQuotations,
            'summary' => $summary,
            'statuses' => ProjectStatus::orderBy('sort_order')->get(['id', 'name']),
        ]);
    }

    /**
     * Kelengkapan dokumen administrasi proyek.
     * PO dan BAST memakai data resmi project/proposal; SPK dan Kontrak
     * dideteksi dari nama/kategori dokumen yang sudah diunggah.
     *
     * @return array<string, bool>
     */
    private function documentChecks(Project $project): array
    {
        $documents = $project->documents;

        $contains = function (array $keywords) use ($documents): bool {
            foreach ($documents as $document) {
                $haystack = mb_strtolower(implode(' ', array_filter([
                    (string) $document->file_name,
                    (string) ($document->title ?? ''),
                    (string) ($document->category?->name ?? ''),
                ])));

                foreach ($keywords as $keyword) {
                    if (preg_match('/\b'.preg_quote($keyword, '/').'\b/i', $haystack) === 1) {
                        return true;
                    }
                }
            }

            return false;
        };

        return [
            'po' => filled($project->proposal?->po_document_path)
                || filled($project->proposal?->po_number)
                || $documents->contains(fn (ProjectDocument $document) => $document->doc_type === 'po'),
            'spk' => $contains(['spk']),
            'bast' => filled($project->bast_number)
                || filled($project->bast_document_id)
                || $contains(['bast']),
            'kontrak' => $contains(['kontrak', 'contract', 'perjanjian']),
        ];
    }
}
