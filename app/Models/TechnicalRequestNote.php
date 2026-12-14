<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TechnicalRequestNote extends Model
{
    protected $fillable = [
        'technical_request_id',
        'user_id',
        'body',
    ];

    public function technicalRequest()
    {
        return $this->belongsTo(TechnicalRequest::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
