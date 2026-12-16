<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CertificateSetting extends Model
{
    public const FIELDS = [
        'institution_name', 'commission_chair_name', 'director_name', 'inspector_name', 'city',
    ];

    protected $fillable = ['organization_id', ...self::FIELDS];

    protected $casts = ['organization_id' => 'integer'];

    /** Tashkilotning sozlamasi; hali yo'q bo'lsa bo'sh yozuv yaratiladi (barcha maydonlari bilan qaytadi). */
    public static function forOrganization(int $orgId): self
    {
        $settings = static::firstOrCreate(['organization_id' => $orgId]);

        return $settings->wasRecentlyCreated ? $settings->refresh() : $settings;
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
