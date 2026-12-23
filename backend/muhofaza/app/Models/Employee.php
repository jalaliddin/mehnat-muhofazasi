<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Employee extends Model
{
    protected $fillable = [
        'organization_id', 'department_id', 'client_organization_id', 'position_id',
        'full_name', 'personnel_number', 'phone', 'hire_date', 'is_active', 'photo_path',
    ];

    protected $casts = [
        'hire_date' => 'date',
        'is_active'  => 'boolean',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Employee $employee) {
            if ($employee->photo_path) {
                Storage::disk('local')->delete($employee->photo_path);
            }
        });
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function clientOrganization()
    {
        return $this->belongsTo(ClientOrganization::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function position()
    {
        return $this->belongsTo(Position::class);
    }

    public function examResults()
    {
        return $this->hasMany(ExamResult::class);
    }
}
