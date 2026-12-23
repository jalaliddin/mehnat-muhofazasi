<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Yuborilgan (yoki yuborilmagan) SMS jurnali.
 * status: pending, queued, sent, delivered, undelivered, failed, skipped.
 */
class SmsMessage extends Model
{
    /** Bu holatlardan keyin SMS holati o'zgarmaydi. */
    public const FINAL = ['delivered', 'undelivered', 'failed', 'skipped'];

    protected $fillable = [
        'organization_id', 'certificate_id', 'phone', 'text', 'status', 'error',
        'provider_id', 'idempotency_key', 'parts', 'sent_by', 'sent_at', 'delivered_at',
    ];

    protected $casts = [
        'parts'        => 'integer',
        'sent_at'      => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public function certificate()
    {
        return $this->belongsTo(Certificate::class);
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }
}
