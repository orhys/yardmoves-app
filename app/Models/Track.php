<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $kind
 * @property int $capacity
 * @property int $position
 */
#[Fillable(['name', 'kind', 'capacity', 'position'])]
class Track extends Model
{
    public $timestamps = false;

    /**
     * The cars standing on this track, in order.
     *
     * @return HasMany<Car, $this>
     */
    public function cars(): HasMany
    {
        return $this->hasMany(Car::class)->orderBy('position');
    }

    /**
     * Renumber the cars on this track so their positions are contiguous.
     */
    public function closeGaps(): void
    {
        $this->cars()->get()->values()->each(
            fn (Car $car, int $index) => $car->update(['position' => $index]),
        );
    }
}
