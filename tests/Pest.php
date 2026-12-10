<?php

use App\Models\Car;
use App\Models\Move;
use App\Models\Track;
use App\Support\SwitchList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * A yard track, added after the existing ones.
 */
function track(string $name, int $capacity = 4): Track
{
    return Track::query()->create([
        'name' => $name,
        'kind' => 'Class',
        'capacity' => $capacity,
        'position' => Track::query()->count(),
    ]);
}

/**
 * A loaded BNSF car, set on the switching end of the track. An A-car unless
 * told otherwise, so it can move on its own.
 *
 * @param  'A'|'C'  $kind
 */
function car(Track $track, string $number, string $kind = 'A'): Car
{
    return Car::query()->create([
        'track_id' => $track->id,
        'position' => $track->cars()->count(),
        'reporting_mark' => 'BNSF',
        'number' => $number,
        'kind' => $kind,
        'loaded' => true,
    ]);
}

/**
 * The numbers of the cars on a track, deepest first (switching end last).
 *
 * @return list<string>
 */
function standing(Track $track): array
{
    return $track->cars()->pluck('number')->all();
}

/**
 * Ask for a car to be moved to another track, as a drag on the yard sheet does.
 */
function moveCar(Car $car, Track $to): void
{
    test()->post(route('moves.store'), ['car_id' => $car->id, 'track_id' => $to->id])
        ->assertRedirect(route('home'));
}

/**
 * @return list<array{moves: list<int>, cars: list<array{label: string, loaded: bool}>, completed: bool, lines: list<array{instruction: string, cars: list<string>}>}>
 */
function switchList(): array
{
    return SwitchList::compile(Move::query()->with(['car', 'from', 'to'])->orderBy('id')->get());
}

/**
 * Each group's lines, written the way the crew reads them.
 *
 * @return list<list<string>>
 */
function switchLines(): array
{
    return array_map(
        fn (array $group): array => array_map(
            fn (array $line): string => trim($line['instruction'].'  '.implode(', ', $line['cars'])),
            $group['lines'],
        ),
        switchList(),
    );
}
