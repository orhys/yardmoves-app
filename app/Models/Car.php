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
 * @property string $kind
 * @property bool $loaded
 * @property string|null $destination
 */
#[Fillable(['track_id', 'position', 'reporting_mark', 'number', 'kind', 'loaded', 'destination'])]
class Car extends Model
{
    public const KINDS = ['box', 'tank', 'hopper', 'gondola', 'flat', 'autorack', 'reefer'];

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
     * @return BelongsTo<Track, $this>
     */
    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }
}
