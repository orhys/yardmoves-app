<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $track_id
 * @property int $position
 * @property string $reporting_mark
 * @property string $number
 * @property 'A'|'C' $kind
 * @property bool $loaded
 * @property string|null $destination
 * @property 'switching'|'far' $one_end_faces
 */
#[Fillable(['track_id', 'position', 'reporting_mark', 'number', 'kind', 'loaded', 'destination', 'one_end_faces'])]
class Car extends Model
{
    /**
     * An A-car has a cab at its #1 end, which the engineer drives from (in
     * either direction). A C-car has no cab and can only move coupled to an
     * A-car.
     */
    public const KINDS = ['A', 'C'];

    /**
     * Which end of the track a car's #1 end can point to. Every track is
     * worked from the same side, so moving a car never turns it around.
     */
    public const ENDS = ['switching', 'far'];

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'loaded' => 'boolean',
        ];
    }

    /**
     * Whether the car is an A-car, which a cut needs in order to move.
     */
    public function hasCab(): bool
    {
        return $this->kind === 'A';
    }

    /**
     * The car's reporting mark and number, e.g. "BNSF 524871".
     */
    public function label(): string
    {
        return "{$this->reporting_mark} {$this->number}";
    }

    /**
     * @return BelongsTo<Track, $this>
     */
    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }
}
