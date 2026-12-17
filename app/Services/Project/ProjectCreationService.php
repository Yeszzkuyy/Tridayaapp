<?php

namespace App\Services\Project;

use App\Models\Customer;
use App\Models\GoodsReceipt;
use App\Models\Lead;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\SupplierInvoice;
use App\Models\SupplierPurchaseOrder;
use App\Models\User;
use App\Models\WorkType;
use App\Notifications\ProjectConvertedNotification;
use App\Services\CustomerLifecycleService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Satu pintu pembuatan project dari Lead.
 *
 * Aturan:
 * - Setiap project baru wajib terhubung ke satu lead.
 * - Lead Engineer membuat draft (tanpa PO).
 * - Sales memfinalisasi project yang sama setelah quotation accepted dan
 *   PO customer verified.
 * - Satu lead hanya boleh punya satu project, termasuk project di Trash.
 */
class ProjectCreationService
{
    public function __construct(
        private readonly ProjectService $projects
    ) {}

    public function createFromLead(Lead $lead, User $actor, array $data, ?Proposal $proposal = null): Project
    {
        $isLeadEngineer = $actor->hasRole('lead-technician') || $actor->hasRole('super-admin');
        $isSalesOwner = $actor->can('manage-sales') && (int) $lead->assigned_to === (int) $actor->id;

        abort_unless($isLeadEngineer || $isSalesOwner, 403);

        $customer = $lead->customer_id ? Customer::withTrashed()->find($lead->customer_id) : null;
        if (! $customer || $customer->trashed() || $customer->isArchived()) {
            throw ValidationException::withMessages([
                'lead_id' => __('Customer lead ini sedang diarsipkan atau dihapus, jadi belum bisa dibuatkan project.'),
            ]);
        }

        if ($isSalesOwner && ! $isLeadEngineer) {
            $proposal = $this->resolveSalesProposal($lead, $proposal);
            $this->assertProposalReady($proposal);
        } else {
            // Draft Lead Engineer tidak memakai PO/quotation. Jika Sales
            // mengirim proposal, tetap divalidasi.
            if ($proposal) {
                $this->assertProposalReady($proposal);
            }
        }

        return DB::transaction(function () use ($lead, $actor, $data, $proposal, $isLeadEngineer) {
            $lockedLead = Lead::whereKey($lead->id)->lockForUpdate()->firstOrFail();

            if ($lockedLead->status === 'lost') {
                throw ValidationException::withMessages([
                    'lead_id' => __('Lead ini sudah Lost, jadi tidak bisa dibuatkan project.'),
                ]);
            }

            $existing = Project::withTrashed()
                ->where('lead_id', $lockedLead->id)
                ->lockForUpdate()
                ->first();

            if ($existing?->trashed()) {
                throw ValidationException::withMessages([
                    'lead_id' => __('Project untuk lead ini ada di Trash. Pulihkan project tersebut, jangan membuat project baru.'),
                ]);
            }

            if ($existing) {
                $this->assertProposalCanAttach($existing, $proposal);

                if ($proposal) {
                    $this->attachProposal($existing, $proposal, $data, $actor);
                    $this->markLeadWon($lockedLead);
                }

                return $existing->refresh();
            }

            if (! $proposal && ! $isLeadEngineer) {
                throw ValidationException::withMessages([
                    'lead_id' => __('Quotation accepted dan PO verified diperlukan sebelum membuat project.'),
                ]);
            }

            $workType = WorkType::find($data['work_type_id'] ?? null);
            $name = trim((string) ($data['project_name'] ?? ''));

            if ($name === '' && $proposal) {
                $name = $this->suggestedProjectName($proposal, $workType);
            }

            $project = $this->projects->create([
                'lead_id' => $lockedLead->id,
                'customer_id' => $lockedLead->customer_id,
                'sales_user_id' => $lockedLead->assigned_to ?? $proposal?->created_by,
                'teknisi_user_id' => $data['teknisi_user_id'] ?? null,
                'support_user_ids' => $data['support_user_ids'] ?? [],
                'work_type_id' => $data['work_type_id'] ?? null,
                'technical_field_id' => $data['technical_field_id'] ?? null,
                'project_name' => $name,
                'description' => $this->description($lockedLead, $proposal, $data),
                'start_date' => $data['start_date'] ?? null,
                'requires_delivery' => $data['requires_delivery'] ?? true,
                'requires_installation' => $data['requires_installation'] ?? true,
                'requires_survey' => $data['requires_survey'] ?? true,
                'requires_sizing' => $data['requires_sizing'] ?? true,
                'proposal_id' => $proposal?->id,
                'quotation_number' => $proposal?->proposal_number,
                'workflow_state' => $proposal ? ['request'] : null,
            ]);

            if ($proposal) {
                $this->attachProposal($project, $proposal, $data, $actor);
                $this->markLeadWon($lockedLead);

                // Notifikasi dan sinkronisasi workflow dilakukan setelah
                // transaksi selesai agar kegagalan notifikasi tidak
                // membatalkan project.
                DB::afterCommit(function () use ($project, $actor) {
                    app(ProjectWorkflowService::class)->sync($project, false);

                    Notification::send(
                        User::role('lead-technician')->where('id', '!=', $actor->id)->get(),
                        new ProjectConvertedNotification($project)
                    );
                });
            } else {
                // Draft Lead Engineer: catat jejak project tanpa mengubah
                // lead menjadi won. Lead baru won setelah quotation accepted
                // dan PO customer verified.
                $this->log($lockedLead, 'project_created', ['project_id' => $project->id]);
            }

            return $project;
        });
    }

