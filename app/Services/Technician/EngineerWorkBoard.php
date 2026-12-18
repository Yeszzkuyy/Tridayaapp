<?php

namespace App\Services\Technician;

use App\Models\Instalasi;
use App\Models\Survey;
use App\Models\TechnicalRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as Query;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Papan kerja engineer: satu daftar untuk permintaan Sales, survey, dan
 * instalasi. Harga instalasi tidak ikut di papan ini.
 *
 * Jadwal manual tidak ikut di papan ini: jadwal hanya tampil di kalender
 * Schedule. Hanya survey/instalasi yang tidak lahir dari Technical Request
 * yang ditampilkan sebagai baris sendiri supaya satu pekerjaan tidak muncul
 * dua kali. Baris request induk tetap menjadi wakil pekerjaan tersebut.
 */
class EngineerWorkBoard
{
    private const STAGE_ORDER = ['incoming', 'active', 'done'];

    public const STAGES = ['all', ...self::STAGE_ORDER];

    public const SOURCES = ['request', 'survey', 'installation'];

    /** @return array{LengthAwarePaginator, array<string, int>, array<int, int>} */
    public function page(User $user, string $tab, string $scope, string $projectScope, ?string $type, ?string $workType, ?string $technician, string $search, int $perPage): array
    {
        $index = $this->index($user, $scope, $projectScope, $type, $workType, $technician);
        $stageOrder = $tab === 'all' ? null : array_search($tab, self::STAGE_ORDER, true);
        $page = LengthAwarePaginator::resolveCurrentPage();
        $offset = ($page - 1) * $perPage;
        $counts = array_fill_keys(self::STAGES, 0);
        $usedWorkTypes = [];

        if ($search === '') {
            foreach ((clone $index)->select('stage_order', 'work_type_id')->selectRaw('count(*) as total')
                ->groupBy('stage_order', 'work_type_id')->get() as $row) {
                $counts[self::STAGE_ORDER[$row->stage_order]] += (int) $row->total;
                $usedWorkTypes[$row->work_type_id] = true;
            }

            $items = $this->details($user, $this->orderIndex(
                $index->when($stageOrder !== null, fn (Query $query) => $query->where('stage_order', $stageOrder)),
                $tab,
            )->forPage($page, $perPage)->get());
        } else {
            // Pencarian mengikuti label terjemahan dan gabungan nama engineer
            // yang tampil. Proses per kelompok, simpan hanya halaman yang dibuka.
            $items = collect();
            $position = 0;
            $needle = mb_strtolower($search);
            $this->orderIndex($index, $tab)->chunk(100, function (Collection $batch) use (
                $user, $needle, $tab, $offset, $perPage, $items, &$counts, &$usedWorkTypes, &$position
            ) {
                foreach ($this->details($user, $batch) as $row) {
                    if (! $this->matchesSearch($row, $needle)) {
                        continue;
                    }

                    $counts[$row['stage']]++;
                    $usedWorkTypes[$row['work_type_id']] = true;
                    if ($tab !== 'all' && $row['stage'] !== $tab) {
                        continue;
                    }
                    if ($position >= $offset && $items->count() < $perPage) {
                        $items->push($row);
                    }
                    $position++;
                }
            });
        }

        $counts['all'] = array_sum($counts);

        return [
            new LengthAwarePaginator($items, $counts[$tab], $perPage, $page, ['path' => LengthAwarePaginator::resolveCurrentPath()]),
            $counts,
            array_filter(array_keys($usedWorkTypes)),
        ];
    }

