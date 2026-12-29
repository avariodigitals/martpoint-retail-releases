<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Fictional Tyre Shop demo content only; Demo_seeder refuses to apply it to any
// other business type. Bajaj sizes follow Bajaj's published specifications.
// Photos live in theme/images/demo/tyres (see CREDITS.md there).
return [
    // Photos for the standard tyre_shop blueprint products, by item name.
    'images' => [
        'Gondwana 195/65R15 Tyre'        => 'car-c',
        'Hallburg 185/65R15 Tyre'        => 'car-b',
        'GT Radial 205/55R16 Tyre'       => 'car-d',
        'Michelin 225/45R17 Tyre'        => 'car-a',
        'Fortune 245/70R16 SUV Tyre'     => 'suv-a',
        'Continental 235/60R18 SUV Tyre' => 'suv-b',
        'Double Coin 9.00R20 Truck Tyre' => 'truck-a',
        'GT Radial 7.50R16 Truck Tyre'   => 'truck-b',
        'Alloy Rim 17-inch (Single)'     => 'rim-alloy',
        'Steel Rim 15-inch (Single)'     => 'rim-steel',
        'Tyre Tube R15'                  => 'tube',
        'Flap & Valve Kit'               => 'valve',
    ],
    'categories' => [
        'three_wheeler' => 'Keke & Three-Wheeler Tyres',
        'motorcycle'    => 'Motorcycle Tyres',
        'quadricycle'   => 'Passenger Car Tyres',
        'tubes'         => 'Tubes, Flaps & Valves',
    ],
    // name, category key, brand, size, sales, cost, stock, photo, vehicle photo, Bajaj models, description
    'products' => [
        ['MRF 4.00-8 6PR Tyre - Bajaj RE Keke (Front)', 'three_wheeler', 'MRF', '4.00-8', 24000, 17500, 40, 'keke-re-4-00-8-front', 'v-re', ['RE'], 'Six-ply tyre for the front wheel of the Bajaj RE keke.'],
        ['CEAT 4.00-8 6PR Tyre - Bajaj RE Keke (Rear)', 'three_wheeler', 'CEAT', '4.00-8', 25500, 18500, 60, 'keke-re-4-00-8-rear', 'v-re', ['RE'], 'Six-ply tyre for the loaded rear wheels of the Bajaj RE keke.'],
        ['MRF 4.00-10 6PR Tyre - Bajaj Maxima Z', 'three_wheeler', 'MRF', '4.00-10', 29000, 21500, 32, 'maxima-z-4-00-10', '', ['Maxima Z'], 'Six-ply 10-inch tyre for the Bajaj Maxima Z passenger three-wheeler, front and rear.'],
        ['CEAT 4.50-10 8PR Tyre - Bajaj Maxima Cargo', 'three_wheeler', 'CEAT', '4.50-10', 34000, 25500, 28, 'maxima-cargo-4-50-10', 'v-maxima', ['Maxima Cargo'], 'Eight-ply load tyre for the Bajaj Maxima Cargo, front and rear.'],
        ['TVS Eurogrip 3.00-17 Tyre - Bajaj Boxer BM150 (Front)', 'motorcycle', 'TVS Eurogrip', '3.00-17', 18500, 13000, 45, 'boxer-front-3-00-17', 'v-boxer', ['Boxer BM150'], 'Front tyre for the Bajaj Boxer BM150.'],
        ['TVS Eurogrip 100/90-17 Tyre - Bajaj Boxer BM150 (Rear)', 'motorcycle', 'TVS Eurogrip', '100/90-17', 23500, 17000, 45, 'boxer-rear-100-90-17', 'v-boxer', ['Boxer BM150'], 'Rear tyre for the Bajaj Boxer BM150.'],
        ['MRF 100/80-17 Tubeless Tyre - Bajaj Pulsar NS200 (Front)', 'motorcycle', 'MRF', '100/80-17', 36000, 27000, 18, 'pulsar-front-100-80-17', 'v-pulsar', ['Pulsar NS200'], 'Tubeless front tyre for the Bajaj Pulsar NS200.'],
        ['MRF 130/70-17 Tubeless Tyre - Bajaj Pulsar NS200 (Rear)', 'motorcycle', 'MRF', '130/70-17', 48000, 36500, 16, 'pulsar-rear-130-70-17', 'v-pulsar', ['Pulsar NS200'], 'Tubeless rear tyre for the Bajaj Pulsar NS200.'],
        ['CEAT 135/70R12 Tubeless Tyre - Bajaj Qute', 'quadricycle', 'CEAT', '135/70R12', 32000, 24000, 20, 'qute-135-70-r12', 'v-qute', ['Qute'], 'Radial tubeless tyre for the Bajaj Qute, front and rear.'],
        ['Butyl Tube 4.00-8 - Bajaj RE Keke', 'tubes', 'MRF', '4.00-8', 5500, 3500, 80, 'tube', 'v-re', ['RE'], 'Inner tube for 4.00-8 tyres on the Bajaj RE keke.'],
    ],
    // Customer vehicles for the fitment screens: customer, model, year, mileage, plate.
    'vehicles' => [
        ['Chinedu Okafor', 'RE', 2022, 61200, 'DEMO-KEKE-1'],
        ['Fatima Yusuf', 'Qute', 2020, 38400, 'DEMO-QUTE-1'],
        ['David Mensah', 'Boxer BM150', 2023, 27500, 'DEMO-BOXER-1'],
        ['Zonat Trade Customer', 'Maxima Cargo', 2021, 74800, 'DEMO-MAXIMA-1'],
    ],
];
