<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Move;
use App\Models\Track;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class MoveController extends Controller
{
    /**
     * Move a car to another track and write it on the switch list.
     *
     * Every track is worked from its switching end (the highest position).
     * There's no separate engine: a cut moves under an A-car in it. The car
     * is set on the switching end of the new track, and any cars standing in
     * front of it are recorded so the list can tell the crew to pull them too
     * and shove them back (see Move). A move no A-car can make is refused.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'car_id' => ['required', 'integer', 'exists:cars,id'],
            'track_id' => ['required', 'integer', 'exists:tracks,id'],
        ]);

        $carId = $request->integer('car_id');
        $trackId = $request->integer('track_id');

        DB::transaction(function () use ($carId, $trackId): void {
            // Lock the car and the track it's going to so two people dropping
            // onto the last free spot can't both get it.
            $car = Car::query()->lockForUpdate()->findOrFail($carId);
            $to = Track::query()->lockForUpdate()->findOrFail($trackId);
            $from = $car->track;

            // Re-ordering a track takes moves of its own, so a drop back on
            // the same track does nothing.
            if ($from->is($to)) {
                return;
            }

            $standing = $to->cars()->count();

            if ($standing >= $to->capacity) {
                $this->toast('error', "{$to->name} is full ({$to->capacity} cars).");

                return;
            }

            $inFront = $from->cars()
                ->where('position', '>', $car->position)
                ->reorder('position', 'desc')
                ->get();

            if ($reason = $this->whyCantMove($car, $from, $inFront)) {
                $this->toast('error', $reason);

                return;
            }

            $blockers = $inFront->map(fn (Car $blocker): string => $blocker->label())->all();

            $fromPosition = $car->position;
            $car->update(['track_id' => $to->id, 'position' => $standing]);
            $from->closeGaps();

            Move::query()->create([
                'car_id' => $car->id,
                'from_track_id' => $from->id,
                'to_track_id' => $to->id,
                'from_position' => $fromPosition,
                'blockers' => $blockers,
            ]);
        });

        return to_route('home');
    }

    /**
     * Mark moves done, or re-open them. The switch list ticks off a group of
     * moves whose lines were combined all at once.
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'distinct', 'exists:moves,id'],
            'completed' => ['required', 'boolean'],
        ]);

        Move::query()
            ->whereKey($data['ids'])
            ->update(['completed_at' => $data['completed'] ? now() : null]);

        return to_route('home');
    }

    /**
     * Undo the most recent instruction and put its car back where it was.
     */
    public function destroy(Move $move): RedirectResponse
    {
        DB::transaction(function () use ($move): void {
            $car = $move->car;

            if ($move->id !== Move::query()->max('id')) {
                $this->toast('error', 'Only the latest move can be undone.');

                return;
            }

            if ($move->completed_at !== null) {
                $this->toast('error', 'This move is marked done. Untick it before undoing it.');

                return;
            }

            // A later move of the same car may have been cleared from the
            // list, leaving this one looking like the latest.
            if ($car->track_id !== $move->to_track_id) {
                $this->toast('error', "{$car->label()} has been moved since, so this move can't be undone.");

                return;
            }

            $back = $move->from;
            $standing = $back->cars()->get();
            $standing->splice(min($move->from_position, $standing->count()), 0, [$car]);

            $car->track_id = $back->id;
            $standing->values()->each(function (Car $standing, int $index): void {
                $standing->position = $index;
                $standing->save();
            });

            $move->to->closeGaps();
            $move->delete();

            // Keep the break in the switch list if a car was added or released
            // after this move.
            if ($move->yard_changed_after) {
                Move::markYardChanged();
            }
        });

        return to_route('home');
    }

    /**
     * Remove every completed instruction from the switch list.
     */
    public function clear(): RedirectResponse
    {
        Move::query()->whereNotNull('completed_at')->delete();

        return to_route('home');
    }

    /**
     * A cut only moves with an A-car in it, since the engineer drives from an
     * A-car's cab. A car at the switching end must be an A-car itself. A buried
     * car is pulled with the cars in front of it, which then go back on their
     * own, so they need an A-car among them. Mirrored by whyCantMove() in
     * resources/js/lib/yard.ts.
     *
     * @param  Collection<int, Car>  $inFront
     */
    private function whyCantMove(Car $car, Track $from, Collection $inFront): ?string
    {
        if ($inFront->isEmpty()) {
            return $car->hasCab()
                ? null
                : "{$car->label()} is a C-car with no A-car coupled to it. Put an A-car on the end of {$from->name} first.";
        }

        return $inFront->contains(fn (Car $blocker): bool => $blocker->hasCab())
            ? null
            : "There's no A-car among the cars in front of {$car->label()} to put them back on {$from->name}. Put an A-car on the end of {$from->name} first.";
    }

    private function toast(string $type, string $message): void
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);
    }
}
