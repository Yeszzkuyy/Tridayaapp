<?php

namespace App\Services\Technician;

use App\Models\Instalasi;
use App\Models\PriceRequest;
use App\Models\Survey;
use App\Models\TechnicalRequest;
use App\Models\TechnicianSchedule;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Papan kerja engineer: satu daftar untuk permintaan Sales, jadwal manual,
 * survey, instalasi, dan request harga.
 *
 * Hanya survey/instalasi/jadwal yang tidak lahir dari Technical Request yang
 * ditampilkan sebagai baris sendiri supaya satu pekerjaan tidak muncul dua
 * kali. Baris request induk tetap menjadi wakil pekerjaan tersebut.
 */
class EngineerWorkBoard
{
    public const STAGES = ['all', 'incoming', 'active', 'done'];

    public const SOURCES = ['request', 'schedule', 'survey', 'installation', 'price'];

    /** @return Collection<int, array<string, mixed>> */
    public function rows(User $user): Collection
    {
        return collect()
            ->concat($this->requestRows($user))
            ->concat($this->scheduleRows($user))
            ->concat($this->surveyRows($user))
            ->concat($this->installationRows($user))
            ->concat($this->priceRows($user))
            ->values();
    }

    /** @return Collection<int, array<string, mixed>> */
    private function requestRows(User $user): Collection
    {
        $requests = TechnicalRequest::with(['lead.customer', 'project', 'workType', 'technician', 'supportUsers'])
            ->where('request_type', '!=', 'estimate')
            ->latest('id')
            ->get();

        return $requests->map(function (TechnicalRequest $request) use ($user) {
            $customer = $request->lead?->customer;
            $technicianIds = collect([$request->assigned_technician_id])
                ->merge($request->supportUsers->pluck('id'))
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();
            $technicianNames = collect([$request->technician?->name])
                ->merge($request->supportUsers->pluck('name'))
                ->filter()
                ->unique()
                ->implode(', ');

            return [
                'key' => 'request-'.$request->id,
                'source' => 'request',
                'source_label' => __('Sales Request'),
                'title' => $request->title ?: TechnicalRequest::typeLabel($request->request_type),
                'type_label' => TechnicalRequest::typeLabel($request->request_type),
                'customer' => $customer?->name,
                'project' => $request->project?->project_name,
                'work_type_id' => $request->work_type_id,
                'work_type_name' => $request->workType?->name,
                'location' => $request->location ?: $customer?->address,
                'date' => $request->target_date,
                'time' => $request->target_time ? substr((string) $request->target_time, 0, 5) : null,
                'status' => $request->status,
                'status_label' => TechnicalRequest::statusLabel($request->status),
                'status_color' => $this->requestColor($request->status),
                'is_urgent' => $request->priority === 'urgent',
                'technician_names' => $technicianNames,
                'technician_ids' => $technicianIds,
                'is_mine' => (int) $request->requested_by === (int) $user->id
                    || in_array((int) $user->id, $technicianIds, true),
                'url' => route('teknisi.tasks.show', $request),
                'sort_at' => $request->created_at ?? $request->updated_at,
                'stage' => $this->requestStage($request->status),
            ];
        });
    }

    /** @return Collection<int, array<string, mixed>> */
    private function scheduleRows(User $user): Collection
    {
        $schedules = TechnicianSchedule::with(['customer', 'project.customer', 'workType', 'technician', 'technicians'])
            ->whereNull('technical_request_id')
            ->latest('id')
            ->get();

        return $schedules->map(function (TechnicianSchedule $schedule) use ($user) {
            $customer = $schedule->displayCustomer();
            $date = $schedule->start_at?->setTimezone('Asia/Jakarta');
            $technicians = $schedule->technicianList();
            $technicianIds = $technicians->pluck('id')->map(fn ($id) => (int) $id)->unique()->values()->all();

            return [
                'key' => 'schedule-'.$schedule->id,
                'source' => 'schedule',
                'source_label' => __('Schedule'),
                'title' => $schedule->title ?: __('Schedule'),
                'type_label' => __('Schedule'),
                'customer' => $customer?->name,
                'project' => $schedule->project?->project_name,
                'work_type_id' => $schedule->work_type_id,
                'work_type_name' => $schedule->workType?->name,
                'location' => $schedule->location ?: $customer?->address,
                'date' => $date,
                'time' => $date?->format('H:i'),
                'status' => $schedule->status,
                'status_label' => __(TechnicianSchedule::STATUSES[$schedule->status] ?? $schedule->status),
                'status_color' => $this->scheduleColor($schedule->status),
                'is_urgent' => false,
                'technician_names' => $technicians->pluck('name')->implode(', ') ?: null,
                'technician_ids' => $technicianIds,
                'is_mine' => in_array((int) $user->id, $technicianIds, true),
                'url' => route('teknisi.jadwal', [
                    'date' => $date?->toDateString(),
                    'open' => $schedule->id,
                    'from' => 'work',
                ]),
                'sort_at' => $schedule->created_at ?? $schedule->updated_at,
                'stage' => $this->scheduleStage($schedule->status),
            ];
        });
    }

