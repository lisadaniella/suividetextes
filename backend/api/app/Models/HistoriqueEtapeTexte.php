<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use \Illuminate\Database\Eloquent\Factories\HasFactory;

class HistoriqueEtapeTexte extends Model

{
    use HasFactory;

    protected $fillable = [
        'text_type',
        'text_id',
        'action',
        'text_step_id',
        'ministry_id',
        'user_id',
        'details',
    ];

    public function text()
    {
        return $this->morphTo(null, 'text_type', 'text_id');
    }

    public function step()
    {
        return $this->belongsTo(TextStep::class);
    }

    public function ministry()
    {
        return $this->belongsTo(Ministry::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

