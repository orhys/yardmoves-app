<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One entry on the switch list: take a car from one track to another.
 *
 * Every track is worked from its switching end (the highest position), so a
 * buried car is reached by pulling it together with every car in front of
 * it, setting it on the new track, then shoving the others back. The cut is
 * driven from an A-car's cab, so the cars going back need an A-car with them:
 *
 *     P3 off 7    the car and the 2 blockers in front of it
 *     1 on 5      the car
 *     2 on 7      the blockers, back in their original order
 *
 * @property int $id
 * @property int $car_id
 * @property int $from_track_id
 * @property int $to_track_id
 * @property int $from_position
 * @property list<string>|null $blockers
 * @property bool $yard_changed_after
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['car_id', 'from_track_id', 'to_track_id', 'from_position', 'blockers', 'yard_changed_after', 'completed_at'])]
class Move extends Model
{
    /**
     * Note that a car was added to or released from the yard, so the switch
     * list won't combine the moves made before it with those made after.
     */
    public static function markYardChanged(): void
    {
        static::query()->latest('id')->first()?->update(['yard_changed_after' => true]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'blockers' => 'array',
            'yard_changed_after' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Car, $this>
     */
    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    /**
     * @return BelongsTo<Track, $this>
     */
    public function from(): BelongsTo
    {
        return $this->belongsTo(Track::class, 'from_track_id');
    }

    /**
     * @return BelongsTo<Track, $this>
     */
    public function to(): BelongsTo
    {
        return $this->belongsTo(Track::class, 'to_track_id');
    }
}
