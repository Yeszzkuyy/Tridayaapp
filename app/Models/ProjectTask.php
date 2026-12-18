<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes; // ← Tambahkan

class ProjectTask extends Model
{
    use SoftDeletes; // ← Tambahkan

    public const STATUSES = [
        'Open' => 'Open',
        'Progress' => 'In Progress',
        'Done' => 'Done',
    ];

    protected $fillable = [
        'project_id',
        'title',
        'assigned_to',
        'start_date',
        'due_date',
        'status',
        'description',
    ];

    protected $casts = [
        'start_date' => 'date',
        'due_date' => 'date',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function assignedEngineer()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public static function statusLabel(?string $status): string
    {
        return __(self::STATUSES[$status] ?? ($status ?: 'Open'));
    }
}
