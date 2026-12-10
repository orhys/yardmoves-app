<?php

namespace App\Support;

use App\Models\Move;
use App\Models\Track;
use Illuminate\Support\Collection;

/**
 * Turns the moves made on the yard sheet into the lines a crew works from.
 *
 * Every track is worked from its switching end, and cars move as a cut
 * driven from an A-car's cab. A pull takes the last n cars off a track onto
 * the far end of the cut (the end that goes into a track first); a set
 * leaves the n cars at the far end of the cut on a track. Both keep the cars
 * in order, so a track and the cut each behave like a stack.
 *
 * Combining lines only ever skips states the cut passed through, so every
 * cut that moves on the combined list also moved, with its A-car, when the
 * moves were made one by one.
 *
 * Each move becomes "pull the car and those in front of it, set the car,
 * put the others back". Back-to-back lines on the same track are then
 * combined, which never changes where any car ends up:
 *
 *     P1 off 7, P2 off 7   →  P3 off 7
 *     1 on 5, 1 on 5       →  2 on 5
 *     2 on 7, P2 off 7     →  (nothing: the same cars go straight back)
 *     2 on 7, P3 off 7     →  P1 off 7
 *
 * Moves whose lines were combined form one group, ticked off together.
 * Finished moves never combine with open ones, and nothing combines across
 * a car being added to or released from the yard.
 *
 * @phpstan-type Line array{pull: bool, track: int, name: string, cars: list<string>, moves: non-empty-list<int>}
 * @phpstan-type Group array{
 *     moves: list<int>,
 *     cars: list<array{label: string, loaded: bool}>,
 *     completed: bool,
 *     lines: list<array{instruction: string, cars: list<string>}>,
 * }
 */
final class SwitchList
{
    /**
     * @param  Collection<int, Move>  $moves  Oldest first, with car, from and to loaded.
     * @return list<Group>
     */
    public static function compile(Collection $moves): array
    {
        /** @var list<list<Move>> $runs */
        $runs = [];
        $previous = null;

        foreach ($moves as $move) {
            $startsRun = $previous === null
                || $previous->yard_changed_after
                || ($previous->completed_at === null) !== ($move->completed_at === null);

            if ($startsRun) {
                $runs[] = [];
            }

            $runs[array_key_last($runs)][] = $move;
            $previous = $move;
        }

        return array_merge([], ...array_map(self::compileRun(...), $runs));
    }

    /**
     * @param  list<Move>  $moves
     * @return list<Group>
     */
    private static function compileRun(array $moves): array
    {
        // Union-find over move ids: moves whose lines combine share a group.
        /** @var array<int, int> $parent */
        $parent = [];

        foreach ($moves as $move) {
            $parent[$move->id] = $move->id;
        }

        /** @var list<Line> $lines */
        $lines = [];

        foreach ($moves as $move) {
            foreach (self::linesFor($move) as $line) {
                $lines[] = $line;

                while (count($lines) >= 2) {
                    $second = $lines[count($lines) - 1];
                    $first = $lines[count($lines) - 2];

                    if ($first['track'] !== $second['track']) {
                        break;
                    }

                    array_splice($lines, -2);

                    foreach ([...$first['moves'], ...$second['moves']] as $id) {
                        self::union($parent, $first['moves'][0], $id);
                    }

                    $combined = self::combine($first, $second);

                    if ($combined !== null) {
                        $lines[] = $combined;
                    }
                }
            }
        }

        // The crew works the lines top to bottom, so a group's lines must sit
        // together. Join any groups whose lines interleave.
        /** @var array<int, array{int, int}> $spans */
        $spans = [];

        foreach ($lines as $index => $line) {
            $root = self::find($parent, $line['moves'][0]);
            $spans[$root] = [$spans[$root][0] ?? $index, $index];
        }

        $open = null;

        foreach ($spans as $root => [$first, $last]) {
            if ($open !== null && $first <= $open[1]) {
                self::union($parent, $open[0], $root);
                $open[1] = max($open[1], $last);
            } else {
                $open = [$root, $last];
            }
        }

        /** @var array<int, list<array{instruction: string, cars: list<string>}>> $linesByGroup */
        $linesByGroup = [];

        foreach ($lines as $line) {
            $linesByGroup[self::find($parent, $line['moves'][0])][] = self::present($line);
        }

        /** @var array<int, list<Move>> $movesByGroup */
        $movesByGroup = [];

        foreach ($moves as $move) {
            $root = self::find($parent, $move->id);
            $movesByGroup[$root][] = $move;
            // A car moved and moved straight back leaves no lines, but the
            // moves still need ticking off; they go at the end of the run.
            $linesByGroup[$root] ??= [];
        }

        $groups = [];

        foreach ($linesByGroup as $root => $groupLines) {
            $members = $movesByGroup[$root];
            $cars = [];

            foreach ($members as $move) {
                $cars[$move->car->label()] ??= ['label' => $move->car->label(), 'loaded' => $move->car->loaded];
            }

            $groups[] = [
                'moves' => array_map(fn (Move $move): int => $move->id, $members),
                'cars' => array_values($cars),
                'completed' => $members[0]->completed_at !== null,
                'lines' => $groupLines,
            ];
        }

        return $groups;
    }

