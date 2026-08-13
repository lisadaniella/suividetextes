<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Loi extends Model
{
    use HasFactory;

    protected $fillable = [
        'numero_loi',
        'titre',
        'contenu',
        'date_publication',
        'institution_id',
        'ministere_concerne_id',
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
     * Ministère concerné par le sujet de la proposition de loi (étape "Examen — Ministère concerné")
     */
    public function ministereConcerne()
    {
        return $this->belongsTo(Institution::class, 'ministere_concerne_id');
    }

    /**
     * Circuit associé à la loi
     */
    public function circuit()
    {
        return $this->belongsTo(Circuit::class);
    }

    /**
     * Documents liés à la loi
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
    public function interventions()
{
    return $this->morphMany(Intervention::class, 'text', 'text_type', 'text_id');
}

}

