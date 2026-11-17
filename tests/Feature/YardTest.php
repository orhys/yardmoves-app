<?php

use App\Models\Car;
use App\Models\Move;
use App\Models\Track;
use Inertia\Testing\AssertableInertia;

function track(string $name, int $capacity = 4): Track
{
    return Track::query()->create([
        'name' => $name,
        'kind' => 'Class',
        'capacity' => $capacity,
        'position' => Track::query()->count(),
    ]);
}

function car(Track $track, string $number): Car
{
    return Car::query()->create([
        'track_id' => $track->id,
        'position' => $track->cars()->count(),
        'reporting_mark' => 'BNSF',
        'number' => $number,
        'kind' => 'box',
        'loaded' => true,
    ]);
}

/**
 * @return list<string>
 */
function standing(Track $track): array
{
    return $track->cars()->pluck('number')->all();
}

test('the yard sheet shows tracks, cars and the switch list', function () {
    $this->seed();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('yard')
            ->has('tracks', 7)
            ->has('tracks.0.cars', 10)
            ->has('moves', 0));
});

test('moving a car to another track writes a switch list entry', function () {
    $arrival = track('ARR 1');
    $class = track('CL 1');
    car($arrival, '1');
    $moving = car($arrival, '2');
    car($arrival, '3');
    car($class, '8');
    car($class, '9');

    $this->post(route('moves.store'), [
        'car_id' => $moving->id,
        'track_id' => $class->id,
        'position' => 1,
    ])->assertRedirect(route('home'));

    expect(standing($arrival))->toBe(['1', '3'])
        ->and(standing($class))->toBe(['8', '2', '9'])
        ->and($arrival->cars()->pluck('position')->all())->toBe([0, 1]);

    $move = Move::query()->sole();

    expect($move->car_id)->toBe($moving->id)
        ->and($move->from_track_id)->toBe($arrival->id)
        ->and($move->to_track_id)->toBe($class->id);
});

test('re-ordering within a track does not write an entry', function () {
    $arrival = track('ARR 1');
    $first = car($arrival, '1');
    car($arrival, '2');
    car($arrival, '3');

    $this->post(route('moves.store'), [
        'car_id' => $first->id,
        'track_id' => $arrival->id,
        'position' => 2,
    ]);

    expect(standing($arrival))->toBe(['2', '3', '1'])
        ->and(Move::query()->count())->toBe(0);
});

test('a full track refuses another car', function () {
    $arrival = track('ARR 1');
    $repair = track('RIP', capacity: 1);
    $moving = car($arrival, '1');
    car($repair, '9');

    $this->post(route('moves.store'), [
        'car_id' => $moving->id,
        'track_id' => $repair->id,
        'position' => 0,
    ])->assertRedirect(route('home'));

    expect(standing($arrival))->toBe(['1'])
        ->and(standing($repair))->toBe(['9'])
        ->and(Move::query()->count())->toBe(0);
});

test('undoing the latest move puts the car back where it was', function () {
    $arrival = track('ARR 1');
    $class = track('CL 1');
    car($arrival, '1');
    $moving = car($arrival, '2');
    car($arrival, '3');

    $this->post(route('moves.store'), [
        'car_id' => $moving->id,
        'track_id' => $class->id,
        'position' => 0,
    ]);

    $this->delete(route('moves.destroy', Move::query()->sole()));

    expect(standing($arrival))->toBe(['1', '2', '3'])
        ->and(standing($class))->toBe([])
        ->and(Move::query()->count())->toBe(0);
});

test('only the latest move can be undone', function () {
    $arrival = track('ARR 1');
    $class = track('CL 1');

    foreach ([car($arrival, '1'), car($arrival, '2')] as $car) {
        $this->post(route('moves.store'), [
            'car_id' => $car->id,
            'track_id' => $class->id,
            'position' => 0,
        ]);
    }

    $this->delete(route('moves.destroy', Move::query()->oldest('id')->first()));

    expect(Move::query()->count())->toBe(2)
        ->and(standing($class))->toBe(['2', '1']);
});

test('moves can be marked done and cleared', function () {
    $arrival = track('ARR 1');
    $class = track('CL 1');

    foreach ([car($arrival, '1'), car($arrival, '2')] as $car) {
        $this->post(route('moves.store'), [
            'car_id' => $car->id,
            'track_id' => $class->id,
            'position' => 0,
        ]);
    }

    $first = Move::query()->oldest('id')->first();

    $this->patch(route('moves.update', $first), ['completed' => true]);
    expect($first->refresh()->completed_at)->not->toBeNull();

    $this->delete(route('moves.clear'));
    expect(Move::query()->pluck('id')->all())->not->toContain($first->id)
        ->and(Move::query()->count())->toBe(1);
});

test('a car can be added to a track and released from the yard', function () {
    $arrival = track('ARR 1', capacity: 1);

    $this->post(route('cars.store'), [
        'track_id' => $arrival->id,
        'reporting_mark' => 'utlx',
        'number' => '208134',
        'kind' => 'tank',
        'loaded' => '1',
        'destination' => 'hou',
    ])->assertRedirect(route('home'));

    $car = Car::query()->sole();

    expect($car->reporting_mark)->toBe('UTLX')
        ->and($car->destination)->toBe('HOU')
        ->and($car->loaded)->toBeTrue();

    $this->post(route('cars.store'), [
        'track_id' => $arrival->id,
        'reporting_mark' => 'UTLX',
        'number' => '208135',
        'kind' => 'tank',
        'loaded' => '0',
    ])->assertSessionHasErrors('track_id');

    $this->delete(route('cars.destroy', $car))->assertRedirect(route('home'));

    expect(Car::query()->count())->toBe(0);
});
