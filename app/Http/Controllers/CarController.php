<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Move;
use App\Models\Track;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CarController extends Controller
{
    /**
     * Add a car to the end of a track.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'track_id' => ['required', 'integer', 'exists:tracks,id'],
            'reporting_mark' => ['required', 'string', 'alpha', 'max:4'],
            'number' => ['required', 'digits_between:1,6'],
            'kind' => ['required', Rule::in(Car::KINDS)],
            'loaded' => ['required', 'boolean'],
            'destination' => ['nullable', 'string', 'max:12'],
            'one_end_faces' => ['required', Rule::in(Car::ENDS)],
        ]);

        DB::transaction(function () use ($request, $data): void {
            // Locked so two cars added at once can't overfill the track.
            $track = Track::query()->lockForUpdate()->findOrFail($request->integer('track_id'));
            $count = $track->cars()->count();

            if ($count >= $track->capacity) {
                throw ValidationException::withMessages([
                    'track_id' => "{$track->name} is full ({$track->capacity} cars).",
                ]);
            }

            Car::query()->create([
                ...$data,
                'reporting_mark' => strtoupper($data['reporting_mark']),
                'destination' => filled($data['destination'] ?? null) ? strtoupper($data['destination']) : null,
                'position' => $count,
            ]);

            Move::markYardChanged();
        });

        return to_route('home');
    }

    /**
     * Correct a car's details: whether it's an A-car or a C-car, which way its
     * #1 end faces, its load and destination. Not a move, so the switch list
     * is left alone.
     */
    public function update(Request $request, Car $car): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['sometimes', Rule::in(Car::KINDS)],
            'one_end_faces' => ['sometimes', Rule::in(Car::ENDS)],
            'loaded' => ['sometimes', 'boolean'],
            'destination' => ['sometimes', 'nullable', 'string', 'max:12'],
        ]);

        if (array_key_exists('destination', $data)) {
            $data['destination'] = filled($data['destination']) ? strtoupper($data['destination']) : null;
        }

        $car->update($data);

        return to_route('home');
    }

    /**
     * Release a car from the yard, along with its switch-list entries.
     */
    public function destroy(Car $car): RedirectResponse
    {
        $track = $car->track;

        DB::transaction(function () use ($car, $track): void {
            $car->delete();
            $track->closeGaps();

            Move::markYardChanged();
        });

        return to_route('home');
    }
}
