<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamType extends Model
{
    protected $fillable = [
        'organization_id', 'name', 'description', 'frequency_months', 'exam_month', 'exam_month_note',
        'duration_minutes', 'passing_score', 'program_name', 'proctoring',
    ];

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function periodicExams()
    {
        return $this->hasMany(PeriodicExam::class);
    }

    public function questionBanks()
    {
        return $this->belongsToMany(QuestionBank::class, 'exam_type_question_bank')
            ->withPivot('question_count')
            ->withTimestamps();
    }

    /**
     * Testdagi jami savollar soni — tarkibdagi question_count yig'indisi.
     */
    public function questionTotal(): int
    {
        if ($this->relationLoaded('questionBanks')) {
            return (int) $this->questionBanks->sum('pivot.question_count');
        }

        return (int) $this->questionBanks()->sum('exam_type_question_bank.question_count');
    }

    /**
     * Test yaratishdan oldin: tarkib belgilangan va har bir bazada savollar yetarli. Aks holda 422.
     */
    public function ensureTestComposition(): void
    {
        $banks = $this->questionBanks()->withCount('questions')->get();

        if ($banks->isEmpty()) {
            abort(422, 'Bu imtihon turi uchun test tarkibi belgilanmagan. Imtihon turlari sahifasida "Test tarkibi"ni to\'ldiring.');
        }

        foreach ($banks as $bank) {
            if ($bank->questions_count < $bank->pivot->question_count) {
                abort(422, "«{$bank->name}» bazasida savollar yetarli emas: {$bank->questions_count} ta bor, {$bank->pivot->question_count} ta kerak.");
            }
        }
    }
}
