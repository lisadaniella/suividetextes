<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Intervention extends Model
{
    use HasFactory;

    protected $fillable = [
        'text_type',
        'text_id',
        'institutions_id',
        'etapes_circuits_id',
        'intervention_type',
        'status',
        'comment',
        'user_id',
    ];

    // Institution intervenante
    public function institution()
    {
        return $this->belongsTo(Institution::class, 'institutions_id');
    }

    // Étape concernée
    public function step()
    {
        return $this->belongsTo(EtapeCircuit::class, 'etapes_circuits_id');
    }

    // Auteur de l’intervention
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Texte juridique (polymorphique)
    public function text()
    {
        return $this->morphTo(null, 'text_type', 'text_id');
    }
}
