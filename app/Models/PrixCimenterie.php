<?php

namespace App\Models;

use App\Models\Concerns\AppartientAuCommercial;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Prix d'un sac à la cimenterie pour un type de ciment, valable à partir de sa date d'application
 * (jusqu'au prix suivant du même type).
 */
class PrixCimenterie extends Model
{
    use AppartientAuCommercial, HasFactory;

    protected $table = 'prix_cimenterie';

    public const TYPES = ['32' => 'CPJ 32.5', '42' => 'CPJ 42.5'];

    protected $fillable = [
        'type',
        'prix',
        'date_application',
    ];

    protected function casts(): array
    {
        return [
            'prix' => 'float',
            'date_application' => 'date',
        ];
    }

    /**
     * Prix en vigueur à une date pour un type ; null si aucun prix n'a encore été saisi pour cette date.
     */
    public static function applicable(string $type, $date): ?float
    {
        $date = Carbon::parse($date ?? today())->toDateString();

        $prix = self::where('type', $type)
            ->whereDate('date_application', '<=', $date)
            ->orderByDesc('date_application')
            ->value('prix');

        return $prix === null ? null : (float) $prix;
    }

    public function getLibelleTypeAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
