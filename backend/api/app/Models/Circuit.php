<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Circuit extends Model
{
    use HasFactory;

    protected $fillable = [
        'nom',
        'type_texte', // loi, decret, ordonnance
        'description',
        'actif',
    ];

    /**
     * Un circuit contient plusieurs étapes
     */
    public function etapes()
    {
        return $this->hasMany(EtapeCircuit::class);
    }

    /**
     * Textes associés au circuit
     */
    public function lois()
    {
        return $this->hasMany(Loi::class);
    }

    public function decrets()
    {
        return $this->hasMany(Decret::class);
    }

    public function ordonnances()
    {
        return $this->hasMany(Ordonnance::class);
    }
}
