<?php

namespace App\Models;

use App\Support\DocumentKind;
use Illuminate\Database\Eloquent\Model;

class PeriodicExam extends Model
{
    protected $fillable = [
        'organization_id', 'exam_type_id', 'order_id', 'title',
        'exam_date', 'frequency_months', 'next_exam_date', 'status', 'created_by',
        'course_start_date', 'course_end_date', 'certificate_type_id',
        'document_kind', 'profession', 'qualification_rank', 'theory_hours', 'practical_hours',
        'protocol_number', 'protocol_date',
    ];

    protected $casts = [
        'exam_date'      => 'date',
        'next_exam_date' => 'date',
        'course_start_date' => 'date',
        'course_end_date'   => 'date',
        'protocol_date'     => 'date',
    ];

    public function isGuvohnoma(): bool
    {
        return $this->document_kind === DocumentKind::GUVOHNOMA;
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function examType()
    {
        return $this->belongsTo(ExamType::class);
    }

    public function certificateType()
    {
        return $this->belongsTo(CertificateType::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function results()
    {
        return $this->hasMany(ExamResult::class);
    }

    public function certificates()
    {
        return $this->hasMany(Certificate::class);
    }

    public function employees()
    {
        return $this->belongsToMany(Employee::class, 'exam_participants');
    }
}
