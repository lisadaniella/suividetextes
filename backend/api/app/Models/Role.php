<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasFactory;

    protected $fillable = [
        'nom',
        'description',
    ];

    /**
     * Un rôle peut être attribué à plusieurs utilisateurs
     */
    public function users()
    {
        return $this->hasMany(User::class);
    }
}
