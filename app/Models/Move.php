<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One line on the switch list: take a car from one track to another.
 *
 * @property int $id
 * @property int $car_id
 * @property int $from_track_id
 * @property int $to_track_id
 * @property int $from_position
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['car_id', 'from_track_id', 'to_track_id', 'from_position', 'completed_at'])]
class Move extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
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
