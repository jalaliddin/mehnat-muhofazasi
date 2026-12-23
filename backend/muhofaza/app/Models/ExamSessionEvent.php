<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamSessionEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['exam_session_id', 'type', 'occurred_at', 'meta'];

    protected $casts = [
        'meta'        => 'array',
        'occurred_at' => 'datetime',
    ];

    public function examSession()
    {
        return $this->belongsTo(ExamSession::class);
    }
}