    private function resolveSalesProposal(Lead $lead, ?Proposal $proposal): Proposal
    {
        $proposal ??= $lead->proposals()
            ->where('status', 'accepted')
            ->latest('id')
            ->first();

        if (! $proposal) {
            throw ValidationException::withMessages([
                'lead_id' => __('Belum ada quotation accepted untuk lead ini.'),
            ]);
        }

        if ((int) $proposal->lead_id !== (int) $lead->id) {
            throw ValidationException::withMessages([
                'lead_id' => __('Quotation tidak terhubung ke lead ini.'),
            ]);
        }

        $already = Project::withTrashed()
            ->where('proposal_id', $proposal->id)
            ->where('lead_id', '!=', $lead->id)
            ->exists();

        if ($already) {
            throw ValidationException::withMessages([
                'lead_id' => __('Quotation ini sudah dipakai oleh project lain.'),
            ]);
        }

        return $proposal;
    }

    private function assertProposalReady(Proposal $proposal): void
    {
        if ($proposal->status !== 'accepted') {
            throw ValidationException::withMessages([
                'lead_id' => __('Quotation harus Accepted sebelum membuat project.'),
            ]);
        }

        $proposal->loadMissing('items');
        if ($proposal->items->isEmpty() || (float) $proposal->grand_total <= 0) {
            throw ValidationException::withMessages([
                'lead_id' => __('Quotation harus punya item dan nilai lebih dari 0.'),
            ]);
        }

        if (! filled($proposal->po_document_path)) {
            throw ValidationException::withMessages([
                'lead_id' => __('Upload PO customer sebelum convert ke project.'),
            ]);
        }

        if (! filled($proposal->po_number)) {
            throw ValidationException::withMessages([
                'lead_id' => __('Isi nomor PO customer sebelum convert ke project.'),
            ]);
        }

        if (! filled($proposal->payment_scheme)) {
            throw ValidationException::withMessages([
                'lead_id' => __('Isi cara pembayaran sebelum convert ke project.'),
            ]);
        }

        if ($proposal->isPoReturned()) {
            throw ValidationException::withMessages([
                'lead_id' => __('PO customer sedang dikembalikan. Tunggu revisi PO sebelum convert.'),
            ]);
        }

        if (! $proposal->isPoVerified()) {
            throw ValidationException::withMessages([
                'lead_id' => __('PO customer harus diverifikasi Admin sebelum convert ke project.'),
            ]);
        }
    }

