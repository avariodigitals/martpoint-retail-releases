<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Fictional trading history for a Tyre Shop demo. Tyre_demo_business_model
// refuses to apply it to any other business type. Part numbers, plates, phone
// numbers and customers are invented; fitments must be confirmed on the vehicle.
return [
    // The store's first branch stays as it is; these two are added beside it.
    'branches' => [
        ['Ikeja Retail & Fitting', '22 Allen Avenue', 'Ikeja', 'Mon-Sat · 8:00am-7:00pm'],
        ['Apapa Wholesale Depot', '5 Creek Road', 'Apapa', 'Mon-Sat · 8:00am-5:00pm'],
    ],
    // name, retail price
    'services' => [
        ['Tyre Fitting (per tyre)', 2000], ['Wheel Balancing (per wheel)', 2500], ['Wheel Alignment', 12000],
        ['Puncture Repair', 2000], ['Nitrogen Fill (per tyre)', 1000],
    ],
    // name, demo part number, retail, trade, cost
    'parts' => [
        ['Front Brake Pad Set - Toyota Corolla', 'DEMO-BP-1418', 28000, 24500, 18000],
        ['Front Shock Absorber - Toyota Corolla', 'DEMO-SA-1418', 46000, 41000, 31000],
        ['Car Battery 12V 75Ah', 'DEMO-BT-75', 98000, 90000, 74000],
        ['Engine Oil 5W-30 4L', 'DEMO-OIL-530', 32000, 28500, 23000],
        ['Clutch Cable - Bajaj RE Keke', 'DEMO-CC-RE', 4500, 3600, 2400],
    ],
    // One tyre line with its sizes underneath: size, retail, trade, cost
    'line' => ['name' => 'GT Radial Champiro Eco', 'brand' => 'GT Radial', 'photo' => 'car-c', 'pattern' => 'Champiro Eco', 'tier' => 'mid', 'sizes' => [
        ['175/70R13', 38000, 34000, 27000, '82', 'T'], ['185/65R14', 42000, 37500, 30000, '86', 'H'], ['195/65R15', 49000, 44000, 35500, '91', 'H'],
    ]],
    // Existing demo tyre => brand, size, tier, load, speed, ply, fitments [make, model, from, to]
    'specs' => [
        'Gondwana 195/65R15 Tyre'        => ['Gondwana', '195/65R15', 'budget', '91', 'H', '', [['Toyota', 'Corolla', 2003, 2018], ['Honda', 'Civic', 2006, 2011]]],
        'Hallburg 185/65R15 Tyre'        => ['Hallburg', '185/65R15', 'budget', '88', 'H', '', [['Toyota', 'Corolla', 2003, 2008]]],
        'GT Radial 205/55R16 Tyre'       => ['GT Radial', '205/55R16', 'mid', '91', 'V', '', [['Toyota', 'Corolla', 2009, 2018], ['Honda', 'Civic', 2006, 2015]]],
        'Michelin 225/45R17 Tyre'        => ['Michelin', '225/45R17', 'premium', '94', 'W', '', [['Mercedes-Benz', 'C-Class', 2008, 2014]]],
        'Fortune 245/70R16 SUV Tyre'     => ['Fortune', '245/70R16', 'budget', '107', 'T', '', [['Mitsubishi', 'L200', 2006, 2014]]],
        'Continental 235/60R18 SUV Tyre' => ['Continental', '235/60R18', 'premium', '103', 'V', '', [['Lexus', 'RX 350', 2010, 2015], ['Kia', 'Sorento', 2011, 2015]]],
        'Double Coin 9.00R20 Truck Tyre' => ['Double Coin', '9.00R20', 'mid', '', '', '16', [['Mercedes-Benz', '911 Truck', null, null]]],
        'GT Radial 7.50R16 Truck Tyre'   => ['GT Radial', '7.50R16', 'mid', '', '', '14', [['Toyota', 'Dyna', null, null]]],
        'MRF 4.00-8 6PR Tyre - Bajaj RE Keke (Front)'   => ['MRF', '4.00-8', 'mid', '', '', '6', []],
        'CEAT 4.00-8 6PR Tyre - Bajaj RE Keke (Rear)'   => ['CEAT', '4.00-8', 'premium', '', '', '6', []],
        'MRF 4.00-10 6PR Tyre - Bajaj Maxima Z'         => ['MRF', '4.00-10', 'mid', '', '', '6', []],
        'CEAT 4.50-10 8PR Tyre - Bajaj Maxima Cargo'    => ['CEAT', '4.50-10', 'mid', '', '', '8', []],
    ],
    // Wholesale price as a share of retail for the catalogue above.
    'trade_rate' => 0.90,
    // name, phone, type, credit days, credit limit
    'customers' => [
        ['Ogba Keke Riders Union', '08000000011', 'Wholesale', 14, 1500000],
        ['Lekki Haulage Services', '08000000012', 'Wholesale', 30, 5000000],
        ['Mushin Tyre Traders', '08000000013', 'Wholesale', 30, 4000000],
        ['Tunde Balogun', '08000000014', 'Retail', 0, -1],
        ['Ngozi Umeh', '08000000015', 'Retail', 0, -1],
    ],
    // customer, make, model, year, mileage, plate, tyre bought
    'vehicles' => [
        ['Amina Bello', 'Toyota', 'Corolla', 2016, 84200, 'DEMO-COROLLA-1', 'GT Radial 205/55R16 Tyre'],
        ['Tunde Balogun', 'Honda', 'Civic', 2010, 131500, 'DEMO-CIVIC-1', 'Gondwana 195/65R15 Tyre'],
        ['Ngozi Umeh', 'Lexus', 'RX 350', 2013, 96800, 'DEMO-RX350-1', 'Continental 235/60R18 SUV Tyre'],
        ['Grace Eze', 'Mercedes-Benz', 'C-Class', 2012, 102300, 'DEMO-CCLASS-1', 'Michelin 225/45R17 Tyre'],
        ['Lekki Haulage Services', 'Mercedes-Benz', '911 Truck', 1994, 412000, 'DEMO-TRUCK-1', 'Double Coin 9.00R20 Truck Tyre'],
        ['Lekki Haulage Services', 'Toyota', 'Dyna', 2008, 268000, 'DEMO-DYNA-1', 'GT Radial 7.50R16 Truck Tyre'],
    ],
    // Tyres fitted before this demo's trading began: customer, make, model, year, plate, months ago, note, due for
    'due_back' => [
        ['Chinedu Okafor', 'Toyota', 'Camry', 2014, 'TYRE-DEMO-CAMRY', 37, '4 x Gondwana 205/65R15 Tyre', 'replace'],
        ['Fatima Yusuf', 'Toyota', 'Highlander', 2012, 'TYRE-DEMO-HIGHLANDER', 3, '4 x Fortune 245/70R16 SUV Tyre', 'check'],
        ['Mushin Tyre Traders', 'Toyota', 'HiAce', 2009, 'TYRE-DEMO-HIACE', 36, '6 x GT Radial 195R15C Tyre', 'replace'],
        ['David Mensah', 'Kia', 'Rio', 2015, 'TYRE-DEMO-RIO', 3, '2 x GT Radial Champiro Eco 185/65R14', 'check'],
    ],
    // Cars in the yard when the demo is opened: plate, customer, work, minutes ago, stage, bay
    'bay' => [
        ['DEMO-CIVIC-1', 'Tunde Balogun', '2 x Gondwana 195/65R15 Tyre, 2 x Tyre Fitting', 18, 'waiting', ''],
        ['DEMO-KEKE-1', 'Chinedu Okafor', 'Puncture Repair', 52, 'waiting', ''],
        ['DEMO-RX350-1', 'Ngozi Umeh', '4 x Tyre Fitting, 4 x Wheel Balancing', 35, 'in_progress', '1'],
        ['DEMO-COROLLA-1', 'Amina Bello', 'Wheel Alignment', 70, 'ready', '2'],
    ],
    // fault, tread left, tread new, what the customer said, stage, days ago, decision
    'claims' => [
        ['bulge', 6.5, 8.0, 'Bulge or bubble: Noticed on the outer sidewall after a long trip.', 'reported', 1, null],
        ['wear', 3.5, 8.5, 'Uneven or fast wear: Inner edge worn, outer edge still good.', 'rejected', 20, 'Wear is on one edge only. Alignment problem, not a tyre fault.'],
        ['separation', 5.0, 8.0, 'Tread lifting: Vibration at speed, tread lifting on one shoulder.', 'approved', 6, 'No impact damage found. Sent to the distributor.'],
    ],
];
