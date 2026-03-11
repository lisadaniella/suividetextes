<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use \Illuminate\Database\Eloquent\Factories\HasFactory;

class HistoriqueEtapeTexte extends Model

{
    use HasFactory;

    protected $table = 'historiques_etapes_textes';

    protected $fillable = [
        'texte_type',
        'texte_id',
        'etape_circuit_id',
        'statut',
        'commentaire',
        'user_id',
    ];

    public function text()
    {
        return $this->morphTo(null, 'texte_type', 'texte_id');
    }

    public function step()
    {
        return $this->belongsTo(EtapeCircuit::class, 'etape_circuit_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

