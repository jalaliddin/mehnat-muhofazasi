<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    public const STATUSES = ['new', 'contacted', 'closed'];

    protected $fillable = [
        'organization_name', 'contact_name', 'phone', 'email', 'trainees_count',
        'message', 'locale', 'status', 'note', 'ip',
    ];

    protected $hidden = ['ip'];

    protected $casts = ['trainees_count' => 'integer'];
}
