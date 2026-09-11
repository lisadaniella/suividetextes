<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    use HasFactory;

    protected $fillable = [
        'text_type',
        'text_id',
        'text_step_id',
        'categorie',
        'name',
        'file_path',
        'file_type',
        'is_signed',
        'signed_at',
        'uploaded_by',
    ];

    protected $casts = [
        'is_signed' => 'boolean',
        'signed_at' => 'datetime',
    ];

    public function text()
    {
        return $this->morphTo(null, 'text_type', 'text_id');
    }

    public function step()
    {
        return $this->belongsTo(EtapeCircuit::class, 'text_step_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
