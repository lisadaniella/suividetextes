<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RoleUserInstitution extends Model
{
    use HasFactory;

    protected $table = 'role_user_institution';

    protected $fillable = [
        'user_id',
        'role_id',
        'institution_id',
        'granted_by',
    ];

    /**
     * Relation avec l'utilisateur
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relation avec le rôle
     */
    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Relation avec l'institution
     */
    public function institution()
    {
        return $this->belongsTo(Institution::class);
    }

    /**
     * Celui qui a assigné le rôle (nullable)
     */
    public function grantedBy()
    {
        return $this->belongsTo(User::class, 'granted_by');
    }
}
