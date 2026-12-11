<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * File progress pekerjaan lapangan yang diunggah engineer untuk satu
 * Technical Request. Boleh banyak file per request dan per unggahan.
 */
class TechnicalRequestProgressFile extends Model
{
    protected $fillable = [
        'technical_request_id',
        'uploaded_by',
        'file_path',
        'file_name',
        'mime_type',
        'file_size',
    ];

    protected $casts = [
        'file_size' => 'integer',
    ];

    public function technicalRequest()
    {
        return $this->belongsTo(TechnicalRequest::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by')->withTrashed();
    }

    /** Ukuran file dalam bentuk manusiawi: 812 KB / 1.4 MB. */
    public function humanSize(): string
    {
        $bytes = (int) $this->file_size;

        if ($bytes >= 1024 * 1024) {
            return round($bytes / 1024 / 1024, 1).' MB';
        }

        return max(1, (int) round($bytes / 1024)).' KB';
    }
}
