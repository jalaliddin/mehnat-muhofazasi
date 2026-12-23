<?php

namespace App\Services;

/**
 * smsxabarnoma.uz ga yuborish natijasi. `status` — bizning holat nomi (SmsMessage).
 */
final class SmsResult
{
    public function __construct(
        public bool $ok,
        public ?string $providerId = null,
        public ?string $status = null,
        public ?int $parts = null,
        public ?string $error = null,
    ) {
    }

    public static function failed(string $error): self
    {
        return new self(false, status: 'failed', error: $error);
    }
}
