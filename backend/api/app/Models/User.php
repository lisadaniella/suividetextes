<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Champs autorisés en écriture
     */
    protected $fillable = [
        'nom',
        'prenom',
        'email',
        'password',
        'institution_id',
        'role_id',
        'is_supra_admin',
        'last_login_at',
        'last_login_ip',
    ];

    /**
     * Champs cachés (sécurité)
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Casts automatiques
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_supra_admin' => 'boolean',
        'last_login_at' => 'datetime',
    ];

    /**
     * Un utilisateur appartient à une institution
     */
    public function institution()
    {
        return $this->belongsTo(Institution::class);
    }

    /**
     * Un utilisateur a un rôle
     */
    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Un utilisateur reçoit des notifications
     */
    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Un utilisateur peut être supra-admin d'une institution
     */
    public function supraAdminOf()
    {
        return $this->hasOne(InstitutionSupraAdmin::class);
    }

    /**
     * Les rôles attribués à cet utilisateur dans les institutions
     */
    public function roleAssignments()
    {
        return $this->hasMany(RoleUserInstitution::class);
    }
}