    private function matchesSearch(array $row, string $needle): bool
    {
        foreach (['title', 'customer', 'project', 'work_type_name', 'location', 'technician_names', 'type_label'] as $field) {
            $value = $row[$field] ?? null;
            if (is_string($value) && str_contains(mb_strtolower($value), $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ambil indeks ringan untuk filter, hitungan tab, dan urutan lintas sumber.
     * Detail pekerjaan dimuat belakangan untuk baris yang akan ditampilkan.
     */
    private function index(User $user, string $scope, string $projectScope, ?string $type, ?string $workType, ?string $technician): Query
    {
        $union = null;
        foreach ($type === null ? self::SOURCES : [$type] as $source) {
            $query = match ($source) {
                'request' => TechnicalRequest::query()->where('request_type', '!=', 'estimate'),
                'survey' => Survey::query()->whereNull('technical_request_id'),
                'installation' => Instalasi::query()->whereNull('technical_request_id'),
            };
            $assignee = $source === 'request' ? 'assigned_technician_id' : 'technician_user_id';

            if ($scope === 'mine') {
                $this->filterTechnician($query, $source, $assignee, (string) $user->id, includeRequester: true);
            }
            if ($technician === 'unassigned' || ($technician !== null && ctype_digit($technician))) {
                $this->filterTechnician($query, $source, $assignee, $technician);
            }
            if ($projectScope !== 'all') {
                $query->whereNull('project_id', not: $projectScope === 'project');
            }
            if ($workType !== null) {
                $workTypeId = (int) $workType;
                $query->where('work_type_id', $workTypeId === 0 ? null : $workTypeId);
            }

            $stage = match ($source) {
                'request' => "case when status in ('waiting_lead', 'accepted') then 0 when status in ('assigned', 'in_progress') then 1 else 2 end",
                'survey' => "case when status = 'completed' then 2 else 1 end",
                'installation' => "case when status in ('completed', 'cancelled') then 2 else 1 end",
            };
            $dateColumn = match ($source) {
                'request' => 'target_date',
                'survey' => 'survey_date',
                'installation' => 'schedule_date',
            };
            // Ketiga tanggal pekerjaan ditampilkan sebagai tanggal tanpa jam.
            $date = "substr(cast($dateColumn as text), 1, 10) || ' 00:00:00'";
            if ($source === 'installation') {
                $date = "coalesce($date, cast(created_at as text))";
            }

            $branch = $query->select(['id', 'work_type_id'])
                ->selectRaw("cast(? as text) as source, $stage as stage_order, $date as job_date", [$source])
                ->selectRaw('coalesce(created_at, updated_at) as sort_at')
                ->toBase();
            $union = $union === null ? $branch : $union->unionAll($branch);
        }

        return DB::query()->fromSub($union, 'work_items');
    }

    private function orderIndex(Query $query, string $tab): Query
    {
        if ($tab === 'all') {
            $query->orderBy('stage_order');
        }
        if ($tab === 'all' || $tab === 'active') {
            $query->orderByRaw('case when job_date is null then 1 else 0 end')->orderBy('job_date');
        }

        return $query->orderByRaw('case when sort_at is null then 1 else 0 end')->orderByDesc('sort_at')
            ->orderByRaw("case source when 'request' then 0 when 'survey' then 1 else 2 end")
            ->orderByDesc('id');
    }

    private function filterTechnician(Builder $query, string $source, string $assignee, string $filter, bool $includeRequester = false): void
    {
        $id = (int) $filter;
        if ($filter === 'unassigned') {
            $query->whereNull($assignee);
            if ($source === 'request') {
                $query->whereDoesntHave('supportUsers');
            }

            return;
        }

        if ($id === 0) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where(function (Builder $query) use ($source, $assignee, $id, $includeRequester) {
            $query->where($assignee, $id);
            if ($source === 'request') {
                $query->orWhereHas('supportUsers', fn (Builder $users) => $users->whereKey($id));
                if ($includeRequester) {
                    $query->orWhere('requested_by', $id);
                }
            }
        });
    }

    private function details(User $user, Collection $index): Collection
    {
        $details = $index->groupBy('source')->flatMap(function (Collection $items, string $source) use ($user) {
            $ids = $items->pluck('id')->all();

            return match ($source) {
                'request' => $this->requestRows($user, ids: $ids),
                'survey' => $this->surveyRows($user, ids: $ids),
                'installation' => $this->installationRows($user, ids: $ids),
            };
        })->keyBy('key');

        return $index->map(fn ($row) => $details->get($row->source.'-'.$row->id))->filter()->values();
    }

    public function rowsForUser(User $user): Collection
    {
        $index = $this->index($user, 'mine', 'all', null, null, null)
            ->orderByRaw("case source when 'request' then 0 when 'survey' then 1 else 2 end")
            ->orderByDesc('id');

        $rows = collect();
        $index->chunk(100, function (Collection $items) use ($user, $rows) {
            foreach ($this->details($user, $items) as $row) {
                $rows->push($row);
            }
        });

        return $rows;
    }

    /**
     * Tugas yang terikat ke satu project, untuk tab Work di detail project.
     * Survey/instalasi yang lahir dari Technical Request tetap ditampilkan
     * karena tab project harus lengkap.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function rowsForProject(User $user, int $projectId): Collection
    {
        return collect()
            ->concat($this->requestRows($user, $projectId))
            ->concat($this->surveyRows($user, $projectId))
            ->concat($this->installationRows($user, $projectId))
            ->sortByDesc('sort_at')
            ->values();
    }

    /** @return Collection<int, array<string, mixed>> */
    private function requestRows(User $user, ?int $projectId = null, ?array $ids = null): Collection
    {
        $requests = TechnicalRequest::with(['lead.customer', 'project', 'workType', 'technician', 'supportUsers'])
            ->where('request_type', '!=', 'estimate')
            ->when($projectId !== null, fn ($query) => $query->where('project_id', $projectId))
            ->when($ids !== null, fn ($query) => $query->whereKey($ids))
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
                'request_type' => $request->request_type,
                'title' => $request->title ?: TechnicalRequest::typeLabel($request->request_type),
                'type_label' => TechnicalRequest::typeLabel($request->request_type),
                'customer' => $customer?->name,
                'project' => $request->project?->project_name,
                'project_id' => $request->project_id,
                'project_code' => $request->project?->project_code,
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
    private function surveyRows(User $user, ?int $projectId = null, ?array $ids = null): Collection
    {
        $surveys = Survey::with(['project.customer', 'customer', 'workType', 'technician'])
            ->when(
                $projectId === null,
                fn ($query) => $query->whereNull('technical_request_id'),
                fn ($query) => $query->where('project_id', $projectId),
            )
            ->when($ids !== null, fn ($query) => $query->whereKey($ids))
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
                'project_id' => $survey->project_id,
                'project_code' => $survey->project?->project_code,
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
    private function installationRows(User $user, ?int $projectId = null, ?array $ids = null): Collection
    {
        $installations = Instalasi::with(['project.customer', 'customer', 'workType', 'technician'])
            ->when(
                $projectId === null,
                fn ($query) => $query->whereNull('technical_request_id'),
                fn ($query) => $query->where('project_id', $projectId),
            )
            ->when($ids !== null, fn ($query) => $query->whereKey($ids))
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
                'project_id' => $installation->project_id,
                'project_code' => $installation->project?->project_code,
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

    private function requestStage(string $status): string
    {
        return match ($status) {
            'waiting_lead', 'accepted' => 'incoming',
            'assigned', 'in_progress' => 'active',
            default => 'done',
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
