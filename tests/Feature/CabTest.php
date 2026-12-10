<?php

use App\Models\Car;
use App\Models\Move;
use App\Models\User;
use Inertia\Support\SessionKey;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

function refusal(): ?string
{
    return session(SessionKey::FLASH_DATA)['toast']['message'] ?? null;
}

test('an A-car at the switching end moves on its own', function () {
    $from = track('7');
    $to = track('5');
    $car = car($from, '1', 'A');

    moveCar($car, $to);

    expect(standing($to))->toBe(['1'])
        ->and(Move::query()->count())->toBe(1);
});

test('a lone C-car cannot move', function () {
    $from = track('7');
    $to = track('5');
    car($from, '1', 'A');
    $car = car($from, '2', 'C');

    moveCar($car, $to);

    expect(refusal())->toBe('BNSF 2 is a C-car with no A-car coupled to it. Put an A-car on the end of 7 first.')
        ->and(standing($from))->toBe(['1', '2'])
        ->and(standing($to))->toBe([])
        ->and(Move::query()->count())->toBe(0);
});

test('a C-car moves once an A-car is put on the end of its track', function () {
    $from = track('7');
    $to = track('5');
    $spare = track('3');
    $cCar = car($from, '1', 'C');
    $aCar = car($spare, '9', 'A');

    moveCar($aCar, $from);
    moveCar($cCar->refresh(), $to);

    expect(refusal())->toBeNull()
        ->and(standing($from))->toBe(['9'])
        ->and(standing($to))->toBe(['1']);

    // The A-car comes over, takes the C-car to 5 and goes back to 7.
    expect(switchLines())->toBe([[
        'P1 off 3',
        'P1 off 7',
        '1 on 5  BNSF 1',
        '1 on 7  BNSF 9',
    ]]);
});

test('a buried car cannot move when only C-cars stand in front of it', function () {
    $from = track('7');
    $to = track('5');
    $buried = car($from, '1', 'A');
    car($from, '2', 'C');
    car($from, '3', 'C');

    moveCar($buried, $to);

    // The A-car could take them all out, but the C-cars couldn't go back.
    expect(refusal())->toBe("There's no A-car among the cars in front of BNSF 1 to put them back on 7. Put an A-car on the end of 7 first.")
        ->and(standing($from))->toBe(['1', '2', '3'])
        ->and(Move::query()->count())->toBe(0);
});

test('a buried C-car moves when an A-car stands in front of it', function () {
    $from = track('7');
    $to = track('5');
    $buried = car($from, '1', 'C');
    car($from, '2', 'C');
    car($from, '3', 'A');

    moveCar($buried, $to);

    expect(refusal())->toBeNull()
        ->and(standing($from))->toBe(['2', '3'])
        ->and(standing($to))->toBe(['1']);
});

test('a car can be corrected without moving it', function () {
    $track = track('7');
    $car = car($track, '1', 'C');

    $this->patch(route('cars.update', $car), [
        'kind' => 'A',
        'one_end_faces' => 'far',
        'loaded' => '0',
        'destination' => 'chi',
    ])->assertRedirect(route('home'));

    $car->refresh();

    expect($car->kind)->toBe('A')
        ->and($car->one_end_faces)->toBe('far')
        ->and($car->loaded)->toBeFalse()
        ->and($car->destination)->toBe('CHI')
        ->and(standing($track))->toBe(['1'])
        ->and(Move::query()->count())->toBe(0);

    $this->patch(route('cars.update', $car), ['kind' => 'B'])
        ->assertSessionHasErrors('kind');
});
