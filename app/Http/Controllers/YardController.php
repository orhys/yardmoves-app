<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Move;
use App\Models\Track;
use Inertia\Inertia;
use Inertia\Response;

class YardController extends Controller
{
    /**
     * Show the yard sheet: every track with its cars, plus the switch list.
     */
    public function index(): Response
    {
        return Inertia::render('yard', [
            'tracks' => Track::query()->with('cars')->orderBy('position')->get(),
            'moves' => Move::query()->with(['car', 'from', 'to'])->orderBy('id')->get(),
            'carKinds' => Car::KINDS,
        ]);
    }
}
