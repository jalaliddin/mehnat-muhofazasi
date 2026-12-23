<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ExamSession extends Model
{
    protected $fillable = [
        'periodic_exam_id', 'employee_id', 'retake_of_result_id', 'token', 'status', 'duration_minutes',
        'access_code', 'started_at', 'finished_at', 'total_points', 'earned_points',
        'score_percent', 'exam_result_id', 'proctoring', 'start_ip', 'start_user_agent', 'device_id',
    ];

    // Faqat unique indeks uchun (asosiy havolada 1, qayta topshirishda NULL).
    protected $hidden = ['primary_slot'];

    public const ACCESS_CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public const ACCESS_CODE_LENGTH = 8;

    /**
     * Test tugagandan keyingi oyna (soniya): nazorat hodisalari yana qabul qilinadi va
     * sessiya "expired" qilinmaydi (kechikkan topshirish baholanadi).
     */
    public const EVENT_GRACE_SECONDS = 120;

    protected static function booted(): void
    {
        static::creating(function (self $session) {
            $session->access_code ??= self::newAccessCode();
        });

        static::deleting(function (self $session) {
            Storage::disk('local')->deleteDirectory("proctoring/{$session->id}");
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

    public function events(): HasMany
    {
        return $this->hasMany(ExamSessionEvent::class)->orderBy('occurred_at');
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(ExamSessionSnapshot::class);
    }

    /** Amaldagi nazorat darajasi: sessiyada yozilgan, bo'lmasa imtihon turidan. */
    public function effectiveProctoring(): string
    {
        return $this->proctoring ?? $this->periodicExam?->examType?->proctoring ?? 'none';
    }

    public function getEffectiveProctoringAttribute(): string
    {
        return $this->effectiveProctoring();
    }

    public function logEvent(string $type, array $meta = []): ExamSessionEvent
    {
        return $this->events()->create([
            'type'        => $type,
            'occurred_at' => now(),
            'meta'        => $meta ?: null,
        ]);
    }

    /**
     * Qolgan vaqt server soatidan — mijoz taymeri shundan hisoblanadi (kompyuter soati noto'g'ri bo'lsa ham).
     */
    public function remainingSeconds(): int
    {
        if (! $this->started_at) {
            return 0;
        }

        $deadline = $this->started_at->copy()->addMinutes($this->duration_minutes);

        return max(0, $deadline->getTimestamp() - now()->getTimestamp());
    }

    public function isRunning(): bool
    {
        return $this->status === 'in_progress' && $this->remainingSeconds() > 0;
    }

    /**
     * Hodisalar test davomida va undan keyingi qisqa oynada qabul qilinadi: oxirgi epizodlar
     * topshirish yoki vaqt tugashi paytida yopiladi. Oyna topshirilgan testda finished_at dan,
     * boshqalarda muddatdan sanaladi.
     */
    public function acceptsEvents(): bool
    {
        if ($this->status === 'pending' || ! $this->started_at) {
            return false;
        }

        $end = $this->status === 'completed'
            ? $this->finished_at
            : $this->started_at->copy()->addMinutes($this->duration_minutes);

        return $end !== null && now()->lessThanOrEqualTo($end->copy()->addSeconds(self::EVENT_GRACE_SECONDS));
    }
}
