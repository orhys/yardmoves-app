<?php

use App\Models\Car;
use App\Models\Move;
use App\Models\Track;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('a buried car is pulled with the cars in front of it', function () {
    $arrival = track('7');
    $class = track('5');
    car($arrival, '1');
    $moving = car($arrival, '2');
    car($arrival, '3');
    car($arrival, '4');

    moveCar($moving, $class);

    expect(switchLines())->toBe([[
        'P3 off 7',
        '1 on 5  BNSF 2',
        '2 on 7  BNSF 4, BNSF 3',
    ]]);
});

test('cars taken off one track onto another in turn are combined', function () {
    $arrival = track('7');
    $class = track('5');
    car($arrival, '1');
    $buried = car($arrival, '2');
    $end = car($arrival, '3');

    // Deeper car first: putting 3 back on 7 then pulling it again cancels,
    // which leaves a single pull and a single set.
    moveCar($buried, $class);
    moveCar($end, $class);

    expect(switchLines())->toBe([[
        'P2 off 7',
        '2 on 5  BNSF 3, BNSF 2',
    ]])
        ->and(standing($class))->toBe(['2', '3'])
        ->and(switchList()[0]['moves'])->toHaveCount(2);
});

test('moves are not combined when that would change the order cars end up in', function () {
    $arrival = track('7');
    $class = track('5');
    car($arrival, '1');
    $buried = car($arrival, '2');
    $end = car($arrival, '3');

    // Switching-end car first: one pull of both would set them the other
    // way round, so each stays its own move.
    moveCar($end, $class);
    moveCar($buried, $class);

    expect(switchLines())->toBe([
        ['P1 off 7', '1 on 5  BNSF 3'],
        ['P1 off 7', '1 on 5  BNSF 2'],
    ])->and(standing($class))->toBe(['3', '2']);
});

test('a car moved and moved straight back needs no work', function () {
    $arrival = track('7');
    $class = track('5');
    car($arrival, '1');
    $car = car($arrival, '2');

    moveCar($car, $class);
    moveCar($car->refresh(), $arrival);

    $list = switchList();

    expect($list)->toHaveCount(1)
        ->and($list[0]['lines'])->toBe([])
        ->and($list[0]['moves'])->toHaveCount(2);
});

test('finished moves are not combined with new ones', function () {
    $arrival = track('7');
    $class = track('5');
    car($arrival, '1');
    $buried = car($arrival, '2');
    $end = car($arrival, '3');

    moveCar($buried, $class);
    $this->patch(route('moves.update'), ['ids' => [Move::query()->sole()->id], 'completed' => true]);
    moveCar($end, $class);

    expect(switchLines())->toBe([
        ['P2 off 7', '1 on 5  BNSF 2', '1 on 7  BNSF 3'],
        ['P1 off 7', '1 on 5  BNSF 3'],
    ]);
});

test('adding a car to the yard stops moves combining across it', function () {
    $arrival = track('7');
    $class = track('5');
    car($arrival, '1');
    $buried = car($arrival, '2');
    $end = car($arrival, '3');

    moveCar($buried, $class);

    $this->post(route('cars.store'), [
        'track_id' => $arrival->id,
        'reporting_mark' => 'UTLX',
        'number' => '9',
        'kind' => 'A',
        'one_end_faces' => 'far',
        'loaded' => '1',
    ]);

    moveCar($end, $class);

    // Without the break, "1 on 7, P2 off 7" would become "P1 off 7" and the
    // crew would pull the wrong car.
    expect(switchLines())->toBe([
        ['P2 off 7', '1 on 5  BNSF 2', '1 on 7  BNSF 3'],
        ['P2 off 7', '1 on 5  BNSF 3', '1 on 7  UTLX 9'],
    ]);
});

test('ticking off a group marks all of its moves done', function () {
    $arrival = track('7');
    $class = track('5');
    car($arrival, '1');
    moveCar(car($arrival, '2'), $class);
    moveCar(Car::query()->where('number', '2')->sole()->refresh(), $arrival);

    $group = switchList()[0];

    $this->patch(route('moves.update'), ['ids' => $group['moves'], 'completed' => true])
        ->assertRedirect(route('home'));

    expect(Move::query()->whereNull('completed_at')->count())->toBe(0)
        ->and(switchList()[0]['completed'])->toBeTrue();
});

test('working the combined list leaves every car where the moves put it, always with an A-car', function (int $seed) {
    mt_srand($seed);

    $tracks = collect(['7', '5', '3', '1'])->map(fn (string $name) => track($name, capacity: 40));
    $number = 0;

    foreach ($tracks as $track) {
        foreach (range(1, 4) as $i) {
            car($track, (string) ++$number, mt_rand(1, 5) <= 3 ? 'A' : 'C');
        }
    }

    $labels = fn (): array => $tracks->mapWithKeys(fn (Track $track) => [
        $track->name => $track->cars()->get()->map->label()->all(),
    ])->all();

    $start = $labels();
    $kinds = Car::query()->get()->mapWithKeys(fn (Car $car) => [$car->label() => $car->kind])->all();

    foreach (range(1, 30) as $step) {
        // mt_rand only, so a failing seed can be replayed. Moves no A-car can
        // make are refused, which is fine here.
        $cars = Car::query()->orderBy('id')->get();
        $car = $cars[mt_rand(0, $cars->count() - 1)];
        $others = $tracks->reject(fn (Track $track) => $track->id === $car->track_id)->values();
        moveCar($car, $others[mt_rand(0, $others->count() - 1)]);

        // Now and then the crew finishes everything so far.
        if (mt_rand(1, 10) === 1) {
            Move::query()->whereNull('completed_at')->update(['completed_at' => now()]);
        }
    }

    // Work every line in order on the starting yard. A track lists its cars
    // deepest first; the cut lists them from its far end.
    $yard = $start;
    $cut = [];

    foreach (switchList() as $group) {
        foreach ($group['lines'] as $line) {
            if (preg_match('/^P(\d+) off (.+)$/', $line['instruction'], $m)) {
                $pulled = array_splice($yard[$m[2]], -(int) $m[1]);
                expect($pulled)->toHaveCount((int) $m[1]);
                $cut = [...$pulled, ...$cut];
            } else {
                expect(preg_match('/^(\d+) on (.+)$/', $line['instruction'], $m))->toBe(1);
                $set = array_splice($cut, 0, (int) $m[1]);
                expect(array_reverse($set))->toBe($line['cars']);
                $yard[$m[2]] = [...$yard[$m[2]], ...$set];
            }

            // Whenever the cut goes anywhere, someone must be driving it.
            if ($cut !== []) {
                expect(collect($cut)->contains(fn (string $label) => $kinds[$label] === 'A'))
                    ->toBeTrue("No A-car in the cut after {$line['instruction']}");
            }
        }
    }

    expect($cut)->toBe([])
        ->and($yard)->toBe($labels());
})->with(range(1, 12));
