<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Decret extends Model
{
    use HasFactory;

    protected $fillable = [
        'numero_decret',
        'objet',
        'contenu',
        'date_signature',
        'date_publication',
        'institution_id',
        'circuit_id',
        'etat',
        'type_decret',
    ];

    /**
     * Institution initiatrice
     */
    public function institution()
    {
        return $this->belongsTo(Institution::class);
    }

    /**
     * Circuit associé au décret
     */
    public function circuit()
    {
        return $this->belongsTo(Circuit::class);
    }

    /**
     * Documents liés au décret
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
