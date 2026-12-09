<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeadTask extends Model
{
    use SoftDeletes;

    public const STATUSES = ['todo', 'in_progress', 'review', 'done', 'cancelled'];

    public const PRIORITIES = ['low', 'medium', 'high'];

    /** Kategori peluang yang diwarisi dari lead saat task dibuat. */
    public const OPPORTUNITY_TYPES = ['retail', 'project'];

    protected $fillable = [
        'lead_id',
        'estimator_request_id',
        'title',
        'description',
        'opportunity_type',
        'assigned_to',
        'due_date',
        'priority',
        'status',
        'cancel_reason',
        'cancelled_at',
        'created_by',
    ];

    protected $casts = [
        'due_date' => 'date',
        'cancelled_at' => 'datetime',
    ];

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function estimatorRequest()
    {
        return $this->belongsTo(EstimatorRequest::class);
    }

    /**
     * Sumber harga modal untuk request ini: tautan estimator yang dipilih
     * Sales, lalu lead yang sama, lalu customer yang sama (khusus yang sudah
     * di-accept) agar request estimator tanpa lead_id tetap terbaca.
     */
    public function resolvedEstimatorRequest(): ?EstimatorRequest
    {
        if ($this->estimator_request_id) {
            $linked = EstimatorRequest::query()
                ->whereKey($this->estimator_request_id)
                ->whereIn('status', ['answered', 'completed'])
                ->first();

            if ($linked) {
                return $linked;
            }
        }

        if ($this->lead_id) {
            $byLead = EstimatorRequest::query()
                ->where('lead_id', $this->lead_id)
                ->whereIn('status', ['answered', 'completed'])
                ->latest('id')
                ->first();

            if ($byLead) {
                return $byLead;
            }
        }

        $customerId = $this->lead?->customer_id;
        if (! $customerId) {
            return null;
        }

        return EstimatorRequest::query()
            ->where('customer_id', $customerId)
            ->where('status', 'completed')
            ->latest('id')
            ->first();
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function comments()
    {
        return $this->hasMany(LeadTaskComment::class)->orderBy('id', 'asc');
    }

    /** Riwayat file quotation (versi terbaru di atas). */
    public function attachments()
    {
        return $this->hasMany(LeadTaskAttachment::class)->latest('id');
    }

    /** Lampiran pendukung dari Sales (brief/requirement), bukan quotation. */
    public function requestFiles()
    {
        return $this->hasMany(LeadTaskRequestFile::class)->latest('id');
    }

    public function items()
    {
        return $this->hasMany(LeadTaskItem::class);
    }

    public function proposal()
    {
        // Satu task bisa punya beberapa revisi; yang dipakai selalu versi
        // dengan revision_number tertinggi (R0, R1, R2, ...).
        return $this->hasOne(Proposal::class)->latestOfMany('revision_number');
    }

    public static function statusLabel(?string $status): string
    {
        return match ($status) {
            'in_progress' => __('In Progress'),
            'review' => __('Review'),
            'done' => __('Done'),
            'cancelled' => __('Cancelled'),
            default => __('Todo'),
        };
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isRetail(): bool
    {
        return $this->opportunity_type === 'retail';
    }

    public static function opportunityTypeLabel(?string $type): string
    {
        return Lead::opportunityTypeLabel($type);
    }
}
