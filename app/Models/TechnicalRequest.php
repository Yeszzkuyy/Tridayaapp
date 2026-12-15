<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TechnicalRequest extends Model
{
    use SoftDeletes;

    public const TYPES = [
        'survey', 'estimate', 'installation', 'troubleshooting', 'consultation', 'demo', 'poc', 'other',
    ];

    /**
     * Tipe yang ditawarkan di form Request Tim Engineer. 'estimate'
     * dikeluarkan karena sudah punya sistem sendiri (Request Harga).
     */
    public const FORM_TYPES = [
        'survey', 'installation', 'troubleshooting', 'consultation', 'demo', 'poc', 'other',
    ];

    public const PRIORITIES = ['normal', 'urgent'];

    public const STATUSES = [
        'waiting_lead', 'accepted', 'rejected', 'assigned', 'in_progress', 'completed', 'cancelled',
    ];

    protected $fillable = [
        'lead_id',
        'project_id',
        'work_type_id',
        'requested_by',
        'request_type',
        'title',
        'location',
        'purpose',
        'pic_contact_name',
        'pic_contact_phone',
        'requirement',
        'problem_description',
        'scope',
        'priority',
        'target_date',
        'target_time',
        'attachment_path',
        'notes',
        'status',
        'assigned_technician_id',
        'technical_result',
        'completed_at',
    ];

    protected $casts = [
        'target_date' => 'date',
        'completed_at' => 'datetime',
    ];

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function workType()
    {
        return $this->belongsTo(WorkType::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function technician()
    {
        return $this->belongsTo(User::class, 'assigned_technician_id');
    }

    /**
     * Riwayat keterangan pekerjaan, terbaru lebih dulu.
     */
    public function resultNotes()
    {
        return $this->hasMany(TechnicalRequestNote::class)->latest('created_at')->latest('id');
    }

    /**
     * Engineer pendukung (bisa banyak). Engineer utama tetap di
     * assigned_technician_id.
     */
    public function supportUsers()
    {
        return $this->belongsToMany(User::class, 'technical_request_supports', 'technical_request_id', 'user_id')
            ->withTimestamps();
    }

    /**
     * Semua engineer yang bertugas: utama + pendukung.
     *
     * @return array<int, int>
     */
    public function assignedEngineerIds(): array
    {
        $ids = $this->supportUsers->pluck('id')->map(fn ($id) => (int) $id)->all();

        if ($this->assigned_technician_id) {
            array_unshift($ids, (int) $this->assigned_technician_id);
        }

        return array_values(array_unique($ids));
    }

    /** Apakah user ini engineer utama atau support pada request ini. */
    public function isAssignedTo(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return (int) $this->assigned_technician_id === (int) $user->id
            || $this->supportUsers->contains('id', $user->id);
    }

    /**
     * Survey yang lahir dari request ini (maksimal satu — dijamin unik di DB).
     */
    public function survey()
    {
        return $this->hasOne(Survey::class);
    }

    public function installation()
    {
        return $this->hasOne(Instalasi::class);
    }

    public function schedules()
    {
        return $this->hasMany(TechnicianSchedule::class, 'technical_request_id');
    }

    public function progressFiles()
    {
        return $this->hasMany(TechnicalRequestProgressFile::class)->latest('id');
    }

    public static function typeLabel(string $type): string
    {
        return match ($type) {
            'survey' => __('Survey'),
            'estimate' => __('Price Estimation'),
            'installation' => __('Installation'),
            'troubleshooting' => __('Troubleshooting'),
            'consultation' => __('Technical Consultation'),
            'demo' => __('Product Demo'),
            'poc' => __('Product POC'),
            default => __('Other'),
        };
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'waiting_lead' => __('Waiting for Lead Technician'),
            'pending' => __('Pending'),
            'scheduled' => __('Scheduled'),
            'accepted' => __('Accepted'),
            'rejected' => __('Rejected'),
            'assigned' => __('Assigned'),
            'in_progress' => __('In Progress'),
            'on_progress' => __('On Progress'),
            'completed' => __('Completed'),
            'cancelled' => __('Cancelled'),
            default => $status,
        };
    }
}
