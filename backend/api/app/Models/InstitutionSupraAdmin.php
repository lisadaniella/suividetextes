<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InstitutionSupraAdmin extends Model
{
    use HasFactory;

    protected $table = 'institution_supra_admins';

    protected $fillable = [
        'institution_id',
        'user_id',
        'promoted_by',
    ];

    /**
     * Le supra-admin appartient à une institution
     */
    public function institution()
    {
        return $this->belongsTo(Institution::class);
    }

    /**
     * Le supra-admin est un utilisateur
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Celui qui a promu (nullable)
     */
    public function promotedBy()
    {
        return $this->belongsTo(User::class, 'promoted_by');
    }
}