    /** @return Collection<int, array<string, mixed>> */
    private function surveyRows(User $user): Collection
    {
        $surveys = Survey::with(['project.customer', 'customer', 'workType', 'technician'])
            ->whereNull('technical_request_id')
            ->latest('id')
            ->get();

        return $surveys->map(function (Survey $survey) use ($user) {
            $customer = $survey->customer ?: $survey->project?->customer;
            $technicianIds = collect([$survey->technician_user_id])->filter()->map(fn ($id) => (int) $id)->all();

            return [
                'key' => 'survey-'.$survey->id,
                'source' => 'survey',
                'source_label' => __('Survey'),
                'title' => $survey->title ?: __('Survey'),
                'type_label' => __('Survey'),
                'customer' => $customer?->name,
                'project' => $survey->project?->project_name,
                'work_type_id' => $survey->work_type_id,
                'work_type_name' => $survey->workType?->name,
                'location' => $survey->location ?: $customer?->address,
                'date' => $survey->survey_date,
                'time' => null,
                'status' => $survey->status,
                'status_label' => $this->surveyLabel($survey->status),
                'status_color' => $this->surveyColor($survey->status),
                'is_urgent' => false,
                'technician_names' => $survey->technician?->name,
                'technician_ids' => $technicianIds,
                'is_mine' => in_array((int) $user->id, $technicianIds, true),
                'url' => route('teknisi.surveys.show', $survey),
                'sort_at' => $survey->created_at ?? $survey->updated_at,
                'stage' => $this->surveyStage($survey->status),
            ];
        });
    }

    /** @return Collection<int, array<string, mixed>> */
    private function installationRows(User $user): Collection
    {
        $installations = Instalasi::with(['project.customer', 'customer', 'workType', 'technician'])
            ->whereNull('technical_request_id')
            ->latest('id')
            ->get();

        return $installations->map(function (Instalasi $installation) use ($user) {
            $customer = $installation->customer ?: $installation->project?->customer;
            $technicianIds = collect([$installation->technician_user_id])->filter()->map(fn ($id) => (int) $id)->all();
            $date = $installation->schedule_date ?? $installation->created_at;

            return [
                'key' => 'installation-'.$installation->id,
                'source' => 'installation',
                'source_label' => __('Installation'),
                'title' => $installation->project?->project_name ?? $installation->location ?? __('Installation'),
                'type_label' => __('Installation'),
                'customer' => $customer?->name,
                'project' => $installation->project?->project_name,
                'work_type_id' => $installation->work_type_id,
                'work_type_name' => $installation->workType?->name,
                'location' => $installation->location ?: $customer?->address,
                'date' => $date,
                'time' => null,
                'status' => $installation->status,
                'status_label' => $this->installationLabel($installation->status),
                'status_color' => $this->installationColor($installation->status),
                'is_urgent' => false,
                'technician_names' => $installation->technician?->name ?: $installation->technician_pic,
                'technician_ids' => $technicianIds,
                'is_mine' => in_array((int) $user->id, $technicianIds, true),
                'url' => route('teknisi.instalasis.show', $installation),
                'sort_at' => $installation->created_at ?? $installation->updated_at,
                'stage' => $this->installationStage($installation->status),
            ];
        });
    }

