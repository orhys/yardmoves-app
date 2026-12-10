<?php

use App\Models\Car;
use App\Models\Move;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('the yard sheet shows tracks, cars and the switch list', function () {
    $this->seed();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('yard')
            ->has('tracks', 7)
            ->has('tracks.0.cars', 10)
            ->has('moves', 0)
            ->has('switchList', 0));
});

test('a car at the switching end is moved on its own', function () {
    $arrival = track('ARR 1');
    $class = track('CL 1');
    car($arrival, '1');
    $moving = car($arrival, '2');
    car($class, '8');

    $this->post(route('moves.store'), [
        'car_id' => $moving->id,
        'track_id' => $class->id,
    ])->assertRedirect(route('home'));

    expect(standing($arrival))->toBe(['1'])
        ->and(standing($class))->toBe(['8', '2']);

    $move = Move::query()->sole();

    expect($move->car_id)->toBe($moving->id)
        ->and($move->from_track_id)->toBe($arrival->id)
        ->and($move->to_track_id)->toBe($class->id)
        ->and($move->blockers)->toBe([]);
});

test('a buried car is pulled with the cars in front of it, which go back in order', function () {
    $arrival = track('ARR 1');
    $class = track('CL 1');
    car($arrival, '1');
    $moving = car($arrival, '2');
    car($arrival, '3');
    car($arrival, '4');
    car($class, '8');
    car($class, '9');

    $this->post(route('moves.store'), [
        'car_id' => $moving->id,
        'track_id' => $class->id,
    ])->assertRedirect(route('home'));

    // The highest position is the switching end, so it's set on after 9.
    expect(standing($arrival))->toBe(['1', '3', '4'])
        ->and(standing($class))->toBe(['8', '9', '2'])
        ->and($arrival->cars()->pluck('position')->all())->toBe([0, 1, 2]);

    // P3 off ARR 1, 1 on CL 1, 2 on ARR 1: nearest the switching end first.
    expect(Move::query()->sole()->blockers)->toBe(['BNSF 4', 'BNSF 3']);
});

test('dropping a car back on its own track changes nothing', function () {
    $arrival = track('ARR 1');
    $first = car($arrival, '1');
    car($arrival, '2');
    car($arrival, '3');

    $this->post(route('moves.store'), [
        'car_id' => $first->id,
        'track_id' => $arrival->id,
    ])->assertRedirect(route('home'));

    expect(standing($arrival))->toBe(['1', '2', '3'])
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
        ]);
    }

    $this->delete(route('moves.destroy', Move::query()->oldest('id')->first()));

    expect(Move::query()->count())->toBe(2)
        ->and(standing($class))->toBe(['1', '2']);
});

test('a move marked done cannot be undone', function () {
    $arrival = track('ARR 1');
    $class = track('CL 1');
    $moving = car($arrival, '1');

    $this->post(route('moves.store'), [
        'car_id' => $moving->id,
        'track_id' => $class->id,
    ]);

    $move = Move::query()->sole();
    $this->patch(route('moves.update'), ['ids' => [$move->id], 'completed' => true]);

    $this->delete(route('moves.destroy', $move))->assertRedirect(route('home'));

    expect(standing($class))->toBe(['1'])
        ->and(Move::query()->count())->toBe(1);
});

test('a move cannot be undone once its car has been moved again', function () {
    $arrival = track('ARR 1');
    $class = track('CL 1');
    $departure = track('DEP 1');
    $moving = car($arrival, '1');

    foreach ([$class, $departure] as $to) {
        $this->post(route('moves.store'), [
            'car_id' => $moving->id,
            'track_id' => $to->id,
        ]);
    }

    // Finish and clear the second move, so the first looks like the latest.
    $second = Move::query()->latest('id')->first();
    $this->patch(route('moves.update'), ['ids' => [$second->id], 'completed' => true]);
    $this->delete(route('moves.clear'));

    $this->delete(route('moves.destroy', Move::query()->sole()));

    expect(standing($departure))->toBe(['1'])
        ->and(standing($arrival))->toBe([])
        ->and(Move::query()->count())->toBe(1);
});

test('moves can be marked done and cleared', function () {
    $arrival = track('ARR 1');
    $class = track('CL 1');

    foreach ([car($arrival, '1'), car($arrival, '2')] as $car) {
        $this->post(route('moves.store'), [
            'car_id' => $car->id,
            'track_id' => $class->id,
        ]);
    }

    $first = Move::query()->oldest('id')->first();

    $this->patch(route('moves.update'), ['ids' => [$first->id], 'completed' => true]);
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
        'kind' => 'C',
        'one_end_faces' => 'far',
        'loaded' => '1',
        'destination' => 'hou',
    ])->assertRedirect(route('home'));

    $car = Car::query()->sole();

    expect($car->reporting_mark)->toBe('UTLX')
        ->and($car->destination)->toBe('HOU')
        ->and($car->loaded)->toBeTrue()
        ->and($car->one_end_faces)->toBe('far');

    $this->post(route('cars.store'), [
        'track_id' => $arrival->id,
        'reporting_mark' => 'UTLX',
        'number' => '208135',
        'kind' => 'C',
        'one_end_faces' => 'far',
        'loaded' => '0',
    ])->assertSessionHasErrors('track_id');

    $this->delete(route('cars.destroy', $car))->assertRedirect(route('home'));

    expect(Car::query()->count())->toBe(0);
});

test('guests are sent to the login page', function () {
    auth()->logout();

    $track = track('ARR 1');
    $car = car($track, '1');

    $this->get(route('home'))->assertRedirect(route('login'));
    $this->post(route('moves.store'), ['car_id' => $car->id, 'track_id' => $track->id])
        ->assertRedirect(route('login'));
    $this->delete(route('moves.clear'))->assertRedirect(route('login'));
    $this->delete(route('cars.destroy', $car))->assertRedirect(route('login'));

    expect(Car::query()->count())->toBe(1);
});

test('a car keeps facing the same way as it moves', function () {
    $arrival = track('ARR 1');
    $class = track('CL 1');
    $car = car($arrival, '1');
    $car->update(['one_end_faces' => 'far']);

    $this->post(route('moves.store'), ['car_id' => $car->id, 'track_id' => $class->id]);

    expect($car->refresh()->track_id)->toBe($class->id)
        ->and($car->one_end_faces)->toBe('far');
});

test('the #1 and #2 ends can be swapped without writing a move', function () {
    $arrival = track('ARR 1');
    $car = car($arrival, '1');

    expect($car->refresh()->one_end_faces)->toBe('switching');

    $this->patch(route('cars.update', $car), ['one_end_faces' => 'far'])
        ->assertRedirect(route('home'));

    expect($car->refresh()->one_end_faces)->toBe('far')
        ->and(Move::query()->count())->toBe(0);

    $this->patch(route('cars.update', $car), ['one_end_faces' => 'sideways'])
        ->assertSessionHasErrors('one_end_faces');

    expect($car->refresh()->one_end_faces)->toBe('far');
});
