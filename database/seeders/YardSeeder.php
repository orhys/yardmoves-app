<?php

namespace Database\Seeders;

use App\Models\Car;
use App\Models\Track;
use Illuminate\Database\Seeder;

class YardSeeder extends Seeder
{
    /**
     * Seed a small sample yard: an inbound train on the arrival track waiting
     * to be classified, with a few cars already standing elsewhere.
     */
    public function run(): void
    {
        // [mark, number, A or C, loaded, destination, which end the #1 end faces]
        // Sets run A–C–C–A with both cabs facing outwards; CL 2 and RIP each
        // hold a lone C-car, which can't move until an A-car is put with it.
        $yard = [
            ['ARR 1', 'Arrival', 12, [
                ['BNSF', '524871', 'A', true, 'CHI', 'far'],
                ['UTLX', '208134', 'C', true, 'HOU', 'switching'],
                ['UTLX', '208135', 'C', true, 'HOU', 'far'],
                ['CSXT', '261907', 'A', true, 'ATL', 'switching'],
                ['TTGX', '971402', 'A', true, 'CHI', 'far'],
                ['NS', '118356', 'C', false, 'ATL', 'switching'],
                ['ARMN', '110642', 'C', true, 'CHI', 'switching'],
                ['GATX', '51276', 'A', false, 'HOU', 'switching'],
                ['CN', '407715', 'C', true, 'KCK', 'far'],
                ['TTZX', '86430', 'A', true, 'KCK', 'switching'],
            ]],
            ['CL 1', 'Class · CHI', 8, [
                ['UP', '355120', 'A', true, 'CHI', 'far'],
                ['TTGX', '254418', 'C', true, 'CHI', 'switching'],
            ]],
            ['CL 2', 'Class · HOU', 8, [
                ['TILX', '290561', 'C', true, 'HOU', 'switching'],
            ]],
            ['CL 3', 'Class · ATL', 8, []],
            ['CL 4', 'Class · KCK', 8, [
                ['CPKC', '652283', 'C', false, 'KCK', 'far'],
                ['BNSF', '478190', 'A', false, 'KCK', 'switching'],
            ]],
            ['DEP 1', 'Departure', 12, []],
            ['RIP', 'Repair', 4, [
                ['CSXT', '130448', 'C', false, null, 'switching'],
            ]],
        ];

        foreach ($yard as $trackPosition => [$name, $kind, $capacity, $cars]) {
            $track = Track::query()->create([
                'name' => $name,
                'kind' => $kind,
                'capacity' => $capacity,
                'position' => $trackPosition,
            ]);

            foreach ($cars as $carPosition => [$mark, $number, $carKind, $loaded, $destination, $faces]) {
                Car::query()->create([
                    'track_id' => $track->id,
                    'position' => $carPosition,
                    'reporting_mark' => $mark,
                    'number' => $number,
                    'kind' => $carKind,
                    'loaded' => $loaded,
                    'destination' => $destination,
                    'one_end_faces' => $faces,
                ]);
            }
        }
    }
}
