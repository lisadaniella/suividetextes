<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Institution extends Model
{
    use HasFactory;

    protected $fillable = [
        'nom',
        'sigle',
    ];

    /**
     * Une institution possède plusieurs utilisateurs
     */
    public function users()
    {
        return $this->hasMany(User::class);
    }

    /**
     * Une institution peut initier plusieurs lois
     */
    public function lois()
    {
        return $this->hasMany(Loi::class);
    }

    /**
     * Une institution peut initier plusieurs décrets
     */
    public function decrets()
    {
        return $this->hasMany(Decret::class);
    }

    
    //  * Une institution peut initier plusieurs ordonnances
     
    public function ordonnances()
    {
        return $this->hasMany(Ordonnance::class);
    }

    
    //  * Une institution reçoit des notifications
     
    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Une institution a un seul supra-admin
     */
    public function supraAdmin()
    {
        return $this->hasOne(InstitutionSupraAdmin::class);
    }

    /**
     * Les assignations de rôles dans cette institution
     */
    public function roleAssignments()
    {
        return $this->hasMany(RoleUserInstitution::class);
    }

    /**
     * Code d'accès sécurisé (hashé) de l'institution
     */
    public function accessCode()
    {
        return $this->hasOne(InstitutionAccessCode::class);
    }
}