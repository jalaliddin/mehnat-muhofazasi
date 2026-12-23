<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** O'quvchi kelgan tashkilot — platformadagi tashkilotning o'z ro'yxati. */
class ClientOrganization extends Model
{
    protected $fillable = ['organization_id', 'name', 'inn', 'phone'];

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }
}
