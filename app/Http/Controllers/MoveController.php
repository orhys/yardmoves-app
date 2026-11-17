<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Move;
use App\Models\Track;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class MoveController extends Controller
{
    /**
     * Place a car at a position on a track. Moving it to a different track
     * adds an instruction to the switch list; re-ordering within the same
     * track does not.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'car_id' => ['required', 'integer', 'exists:cars,id'],
            'track_id' => ['required', 'integer', 'exists:tracks,id'],
            'position' => ['required', 'integer', 'min:0'],
        ]);

        $carId = $request->integer('car_id');
        $trackId = $request->integer('track_id');
        $position = $request->integer('position');

        DB::transaction(function () use ($carId, $trackId, $position): void {
            $car = Car::query()->findOrFail($carId);
            $to = Track::query()->findOrFail($trackId);
            $from = $car->track;
            $changingTrack = $from->isNot($to);

            $standing = $to->cars()->whereKeyNot($car->id)->get();

            if ($changingTrack && $standing->count() >= $to->capacity) {
                $this->toast('error', "{$to->name} is full ({$to->capacity} cars).");

                return;
            }

            $fromPosition = $car->position;
            $car->track_id = $to->id;

            $standing->splice(min($position, $standing->count()), 0, [$car]);
            $standing->values()->each(function (Car $standing, int $index): void {
                $standing->position = $index;
                $standing->save();
            });

            if ($changingTrack) {
                $from->closeGaps();

                Move::query()->create([
                    'car_id' => $car->id,
                    'from_track_id' => $from->id,
                    'to_track_id' => $to->id,
                    'from_position' => $fromPosition,
                ]);
            }
        });

        return to_route('home');
    }

    /**
     * Mark an instruction as done, or re-open it.
     */
    public function update(Request $request, Move $move): RedirectResponse
    {
        $data = $request->validate([
            'completed' => ['required', 'boolean'],
        ]);

        $move->update(['completed_at' => $data['completed'] ? now() : null]);

        return to_route('home');
    }

    /**
     * Undo the most recent instruction and put its car back where it was.
     */
    public function destroy(Move $move): RedirectResponse
    {
        DB::transaction(function () use ($move): void {
            $car = $move->car;

            if ($move->id !== Move::query()->max('id') || $car->track_id !== $move->to_track_id) {
                $this->toast('error', 'Only the latest move can be undone.');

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

    private function toast(string $type, string $message): void
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);
    }
}
