<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ExamSession extends Model
{
    protected $fillable = [
        'periodic_exam_id', 'employee_id', 'retake_of_result_id', 'token', 'status', 'duration_minutes',
        'started_at', 'finished_at', 'total_points', 'earned_points',
        'score_percent', 'exam_result_id',
    ];

    // Faqat unique indeks uchun (asosiy havolada 1, qayta topshirishda NULL).
    protected $hidden = ['primary_slot'];

    protected $casts = [
        'started_at'    => 'datetime',
        'finished_at'   => 'datetime',
        'score_percent' => 'decimal:2',
    ];

    public function periodicExam()
    {
        return $this->belongsTo(PeriodicExam::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function examResult()
    {
        return $this->belongsTo(ExamResult::class);
    }

    /**
     * Qayta topshirish havolasi bo'lsa — u qaysi qoniqarsiz natija uchun berilgan.
     */
    public function retakeOf()
    {
        return $this->belongsTo(ExamResult::class, 'retake_of_result_id');
    }

    /**
     * Yangi havola uchun umumiy atributlar: token, imtihon turi vaqti; ballar test boshlanganda hisoblanadi.
     */
    public static function newAttributes(PeriodicExam $exam): array
    {
        return [
            'token'            => Str::random(48),
            'duration_minutes' => $exam->examType->duration_minutes,
            'total_points'     => 0,
        ];
    }

    /**
     * Test boshlangan, lekin vaqti tugagan (holati hali in_progress bo'lishi mumkin).
     */
    public function isPastDeadline(): bool
    {
        return $this->status === 'in_progress'
            && $this->started_at
            && now()->greaterThan($this->started_at->copy()->addMinutes($this->duration_minutes));
    }

    /**
     * Havola hali ishlatilishi mumkin: boshlanmagan yoki vaqti tugamagan.
     */
    public function isActive(): bool
    {
        return $this->status === 'pending' || ($this->status === 'in_progress' && ! $this->isPastDeadline());
    }

    /**
     * Ko'rsatish uchun holat: vaqti tugagan in_progress — "expired".
     */
    protected function effectiveStatus(): Attribute
    {
        return Attribute::get(fn () => $this->isPastDeadline() ? 'expired' : $this->status);
    }

    public function sessionQuestions()
    {
        return $this->hasMany(ExamSessionQuestion::class)->orderBy('question_order');
    }
}
