<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Move;
use App\Models\Track;
use App\Support\SwitchList;
use Inertia\Inertia;
use Inertia\Response;

class YardController extends Controller
{
    /**
     * Show the yard sheet: every track with its cars, the moves made, and
     * the switch list the crew works from.
     */
    public function index(): Response
    {
        $moves = Move::query()->with(['car', 'from', 'to'])->orderBy('id')->get();

        return Inertia::render('yard', [
            'tracks' => Track::query()->with('cars')->orderBy('position')->get(),
            'moves' => $moves,
            'switchList' => SwitchList::compile($moves),
            'carKinds' => Car::KINDS,
        ]);
    }
}
