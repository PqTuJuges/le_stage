<?php

namespace App\Models;

use App\Enums\Location;
use Database\Factories\JournalEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $worked_on
 * @property Location $location
 * @property string $hours
 */

#[Fillable(['internship_id', 'worked_on', 'hours', 'location', 'tasks'])]
class JournalEntry extends Model
{
    /** @use HasFactory<JournalEntryFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'worked_on' => 'date',
            'hours' => 'decimal:2',
            'location' => Location::class,
        ];
    }

    /**
     * @return BelongsTo<Internship, $this>
     */
    public function internship(): BelongsTo
    {
        return $this->belongsTo(Internship::class);
    }

    /**
     * Représentation envoyée au front (dates en AAAA-MM-JJ, heures en nombre).
     *
     * @return array<string, mixed>
     */
    public function toRow(): array
    {
        return [
            'id' => $this->id,
            'workedOn' => $this->worked_on->toDateString(),
            'hours' => (float) $this->hours,
            'location' => $this->location->value,
            'locationLabel' => $this->location->label(),
            'tasks' => $this->tasks,
        ];
    }
}
