<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use App\Support\OrgScope;

class Certificate extends Model
{
    protected $fillable = [
        'organization_id', 'exam_result_id', 'employee_id', 'periodic_exam_id',
        'year', 'sequence', 'number', 'registration_number', 'public_code', 'short_code', 'data',
        'generated_path', 'signed_path', 'signed_at', 'signed_by', 'kind',
    ];

    protected $casts = [
        'data'      => 'array',
        'signed_at' => 'datetime',
    ];

    protected $appends = ['status'];

    protected static function booted(): void
    {
        static::deleting(function (Certificate $certificate) {
            $paths = array_filter([$certificate->generated_path, $certificate->signed_path]);

            if ($paths) {
                Storage::disk('local')->delete($paths);
            }
        });
    }

    public function getStatusAttribute(): string
    {
        return $this->signed_path ? 'signed' : 'pending_signature';
    }

    /**
     * Fayl nomi uchun xavfsiz raqam (yo'q bo'lsa — ID).
     */
    public function fileLabel(): string
    {
        return $this->number ? preg_replace('/[^A-Za-z0-9._-]/', '-', $this->number) : (string) $this->id;
    }

    public function registrationLabel(): string
    {
        return str_pad((string) $this->registration_number, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Operator faqat o'z tashkiloti imtihonlariga tegishli sertifikatlarni ko'radi.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        OrgScope::applyVia($query, $user, 'periodicExam');

        return $query;
    }

    /**
     * O'quvchining test sahifasi uchun qisqa ma'lumot.
     */
    public function publicSummary(): array
    {
        return [
            'kind'        => $this->kind,
            'number'      => $this->number,
            'status'      => $this->status,
            'public_code' => $this->public_code,
        ];
    }

    public function examResult()
    {
        return $this->belongsTo(ExamResult::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function periodicExam()
    {
        return $this->belongsTo(PeriodicExam::class);
    }

    public function signer()
    {
        return $this->belongsTo(User::class, 'signed_by');
    }

    public function smsMessages()
    {
        return $this->hasMany(SmsMessage::class);
    }

    public function latestSms()
    {
        return $this->hasOne(SmsMessage::class)->latestOfMany();
    }
}
