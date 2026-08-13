<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EtapeCircuit extends Model
{
    use HasFactory;

    protected $table = 'etapes_circuits';

    protected $fillable = [
        'circuit_id',
        'ordre',
        'nom',
        'description',
        'institution_id',
        'institution_source',
        'obligatoire',
        'peut_retourner',
    ];

    /**
     * Étape appartenant à un circuit
     */
    public function circuit()
    {
        return $this->belongsTo(Circuit::class);
    }

    /**
     * Historique des interventions sur cette étape
     */
    public function historiques()
    {
        return $this->hasMany(HistoriqueEtapeTexte::class);
    }
}
