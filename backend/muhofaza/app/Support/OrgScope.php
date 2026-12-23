<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * Tashkilot doirasi — kim qaysi tashkilot ma'lumotini ko'radi va o'zgartiradi. Yagona qoida:
 *  - admin — hamma tashkilot;
 *  - operator yoki auditor + organization_id — faqat o'sha tashkilot;
 *  - auditor tashkilotsiz — hamma (faqat Monitoring, DenyAuditor qolganini yopadi);
 *  - registrar + organization_id — faqat o'sha tashkilot;
 *  - operator yoki registrar tashkilotsiz — hech narsa (fail-closed).
 */
class OrgScope
{
    /** Hech qaysi tashkilotga mos kelmaydigan ID (tashkilotsiz operator uchun). */
    private const NOTHING = 0;

    /**
     * @return int|null null — cheklovsiz; aks holda ruxsat etilgan yagona tashkilot ID si
     */
    public static function orgId(User $user): ?int
    {
        if ($user->role === 'admin') {
            return null;
        }

        if ($user->organization_id) {
            return (int) $user->organization_id;
        }

        return $user->role === 'auditor' ? null : self::NOTHING;
    }

    public static function apply(Builder $query, User $user, string $column = 'organization_id'): Builder
    {
        $orgId = self::orgId($user);

        return $orgId === null ? $query : $query->where($column, $orgId);
    }

    public static function applyVia(Builder $query, User $user, string $relation): Builder
    {
        $orgId = self::orgId($user);

        return $orgId === null ? $query : $query->whereHas($relation, fn ($q) => $q->where('organization_id', $orgId));
    }

    public static function authorize(User $user, ?int $organizationId): void
    {
        $orgId = self::orgId($user);

        if ($orgId !== null && $orgId !== (int) $organizationId) {
            abort(403);
        }
    }

    /**
     * Yaratishda yozuv qaysi tashkilotga tegishli bo'lishini aniqlaydi.
     * Admin tashkilotni tanlashi shart; operator har doim o'z tashkilotiga yozadi (boshqasini so'rasa — 403).
     */
    public static function resolveForCreate(User $user, ?int $requested): int
    {
        $orgId = self::orgId($user);

        if ($orgId === null) {
            if (! $requested) {
                throw ValidationException::withMessages(['organization_id' => ['Tashkilotni tanlang']]);
            }

            return (int) $requested;
        }

        if ($orgId === self::NOTHING || ($requested && (int) $requested !== $orgId)) {
            abort(403);
        }

        return $orgId;
    }

    public static function assertSameOrganization(string $field, ?int $actualOrgId, int $expectedOrgId, string $message): void
    {
        if ((int) $actualOrgId !== $expectedOrgId) {
            throw ValidationException::withMessages([$field => [$message]]);
        }
    }

    /**
     * Yozuvning tashkiloti yaratilgandan keyin o'zgarmaydi: aks holda unga bog'liq yozuvlar
     * (xodimlar, natijalar, sertifikatlar) ikki tashkilot orasida qolib, boshqa tashkilot
     * ularni ko'rishi yoki o'chirib yuborishi mumkin bo'lardi. O'sha tashkilotni qayta yuborish mumkin.
     */
    public static function assertUnchanged(?int $requestedOrgId, int $currentOrgId): void
    {
        if ($requestedOrgId !== null && $requestedOrgId !== $currentOrgId) {
            throw ValidationException::withMessages(['organization_id' => ["Tashkilotni o'zgartirib bo'lmaydi"]]);
        }
    }
}
