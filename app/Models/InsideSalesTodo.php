<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InsideSalesTodo extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'notes',
        'due_date',
        'is_done',
        'completed_at',
    ];

    protected $casts = [
        'due_date' => 'date',
        'is_done' => 'boolean',
        'completed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Tugas yang masih terbuka, diurutkan dari tenggat paling dekat. */
    public function scopePending($query)
    {
        return $query->where('is_done', false)
            ->orderByRaw('due_date is null')
            ->orderBy('due_date')
            ->orderBy('id');
    }

    public function isOverdue(): bool
    {
        return ! $this->is_done
            && $this->due_date !== null
            && $this->due_date->lt(today());
    }

    public function isDueToday(): bool
    {
        return ! $this->is_done
            && $this->due_date !== null
            && $this->due_date->isSameDay(today());
    }
}
