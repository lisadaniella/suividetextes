<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Loi extends Model
{
    use HasFactory;

    protected $fillable = [
        'numero_loi',
        'numero_article',
        'chapitre',
        'titre',
        'contenu',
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