    /**
     * Pull the car with the cars in front of it, set it, put the others back.
     *
     * @return list<Line>
     */
    private static function linesFor(Move $move): array
    {
        $car = $move->car->label();
        // Stored nearest the switching end first; lines hold cars deepest first.
        $blockers = array_reverse($move->blockers ?? []);

        $lines = [
            self::line(true, $move->from, [$car, ...$blockers], $move->id),
            self::line(false, $move->to, [$car], $move->id),
        ];

        if ($blockers !== []) {
            $lines[] = self::line(false, $move->from, $blockers, $move->id);
        }

        return $lines;
    }

    /**
     * @param  list<string>  $cars  Deepest on the track / nearest the cut's far end first.
     * @return Line
     */
    private static function line(bool $pull, Track $track, array $cars, int $moveId): array
    {
        return [
            'pull' => $pull,
            'track' => $track->id,
            'name' => $track->name,
            'cars' => $cars,
            'moves' => [$moveId],
        ];
    }

    /**
     * Combine two back-to-back lines on the same track, or return null when
     * they cancel out.
     *
     * @param  Line  $first
     * @param  Line  $second
     * @return Line|null
     */
    private static function combine(array $first, array $second): ?array
    {
        $moves = array_values(array_unique([...$first['moves'], ...$second['moves']]));
        $a = count($first['cars']);
        $b = count($second['cars']);

        // The second pull's cars were nearer the switching end, so they go on
        // the far end of the cut, beyond the first pull's.
        if ($first['pull'] && $second['pull']) {
            return [...$first, 'cars' => [...$second['cars'], ...$first['cars']], 'moves' => $moves];
        }

        if (! $first['pull'] && ! $second['pull']) {
            return [...$first, 'cars' => [...$first['cars'], ...$second['cars']], 'moves' => $moves];
        }

        if ($a === $b) {
            return null;
        }

        if (! $first['pull']) {
            // Set a, then pull b: the pull takes back the last cars set.
            return $b < $a
                ? [...$first, 'cars' => array_slice($first['cars'], 0, $a - $b), 'moves' => $moves]
                : [...$second, 'cars' => array_slice($second['cars'], 0, $b - $a), 'moves' => $moves];
        }

        // Pull a, then set b: the set puts back the first cars pulled.
        return $b < $a
            ? [...$first, 'cars' => array_slice($first['cars'], $b), 'moves' => $moves]
            : [...$second, 'cars' => array_slice($second['cars'], $a), 'moves' => $moves];
    }

    /**
     * @param  Line  $line
     * @return array{instruction: string, cars: list<string>}
     */
    private static function present(array $line): array
    {
        $count = count($line['cars']);

        return $line['pull']
            ? ['instruction' => "P{$count} off {$line['name']}", 'cars' => []]
            // Listed nearest the switching end first, as they'll stand.
            : ['instruction' => "{$count} on {$line['name']}", 'cars' => array_reverse($line['cars'])];
    }

    /**
     * @param  array<int, int>  $parent
     */
    private static function find(array &$parent, int $id): int
    {
        while ($parent[$id] !== $id) {
            $parent[$id] = $parent[$parent[$id]];
            $id = $parent[$id];
        }

        return $id;
    }

    /**
     * @param  array<int, int>  $parent
     */
    private static function union(array &$parent, int $a, int $b): void
    {
        $parent[self::find($parent, $b)] = self::find($parent, $a);
    }
}
