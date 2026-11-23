<?php

namespace App\Models;

use App\Models\Concerns\AppartientAuCommercial;
use Illuminate\Database\Eloquent\Model;

class Cloture extends Model
{
    use AppartientAuCommercial;

    public const CLOTUREE = 'cloturee';

    public const ROUVERTE = 'rouverte';

    protected $fillable = [
        'periode_id',
        'statut',
        'cloturee_le',
        'rouverte_le',
    ];

    protected function casts(): array
    {
        return [
            'cloturee_le' => 'datetime',
            'rouverte_le' => 'datetime',
        ];
    }

    public function periode()
    {
        return $this->belongsTo(Periode::class);
    }
}