    /** @return Collection<int, array<string, mixed>> */
    private function priceRows(User $user): Collection
    {
        $priceRequests = PriceRequest::with(['customer', 'project', 'workType', 'requester', 'assignee'])
            ->latest('id')
            ->get();

        return $priceRequests->map(function (PriceRequest $priceRequest) use ($user) {
            $technicianIds = collect([$priceRequest->assigned_to])->filter()->map(fn ($id) => (int) $id)->all();

            return [
                'key' => 'price-'.$priceRequest->id,
                'source' => 'price',
                'source_label' => __('Installation Price'),
                'title' => $priceRequest->customer?->name ?? __('Installation Price').' #'.$priceRequest->id,
                'type_label' => __('Installation Price'),
                'customer' => $priceRequest->customer?->name,
                'project' => $priceRequest->project?->project_name,
                'work_type_id' => $priceRequest->work_type_id,
                'work_type_name' => $priceRequest->workType?->name,
                'location' => null,
                'date' => $priceRequest->created_at,
                'time' => null,
                'status' => $priceRequest->status,
                'status_label' => PriceRequest::statusLabel($priceRequest->status),
                'status_color' => $this->priceColor($priceRequest->status),
                'is_urgent' => false,
                'technician_names' => $priceRequest->assignee?->name,
                'requester' => $priceRequest->requester?->name,
                'technician_ids' => $technicianIds,
                'is_mine' => (int) $priceRequest->requested_by === (int) $user->id
                    || in_array((int) $user->id, $technicianIds, true),
                'url' => route('teknisi.price-requests.show', $priceRequest),
                'sort_at' => $priceRequest->created_at ?? $priceRequest->updated_at,
                'stage' => $this->priceStage($priceRequest->status),
            ];
        });
    }

    private function requestStage(string $status): string
    {
        return match ($status) {
            'waiting_lead', 'accepted' => 'incoming',
            'assigned', 'in_progress' => 'active',
            default => 'done',
        };
    }

    private function scheduleStage(string $status): string
    {
        return match ($status) {
            'completed', 'cancelled' => 'done',
            default => 'active',
        };
    }

    private function surveyStage(string $status): string
    {
        return $status === Survey::STATUS_COMPLETED ? 'done' : 'active';
    }

    private function installationStage(string $status): string
    {
        return match ($status) {
            'completed', 'cancelled' => 'done',
            default => 'active',
        };
    }

    private function priceStage(string $status): string
    {
        return match ($status) {
            'waiting_lead', 'accepted' => 'incoming',
            'assigned', 'in_progress', 'revision', 'waiting_sales_review' => 'active',
            default => 'done',
        };
    }

    private function requestColor(string $status): string
    {
        return match ($status) {
            'waiting_lead' => 'slate',
            'accepted' => 'blue',
            'assigned' => 'purple',
            'in_progress' => 'yellow',
            'completed' => 'green',
            'rejected', 'cancelled' => 'red',
            default => 'slate',
        };
    }

    private function scheduleColor(string $status): string
    {
        return match ($status) {
            'scheduled' => 'blue',
            'on_progress' => 'yellow',
            'completed' => 'green',
            'cancelled' => 'red',
            default => 'slate',
        };
    }

    private function surveyColor(string $status): string
    {
        return match ($status) {
            'draft' => 'slate',
            'scheduled' => 'blue',
            'on_survey' => 'yellow',
            'completed' => 'green',
            default => 'slate',
        };
    }

    private function installationColor(string $status): string
    {
        return match ($status) {
            'scheduled' => 'blue',
            'on_progress' => 'yellow',
            'waiting' => 'orange',
            'completed' => 'green',
            'cancelled' => 'red',
            default => 'slate',
        };
    }

    private function priceColor(string $status): string
    {
        return match ($status) {
            'waiting_lead' => 'slate',
            'accepted' => 'blue',
            'assigned' => 'purple',
            'in_progress' => 'yellow',
            'waiting_sales_review', 'revision' => 'orange',
            'completed' => 'green',
            'rejected', 'cancelled' => 'red',
            default => 'slate',
        };
    }

    private function surveyLabel(string $status): string
    {
        return match ($status) {
            'draft' => __('Draft'),
            'scheduled' => __('Scheduled'),
            'on_survey' => __('On Survey'),
            'completed' => __('Completed'),
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    private function installationLabel(string $status): string
    {
        return match ($status) {
            'scheduled' => __('Scheduled'),
            'on_progress' => __('On Progress'),
            'waiting' => __('Waiting'),
            'completed' => __('Completed'),
            'cancelled' => __('Cancelled'),
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }
}
