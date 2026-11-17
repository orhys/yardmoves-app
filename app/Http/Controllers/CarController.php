<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Track;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        ]);

        $track = Track::query()->findOrFail($request->integer('track_id'));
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

        return to_route('home');
    }

    /**
     * Release a car from the yard, along with its switch-list entries.
     */
    public function destroy(Car $car): RedirectResponse
    {
        $track = $car->track;

        $car->delete();
        $track->closeGaps();

        return to_route('home');
    }
}
