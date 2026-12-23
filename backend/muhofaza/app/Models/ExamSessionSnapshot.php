<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamSessionSnapshot extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['exam_session_id', 'kind', 'trigger', 'path', 'size_bytes', 'taken_at'];

    protected $casts = [
        'taken_at' => 'datetime',
    ];

    public function examSession()
    {
        return $this->belongsTo(ExamSession::class);
    }
}
