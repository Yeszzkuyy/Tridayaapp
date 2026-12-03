<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InsideSalesArchiveFolder extends Model
{
    protected $fillable = [
        'parent_id',
        'name',
        'pt_group',
        'description',
        'created_by',
    ];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('name');
    }

    public function files()
    {
        return $this->hasMany(InsideSalesArchiveFile::class, 'folder_id')->latest('id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function ptLabel(): string
    {
        return $this->pt_group === 'UMUM' ? __('Umum') : $this->pt_group;
    }
}
