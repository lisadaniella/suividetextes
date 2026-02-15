<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ordonnance extends Model
{
    use HasFactory;

    protected $fillable = [
        'numero_ordonnance',
        'objet',
        'contenu',
        'date_signature',
        'date_publication',
        'institution_id',
        'circuit_id',
        'etat',
    ];

    /**
     * Institution initiatrice
     */
    public function institution()
    {
        return $this->belongsTo(Institution::class);
    }

    /**
     * Circuit associé à l’ordonnance
     */
    public function circuit()
    {
        return $this->belongsTo(Circuit::class);
    }

    /**
     * Documents liés à l’ordonnance
     */
    public function documents()
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /**
     * Historique des étapes
     */
    public function historiques()
    {
        return $this->morphMany(HistoriqueEtapeTexte::class, 'textable');
    }
}
