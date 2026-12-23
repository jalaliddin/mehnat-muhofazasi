<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamSession extends Model
{
    protected $fillable = [
        'periodic_exam_id', 'employee_id', 'token', 'status', 'duration_minutes',
        'access_code', 'started_at', 'finished_at', 'total_points', 'earned_points',
        'score_percent', 'exam_result_id',
    ];

    public const ACCESS_CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public const ACCESS_CODE_LENGTH = 8;

    protected static function booted(): void
    {
        static::creating(function (self $session) {
            $session->access_code ??= self::newAccessCode();
        });
    }

    /** Bazada band bo'lmagan 8 belgili ID. */
    public static function newAccessCode(): string
    {
        $max = strlen(self::ACCESS_CODE_ALPHABET) - 1;

        do {
            $code = '';
            for ($i = 0; $i < self::ACCESS_CODE_LENGTH; $i++) {
                $code .= self::ACCESS_CODE_ALPHABET[random_int(0, $max)];
            }
        } while (static::where('access_code', $code)->exists());

        return $code;
    }

    /** Foydalanuvchi yozgan ID: katta harf, bo'shliq va "-" olib tashlanadi. */
    public static function normalizeAccessCode(string $input): string
    {
        return strtoupper(preg_replace('/[\s-]+/', '', $input));
    }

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

    public function sessionQuestions()
    {
        return $this->hasMany(ExamSessionQuestion::class)->orderBy('question_order');
    }
}
