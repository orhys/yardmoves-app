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
        $yard = [
            ['ARR 1', 'Arrival', 12, [
                ['BNSF', '524871', 'box', true, 'CHI'],
                ['UTLX', '208134', 'tank', true, 'HOU'],
                ['UTLX', '208135', 'tank', true, 'HOU'],
                ['CSXT', '261907', 'hopper', true, 'ATL'],
                ['TTGX', '971402', 'autorack', true, 'CHI'],
                ['NS', '118356', 'gondola', false, 'ATL'],
                ['ARMN', '110642', 'reefer', true, 'CHI'],
                ['GATX', '51276', 'tank', false, 'HOU'],
                ['CN', '407715', 'box', true, 'KCK'],
                ['TTZX', '86430', 'flat', true, 'KCK'],
            ]],
            ['CL 1', 'Class · CHI', 8, [
                ['UP', '355120', 'box', true, 'CHI'],
                ['TTGX', '254418', 'autorack', true, 'CHI'],
            ]],
            ['CL 2', 'Class · HOU', 8, [
                ['TILX', '290561', 'tank', true, 'HOU'],
            ]],
            ['CL 3', 'Class · ATL', 8, []],
            ['CL 4', 'Class · KCK', 8, [
                ['CPKC', '652283', 'hopper', false, 'KCK'],
                ['BNSF', '478190', 'hopper', false, 'KCK'],
            ]],
            ['DEP 1', 'Departure', 12, []],
            ['RIP', 'Repair', 4, [
                ['CSXT', '130448', 'box', false, null],
            ]],
        ];

        foreach ($yard as $trackPosition => [$name, $kind, $capacity, $cars]) {
            $track = Track::query()->create([
                'name' => $name,
                'kind' => $kind,
                'capacity' => $capacity,
                'position' => $trackPosition,
            ]);

            foreach ($cars as $carPosition => [$mark, $number, $carKind, $loaded, $destination]) {
                Car::query()->create([
                    'track_id' => $track->id,
                    'position' => $carPosition,
                    'reporting_mark' => $mark,
                    'number' => $number,
                    'kind' => $carKind,
                    'loaded' => $loaded,
                    'destination' => $destination,
                ]);
            }
        }
    }
}