    private function assertProposalCanAttach(Project $project, ?Proposal $proposal): void
    {
        if (! $proposal) {
            return;
        }

        if ($project->proposal_id && (int) $project->proposal_id !== (int) $proposal->id) {
            throw ValidationException::withMessages([
                'lead_id' => __('Lead ini sudah memakai quotation lain untuk project-nya.'),
            ]);
        }

        $used = Project::withTrashed()
            ->where('proposal_id', $proposal->id)
            ->whereKeyNot($project->id)
            ->exists();

        if ($used) {
            throw ValidationException::withMessages([
                'lead_id' => __('Quotation ini sudah dipakai oleh project lain.'),
            ]);
        }
    }

    private function attachProposal(Project $project, Proposal $proposal, array $data, User $actor): void
    {
        $project->update([
            'proposal_id' => $proposal->id,
            'quotation_number' => $proposal->proposal_number,
            'sales_user_id' => $project->sales_user_id ?: ($proposal->lead?->assigned_to ?? $proposal->created_by),
            'work_type_id' => $project->work_type_id ?: ($data['work_type_id'] ?? null),
            'teknisi_user_id' => $project->teknisi_user_id ?: ($data['teknisi_user_id'] ?? null),
            'delivery_deadline' => $proposal->delivery_deadline,
        ]);

        SupplierPurchaseOrder::where('proposal_id', $proposal->id)
            ->whereNull('project_id')
            ->update(['project_id' => $project->id]);

        GoodsReceipt::whereNull('project_id')
            ->whereHas('purchaseOrder', fn ($query) => $query->where('proposal_id', $proposal->id))
            ->update(['project_id' => $project->id]);

        SupplierInvoice::whereNull('project_id')
            ->whereHas('purchaseOrder', fn ($query) => $query->where('proposal_id', $proposal->id))
            ->update(['project_id' => $project->id]);

        if (array_key_exists('support_user_ids', $data)) {
            $project->supportUsers()->sync($data['support_user_ids'] ?? []);
        }

        app(\App\Services\Project\ProjectService::class)->update($project, [
            'description' => $this->description($project->lead, $proposal, $data),
        ]);

        $this->log($proposal->lead, 'proposal_converted', [
            'number' => $proposal->proposal_number,
            'project_id' => $project->id,
            'actor_id' => $actor->id,
        ]);
    }

    private function markLeadWon(Lead $lead): void
    {
        if ($lead->status !== 'won') {
            $lead->update(['status' => 'won', 'closed_at' => now()]);
        }

        app(CustomerLifecycleService::class)->promoteFromLead($lead);
    }

    private function description(Lead $lead, ?Proposal $proposal, array $data): string
    {
        return trim(
            ($lead->kebutuhan ? "Kebutuhan: {$lead->kebutuhan}\n" : '')
            .($proposal?->notes ?? '')
            .(filled($data['notes'] ?? null) ? "\nCatatan untuk Engineer: {$data['notes']}" : '')
        );
    }

    private function suggestedProjectName(Proposal $proposal, ?WorkType $workType = null): string
    {
        $customer = trim((string) ($proposal->lead?->customer?->name ?? $proposal->customer ?? ''));
        $scope = trim((string) ($proposal->lead?->kebutuhan ?? $proposal->project_description ?? ''));

        if ($scope === '') {
            $scope = trim((string) ($workType?->name ?? ''));
        }

        $base = $customer !== '' ? $customer : __('Project');

        return $scope !== '' ? $base.' — '.Str::limit($scope, 60) : $base;
    }

    private function log(?Lead $lead, string $action, array $changes = []): void
    {
        if (! $lead) {
            return;
        }

        \App\Models\LeadActivity::create([
            'lead_id' => $lead->id,
            'user_id' => auth()->id(),
            'action' => $action,
            'changes' => $changes,
        ]);
    }
}
