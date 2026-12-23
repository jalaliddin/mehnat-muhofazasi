<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamResult extends Model
{
    protected $fillable = [
        'periodic_exam_id', 'employee_id', 'order_id',
        'grade', 'score', 'notes', 'is_passed', 'retake_required', 'retake_exam_id', 'practical_grade',
    ];

    protected $casts = [
        'score'           => 'float',
        'is_passed'       => 'boolean',
        'retake_required' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::deleting(function (ExamResult $result) {
            $result->certificate?->delete();
        });
    }

    /**
     * Hujjat (sertifikat/guvohnoma) berilishi mumkinmi: topshirgan va (guvohnomada) amaliy baho qoniqarsiz emas.
     */
    public function qualifiesForDocument(): bool
    {
        if (! $this->is_passed) {
            return false;
        }

        return ! ($this->periodicExam?->isGuvohnoma() && $this->practical_grade === 'unsatisfactory');
    }

    /**
     * Qayta topshirishda yangi natijaga o'tadigan amaliy baho: faqat shu davriy imtihonning o'zida.
     */
    public function practicalGradeFor(int $periodicExamId): ?string
    {
        return (int) $this->periodic_exam_id === $periodicExamId ? $this->practical_grade : null;
    }

    public function periodicExam()
    {
        return $this->belongsTo(PeriodicExam::class);
    }

    public function certificate()
    {
        return $this->hasOne(Certificate::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Shu qoniqarsiz natija uchun berilgan qayta topshirish havolalari.
     */
    public function retakeSessions()
    {
        return $this->hasMany(ExamSession::class, 'retake_of_result_id');
    }

    public function retakeSession()
    {
        return $this->hasOne(ExamSession::class, 'retake_of_result_id')->latestOfMany();
    }

    public function retakeExam()
    {
        return $this->belongsTo(PeriodicExam::class, 'retake_exam_id');
    }

    public static function applyGradeStatus(array $data): array
    {
        if (isset($data['grade'])) {
            if ($data['grade'] === 'unsatisfactory') {
                $data['is_passed'] = false;
                $data['retake_required'] = true;
            } else {
                $data['is_passed'] = true;
                $data['retake_required'] = false;
            }
        }

        return $data;
    }

    public static function gradeForScore(float $scorePercent, int $passingScore): string
    {
        if ($scorePercent >= $passingScore + 20) {
            return 'excellent';
        }
        if ($scorePercent >= $passingScore + 10) {
            return 'good';
        }
        if ($scorePercent >= $passingScore) {
            return 'satisfactory';
        }

        return 'unsatisfactory';
    }
}
