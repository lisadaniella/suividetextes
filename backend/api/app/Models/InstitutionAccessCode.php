<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InstitutionAccessCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'institution_id',
        'code_hash',
        'is_active',
        'last_rotated_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_rotated_at' => 'datetime',
    ];

    public function institution()
    {
        return $this->belongsTo(Institution::class);
    }
}
