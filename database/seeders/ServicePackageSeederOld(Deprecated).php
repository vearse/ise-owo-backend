<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServicePackage;
use Illuminate\Database\Seeder;

class ServicePackageSeederOlder extends Seeder
{
    private array $tierMap = [];

    public function run(): void
    {
        $this->buildTierMap();
        $this->seedPackages();
    }

    private function buildTierMap(): void
    {
        // -------------------------------------------------------------
        // CLEANING SERVICES
        // -------------------------------------------------------------
        $this->tierMap['general-house-cleaning'] = [
            ['name' => 'Studio / 1 Bedroom', 'description' => 'Small apartment', 'price' => 4000, 'estimated_hours' => 2.5],
            ['name' => '2-3 Bedroom Flat', 'description' => 'Standard family home', 'price' => 7000, 'estimated_hours' => 4],
            ['name' => '4+ Bedroom / Duplex', 'description' => 'Large home', 'price' => 12000, 'estimated_hours' => 6],
        ];

        $this->tierMap['deep-cleaning'] = [
            ['name' => 'Studio / 1 Bedroom', 'description' => 'Inside cabinets & appliances', 'price' => 8000, 'estimated_hours' => 5],
            ['name' => '2-3 Bedroom Flat', 'description' => 'Full deep clean', 'price' => 15000, 'estimated_hours' => 8],
            ['name' => '4+ Bedroom / Duplex', 'description' => 'Whole house deep clean', 'price' => 25000, 'estimated_hours' => 12],
            ['name' => 'Restroom Deep Cleaning', 'description' => 'Thorough scrub, disinfection, and deodorizing of toilets, sinks, and tiles', 'price' => 6000, 'estimated_hours' => 2],
        ];

        $this->tierMap['post-construction-cleaning'] = [
            ['name' => 'Small site (1-2 rooms)', 'price' => 15000, 'estimated_hours' => 6],
            ['name' => 'Medium (3-4 rooms)', 'price' => 30000, 'estimated_hours' => 10],
            ['name' => 'Large (whole house)', 'price' => 50000, 'estimated_hours' => 16],
        ];

        // Review Pricing
        $this->tierMap['laundry-ironing'] = [
            ['name' => 'Small load (1-2 baskets)', 'price' => 2000, 'estimated_hours' => 2],
            ['name' => 'Medium load (3-4 baskets)', 'price' => 3500, 'estimated_hours' => 3],
            ['name' => 'Large load (5+ baskets)', 'price' => 5000, 'estimated_hours' => 4],
        ];

        $this->tierMap['dish-washing'] = [
            ['name' => 'Daily dishes (small family)', 'price' => 1500, 'estimated_hours' => 1],
            ['name' => 'Post‑party cleanup', 'price' => 3500, 'estimated_hours' => 2.5],
        ];

        // -------------------------------------------------------------
        // CATERING, COOKING & BAKING (combined)
        // -------------------------------------------------------------
        // Review Pricing
        $this->tierMap['meal-prep-service'] = [
            ['name' => 'Small (1-2 people, 3 days)', 'description' => '9 meals', 'price' => 8000, 'estimated_hours' => 4],
            ['name' => 'Medium (3-4 people, 5 days)', 'description' => '20 meals', 'price' => 18000, 'estimated_hours' => 8],
            ['name' => 'Large (family of 5+, 7 days)', 'description' => '35+ meals', 'price' => 35000, 'estimated_hours' => 14],
        ];

        $this->tierMap['nigerian-soups-swallows'] = [
            ['name' => 'Single soup + swallow (for 4 persons)', 'price' => 6000, 'estimated_hours' => 3],
            ['name' => 'Two soups + assorted swallows (for 6–8)', 'price' => 12000, 'estimated_hours' => 5],
            ['name' => 'Large party pot (serves 20+)', 'price' => 30000, 'estimated_hours' => 8],
        ];

        $this->tierMap['catering-services'] = [
            ['name' => 'Small event (20 guests)', 'price' => 40000, 'estimated_hours' => 8],
            ['name' => 'Medium (50 guests)', 'price' => 100000, 'estimated_hours' => 16],
            ['name' => 'Large (100+ guests)', 'price' => 250000, 'estimated_hours' => 30],
        ];

        $this->tierMap['small-chops-finger-foods'] = [
            ['name' => '100 pieces', 'price' => 18000, 'estimated_hours' => 4],
            ['name' => '200 pieces', 'price' => 35000, 'estimated_hours' => 7],
            ['name' => '500 pieces', 'price' => 80000, 'estimated_hours' => 14],
        ];

        $this->tierMap['shawarma-party-pack'] = [
            ['name' => '10 rolls', 'price' => 8000, 'estimated_hours' => 2],
            ['name' => '25 rolls', 'price' => 18000, 'estimated_hours' => 3],
            ['name' => '50 rolls', 'price' => 35000, 'estimated_hours' => 5],
            ['name' => '100 rolls (party pack)', 'price' => 65000, 'estimated_hours' => 8],
        ];

        $this->tierMap['cake-baking'] = [
            ['name' => 'Small (6‑8 inch)', 'price' => 15000, 'estimated_hours' => 4],
            ['name' => 'Medium (10‑12 inch)', 'price' => 30000, 'estimated_hours' => 6],
            ['name' => 'Tiered wedding cake', 'price' => 100000, 'estimated_hours' => 20],
        ];

        $this->tierMap['bread-pastry-baking'] = [
            ['name' => 'Fresh bread (6 loaves)', 'price' => 4000, 'estimated_hours' => 3],
            ['name' => 'Pastry assorted (2 dozen)', 'price' => 6000, 'estimated_hours' => 4],
            ['name' => 'Bulk bread (20 loaves)', 'price' => 12000, 'estimated_hours' => 7],
        ];

        $this->tierMap['drinks-cocktail-service'] = [
            ['name' => 'Small event (20 guests)', 'price' => 15000, 'estimated_hours' => 3],
            ['name' => 'Medium event (50 guests)', 'price' => 30000, 'estimated_hours' => 5],
            ['name' => 'Large event (100+ guests)', 'price' => 60000, 'estimated_hours' => 8],
        ];

        // -------------------------------------------------------------
        // TUTORING & TRAINING
        // -------------------------------------------------------------
        $this->tierMap['home-tutoring'] = [
            ['name' => 'Per session (2 hrs)', 'price' => 4000, 'estimated_hours' => 2],
            ['name' => 'Weekly (5 sessions)', 'price' => 18000, 'estimated_hours' => 10],
            ['name' => 'Monthly (20 sessions)', 'price' => 70000, 'estimated_hours' => 40],
        ];

        $this->tierMap['exam-prep'] = [
            ['name' => 'Intensive week (5 days)', 'price' => 20000, 'estimated_hours' => 10],
            ['name' => '2‑week crash course', 'price' => 38000, 'estimated_hours' => 20],
            ['name' => 'Monthly coaching', 'price' => 70000, 'estimated_hours' => 40],
        ];

        $this->tierMap['music-lessons'] = [
            ['name' => 'Per session (1 hr)', 'price' => 3000, 'estimated_hours' => 1],
            ['name' => '4 sessions/month', 'price' => 11000, 'estimated_hours' => 4],
            ['name' => '8 sessions/month', 'price' => 20000, 'estimated_hours' => 8],
        ];

        $this->tierMap['language-lessons'] = [
            ['name' => 'Per session (1.5 hrs)', 'price' => 3500, 'estimated_hours' => 1.5],
            ['name' => 'Weekly (4 sessions)', 'price' => 13000, 'estimated_hours' => 6],
            ['name' => 'Monthly (16 sessions)', 'price' => 50000, 'estimated_hours' => 24],
        ];

        $this->tierMap['computer-training'] = [
            ['name' => 'Per session (2 hrs)', 'price' => 4000, 'estimated_hours' => 2],
            ['name' => 'Weekly (3 sessions)', 'price' => 11000, 'estimated_hours' => 6],
            ['name' => 'Monthly (12 sessions)', 'price' => 40000, 'estimated_hours' => 24],
        ];

        $this->tierMap['fitness-training'] = [
            ['name' => 'Per session (1 hr)', 'price' => 2500, 'estimated_hours' => 1],
            ['name' => 'Weekly (3 sessions)', 'price' => 7000, 'estimated_hours' => 3],
            ['name' => 'Monthly (12 sessions)', 'price' => 25000, 'estimated_hours' => 12],
        ];

        // -------------------------------------------------------------
        // CAREGIVING
        // -------------------------------------------------------------
        $this->tierMap['babysitting'] = [
            ['name' => 'Half day (4 hrs)', 'price' => 5000, 'estimated_hours' => 4],
            ['name' => 'Full day (8 hrs)', 'price' => 9000, 'estimated_hours' => 8],
            ['name' => 'Overnight (12 hrs)', 'price' => 12000, 'estimated_hours' => 12],
        ];

        $this->tierMap['nanny-service'] = [
            ['name' => 'Daily (8 hrs)', 'price' => 10000, 'estimated_hours' => 8],
            ['name' => 'Weekly (5 days)', 'price' => 40000, 'estimated_hours' => 40],
            ['name' => 'Monthly (live‑out)', 'price' => 150000, 'estimated_hours' => 160],
        ];

        $this->tierMap['elderly-care'] = [
            ['name' => 'Half day (4 hrs)', 'price' => 6000, 'estimated_hours' => 4],
            ['name' => 'Full day (8 hrs)', 'price' => 11000, 'estimated_hours' => 8],
            ['name' => 'Overnight (12 hrs)', 'price' => 16000, 'estimated_hours' => 12],
        ];

        $this->tierMap['home-assistance-casual'] = [
            ['name' => 'Half day (4 hrs)', 'price' => 5000, 'estimated_hours' => 4],
            ['name' => 'Full day (8 hrs)', 'price' => 8000, 'estimated_hours' => 8],
        ];

        // -------------------------------------------------------------
        // PLUMBING & WATER
        // -------------------------------------------------------------
        $this->tierMap['leak-repair'] = [
            ['name' => 'Simple leak (accessible)', 'price' => 4000, 'estimated_hours' => 1.5],
            ['name' => 'Complex leak (wall/floor)', 'price' => 10000, 'estimated_hours' => 3],
        ];

        $this->tierMap['burst-pipe-repair'] = [
            ['name' => 'Minor burst (PVC)', 'price' => 8000, 'estimated_hours' => 3],
            ['name' => 'Major burst (galvanised/copper)', 'price' => 18000, 'estimated_hours' => 5],
        ];

        $this->tierMap['toilet-repair-installation'] = [
            ['name' => 'Repair (flush / fill valve)', 'price' => 5000, 'estimated_hours' => 1.5],
            ['name' => 'Installation (new WC)', 'price' => 12000, 'estimated_hours' => 3],
        ];

        $this->tierMap['sink-tap-installation'] = [
            ['name' => 'Tap replacement', 'price' => 3000, 'estimated_hours' => 1],
            ['name' => 'New sink + tap installation', 'price' => 10000, 'estimated_hours' => 3],
        ];

        $this->tierMap['shower-installation'] = [
            ['name' => 'Shower head replacement', 'price' => 3000, 'estimated_hours' => 1],
            ['name' => 'Full shower system', 'price' => 15000, 'estimated_hours' => 4],
        ];

        $this->tierMap['water-heater-installation'] = [
            ['name' => 'Instant heater (single point)', 'price' => 15000, 'estimated_hours' => 3],
            ['name' => 'Storage heater (multi‑point)', 'price' => 25000, 'estimated_hours' => 5],
        ];

        $this->tierMap['borehole-repair'] = [
            ['name' => 'Minor repair (switch / capacitor)', 'price' => 15000, 'estimated_hours' => 3],
            ['name' => 'Major repair (pump replacement)', 'price' => 60000, 'estimated_hours' => 6],
        ];

        $this->tierMap['water-tank-installation'] = [
            ['name' => 'Small tank (500L)', 'price' => 20000, 'estimated_hours' => 4],
            ['name' => 'Large tank (1500L+)', 'price' => 40000, 'estimated_hours' => 6],
        ];

        $this->tierMap['pipe-replacement'] = [
            ['name' => 'Single pipe run', 'price' => 8000, 'estimated_hours' => 3],
            ['name' => 'Whole house repipe', 'price' => 80000, 'estimated_hours' => 16],
        ];

        $this->tierMap['water-pump-booster-installation'] = [
            ['name' => 'Basic booster pump install', 'price' => 15000, 'estimated_hours' => 3],
            ['name' => 'Solar pump system setup', 'price' => 50000, 'estimated_hours' => 6],
        ];

        // -------------------------------------------------------------
        // ELECTRICAL
        // -------------------------------------------------------------
        $this->tierMap['house-wiring'] = [
            ['name' => '1-2 Bedroom flat', 'price' => 150000, 'estimated_hours' => 40],
            ['name' => '3-4 Bedroom flat', 'price' => 250000, 'estimated_hours' => 60],
            ['name' => 'Duplex / full house', 'price' => 450000, 'estimated_hours' => 100],
        ];

        $this->tierMap['fault-detection-repair'] = [
            ['name' => 'Diagnosis only', 'price' => 5000, 'estimated_hours' => 1],
            ['name' => 'Diagnosis + minor repair', 'price' => 10000, 'estimated_hours' => 2],
        ];

        $this->tierMap['socket-switch-installation'] = [
            ['name' => '1-2 points', 'price' => 4000, 'estimated_hours' => 1],
            ['name' => '5 points', 'price' => 10000, 'estimated_hours' => 2.5],
        ];

        $this->tierMap['lighting-installation'] = [
            ['name' => 'Single fixture', 'price' => 4000, 'estimated_hours' => 1],
            ['name' => 'Multiple (5+ lights)', 'price' => 15000, 'estimated_hours' => 4],
        ];

        $this->tierMap['generator-servicing-installation'] = [
            ['name' => 'Servicing (small gen)', 'price' => 8000, 'estimated_hours' => 2],
            ['name' => 'Installation (new gen)', 'price' => 25000, 'estimated_hours' => 4],
        ];

        $this->tierMap['generator-repair-overhaul'] = [
            ['name' => 'Minor repair (coil/carburetor)', 'price' => 10000, 'estimated_hours' => 3],
            ['name' => 'Major overhaul (engine/alternator)', 'price' => 30000, 'estimated_hours' => 6],
        ];

        $this->tierMap['inverter-installation'] = [
            ['name' => '1-2 kVA system', 'price' => 30000, 'estimated_hours' => 4],
            ['name' => '3.5-5 kVA system', 'price' => 50000, 'estimated_hours' => 6],
        ];

        $this->tierMap['solar-panel-installation'] = [
            ['name' => 'Small (1-2 panels)', 'price' => 60000, 'estimated_hours' => 8],
            ['name' => 'Medium (4-6 panels)', 'price' => 150000, 'estimated_hours' => 16],
            ['name' => 'Large (10+ panels)', 'price' => 350000, 'estimated_hours' => 32],
        ];

        $this->tierMap['electrical-maintenance'] = [
            ['name' => 'Routine check', 'price' => 8000, 'estimated_hours' => 2],
            ['name' => 'Full inspection & minor fixes', 'price' => 20000, 'estimated_hours' => 4],
        ];

        // -------------------------------------------------------------
        // HOME & KITCHEN APPLIANCES
        // -------------------------------------------------------------
        $this->tierMap['ac-installation'] = [
            ['name' => 'Split unit (1 HP)', 'price' => 20000, 'estimated_hours' => 4],
            ['name' => 'Split unit (2 HP)', 'price' => 25000, 'estimated_hours' => 4],
            ['name' => 'Multiple units (3+)', 'price' => 60000, 'estimated_hours' => 8],
        ];

        $this->tierMap['ac-servicing-gas-refill'] = [
            ['name' => 'Servicing only', 'price' => 8000, 'estimated_hours' => 2],
            ['name' => 'Servicing + gas refill', 'price' => 15000, 'estimated_hours' => 2.5],
        ];

        $this->tierMap['fridge-freezer-repair'] = [
            ['name' => 'Diagnosis + minor fix', 'price' => 8000, 'estimated_hours' => 2],
            ['name' => 'Compressor / gas refill', 'price' => 20000, 'estimated_hours' => 3],
            ['name' => 'Complete overhaul', 'price' => 35000, 'estimated_hours' => 5],
        ];

        $this->tierMap['washing-machine-repair'] = [
            ['name' => 'Diagnosis + minor fix', 'price' => 8000, 'estimated_hours' => 2],
            ['name' => 'Motor / major repair', 'price' => 20000, 'estimated_hours' => 3],
        ];

        $this->tierMap['microwave-repair'] = [
            ['name' => 'Diagnosis + minor fix', 'price' => 5000, 'estimated_hours' => 1.5],
            ['name' => 'Magnetron replacement', 'price' => 12000, 'estimated_hours' => 2],
        ];

        $this->tierMap['fan-repair'] = [
            ['name' => 'Ceiling fan repair', 'price' => 4000, 'estimated_hours' => 1.5],
            ['name' => 'Standing / table fan', 'price' => 3000, 'estimated_hours' => 1],
        ];

        $this->tierMap['tv-repair'] = [
            ['name' => 'Diagnosis + minor fix', 'price' => 8000, 'estimated_hours' => 2],
            ['name' => 'Screen / mainboard repair', 'price' => 25000, 'estimated_hours' => 4],
        ];

        // -------------------------------------------------------------
        // CARPENTRY & FURNITURE
        // -------------------------------------------------------------
        $this->tierMap['furniture-making'] = [
            ['name' => 'Simple chair / stool', 'price' => 15000, 'estimated_hours' => 8],
            ['name' => 'Bed frame (standard)', 'price' => 60000, 'estimated_hours' => 24],
            ['name' => 'Wardrobe (custom)', 'price' => 120000, 'estimated_hours' => 48],
        ];

        $this->tierMap['furniture-repair'] = [
            ['name' => 'Minor fix (loose joint)', 'price' => 5000, 'estimated_hours' => 2],
            ['name' => 'Major repair (broken leg)', 'price' => 15000, 'estimated_hours' => 5],
        ];

        $this->tierMap['sofa-upholstery-repair'] = [
            ['name' => 'Re‑stuff cushion', 'price' => 8000, 'estimated_hours' => 3],
            ['name' => 'Full re‑upholstery (standard sofa)', 'price' => 35000, 'estimated_hours' => 12],
            ['name' => 'Leather / fabric repair', 'price' => 12000, 'estimated_hours' => 4],
        ];

        $this->tierMap['wardrobe-installation'] = [
            ['name' => 'Standard (flat pack)', 'price' => 15000, 'estimated_hours' => 4],
            ['name' => 'Custom built‑in', 'price' => 40000, 'estimated_hours' => 8],
        ];

        $this->tierMap['kitchen-cabinet-installation'] = [
            ['name' => 'Small kitchen', 'price' => 40000, 'estimated_hours' => 12],
            ['name' => 'Full kitchen', 'price' => 80000, 'estimated_hours' => 24],
        ];

        $this->tierMap['bed-frame-making'] = [
            ['name' => 'Single size', 'price' => 30000, 'estimated_hours' => 12],
            ['name' => 'Double / Queen', 'price' => 50000, 'estimated_hours' => 18],
            ['name' => 'King size', 'price' => 70000, 'estimated_hours' => 24],
        ];

        $this->tierMap['door-installation'] = [
            ['name' => 'Single door', 'price' => 12000, 'estimated_hours' => 3],
            ['name' => 'Double doors', 'price' => 20000, 'estimated_hours' => 5],
        ];

        $this->tierMap['lock-installation'] = [
            ['name' => 'Standard lock', 'price' => 3000, 'estimated_hours' => 1],
            ['name' => 'Mortise / security lock', 'price' => 7000, 'estimated_hours' => 2],
        ];

        $this->tierMap['curtain-blind-installation'] = [
            ['name' => '1-2 windows', 'price' => 5000, 'estimated_hours' => 2],
            ['name' => 'Whole flat (5+ windows)', 'price' => 15000, 'estimated_hours' => 5],
        ];

        // -------------------------------------------------------------
        // WELDING & FABRICATION
        // -------------------------------------------------------------
        $this->tierMap['gate-fabrication'] = [
            ['name' => 'Single swing gate', 'price' => 80000, 'estimated_hours' => 20],
            ['name' => 'Double gate / sliding', 'price' => 150000, 'estimated_hours' => 40],
        ];

        $this->tierMap['window-burglar-proof'] = [
            ['name' => 'Per window', 'price' => 15000, 'estimated_hours' => 4],
            ['name' => 'Whole house', 'price' => 120000, 'estimated_hours' => 30],
        ];

        $this->tierMap['staircase-railing'] = [
            ['name' => 'Per metre', 'price' => 25000, 'estimated_hours' => 6],
            ['name' => 'Full staircase', 'price' => 150000, 'estimated_hours' => 30],
        ];

        $this->tierMap['metal-door-repair'] = [
            ['name' => 'Minor welding', 'price' => 8000, 'estimated_hours' => 2],
            ['name' => 'Major repair / panel replacement', 'price' => 20000, 'estimated_hours' => 5],
        ];

        $this->tierMap['general-welding'] = [
            ['name' => 'Small job (1 hr)', 'price' => 3000, 'estimated_hours' => 1],
            ['name' => 'Half day', 'price' => 10000, 'estimated_hours' => 4],
            ['name' => 'Full day', 'price' => 20000, 'estimated_hours' => 8],
        ];

        $this->tierMap['tank-stand-fabrication'] = [
            ['name' => 'Small (500L tank)', 'price' => 30000, 'estimated_hours' => 8],
            ['name' => 'Large (1500L+ tank)', 'price' => 60000, 'estimated_hours' => 16],
        ];

        // -------------------------------------------------------------
        // LEATHER WORKS
        // -------------------------------------------------------------
        $this->tierMap['shoe-sandal-making'] = [
            ['name' => 'Basic leather sandal', 'price' => 15000, 'estimated_hours' => 8],
            ['name' => 'Custom shoe', 'price' => 35000, 'estimated_hours' => 16],
        ];

        $this->tierMap['shoe-repair-restoration'] = [
            ['name' => 'Sole replacement', 'price' => 5000, 'estimated_hours' => 2],
            ['name' => 'Full restoration', 'price' => 12000, 'estimated_hours' => 4],
        ];

        $this->tierMap['bag-accessory-making'] = [
            ['name' => 'Small wallet / purse', 'price' => 8000, 'estimated_hours' => 4],
            ['name' => 'Leather handbag', 'price' => 25000, 'estimated_hours' => 12],
            ['name' => 'Belt', 'price' => 5000, 'estimated_hours' => 2],
        ];

        $this->tierMap['bag-accessory-repair'] = [
            ['name' => 'Stitching / zipper', 'price' => 4000, 'estimated_hours' => 1.5],
            ['name' => 'Handle / strap replacement', 'price' => 8000, 'estimated_hours' => 2],
        ];

        $this->tierMap['traditional-footwear'] = [
            ['name' => 'Akala / local slippers', 'price' => 8000, 'estimated_hours' => 6],
            ['name' => 'Custom traditional sandals', 'price' => 18000, 'estimated_hours' => 12],
        ];

        // -------------------------------------------------------------
        // PAINTING & FINISHING
        // -------------------------------------------------------------
        $this->tierMap['decorative-finishing'] = [
            ['name' => 'Feature wall', 'price' => 15000, 'estimated_hours' => 4],
            ['name' => 'Whole room', 'price' => 40000, 'estimated_hours' => 12],
        ];

        $this->tierMap['interior-painting'] = [
            ['name' => 'Single room', 'price' => 20000, 'estimated_hours' => 6],
            ['name' => '2-3 bedroom flat', 'price' => 80000, 'estimated_hours' => 24],
            ['name' => 'Duplex', 'price' => 200000, 'estimated_hours' => 60],
        ];

        $this->tierMap['exterior-painting'] = [
            ['name' => 'Bungalow', 'price' => 150000, 'estimated_hours' => 40],
            ['name' => 'Storey building', 'price' => 350000, 'estimated_hours' => 80],
        ];

        $this->tierMap['pop-ceiling-installation'] = [
            ['name' => 'Per square metre', 'price' => 3500, 'estimated_hours' => 0.5],
            ['name' => 'Standard room', 'price' => 60000, 'estimated_hours' => 16],
        ];

        $this->tierMap['screeding'] = [
            ['name' => 'Per square metre', 'price' => 1500, 'estimated_hours' => 0.25],
        ];

        $this->tierMap['wall-finishing'] = [
            ['name' => 'Per wall', 'price' => 5000, 'estimated_hours' => 2],
            ['name' => 'Whole room', 'price' => 20000, 'estimated_hours' => 8],
        ];

        $this->tierMap['wallpaper-installation'] = [
            ['name' => 'Per roll', 'price' => 3000, 'estimated_hours' => 1],
            ['name' => 'Whole room', 'price' => 25000, 'estimated_hours' => 8],
        ];

        $this->tierMap['tiling'] = [
            ['name' => 'Per square metre', 'price' => 2000, 'estimated_hours' => 0.5],
            ['name' => 'Bathroom (small)', 'price' => 30000, 'estimated_hours' => 12],
            ['name' => 'Living room (large)', 'price' => 80000, 'estimated_hours' => 30],
        ];

        $this->tierMap['carpet-rug-fitting'] = [
            ['name' => 'Small rug (2x3 ft)', 'price' => 3000, 'estimated_hours' => 1],
            ['name' => 'Medium carpet (room)', 'price' => 12000, 'estimated_hours' => 3],
            ['name' => 'Wall‑to‑wall carpet (full flat)', 'price' => 35000, 'estimated_hours' => 6],
        ];

        // -------------------------------------------------------------
        // MASONRY & BRICKLAYING
        // -------------------------------------------------------------
        $this->tierMap['block-laying'] = [
            ['name' => 'Per 100 blocks', 'price' => 8000, 'estimated_hours' => 8],
        ];

        $this->tierMap['plastering'] = [
            ['name' => 'Per square metre', 'price' => 1000, 'estimated_hours' => 0.25],
        ];

        $this->tierMap['concrete-work'] = [
            ['name' => 'Small slab (2x2m)', 'price' => 30000, 'estimated_hours' => 6],
            ['name' => 'Large foundation', 'price' => 150000, 'estimated_hours' => 24],
        ];

        $this->tierMap['foundation-repair'] = [
            ['name' => 'Minor crack', 'price' => 20000, 'estimated_hours' => 4],
            ['name' => 'Major structural', 'price' => 100000, 'estimated_hours' => 16],
        ];

        $this->tierMap['fence-construction'] = [
            ['name' => 'Per metre (block)', 'price' => 25000, 'estimated_hours' => 4],
        ];

        $this->tierMap['interlock-paving'] = [
            ['name' => 'Per square metre', 'price' => 3500, 'estimated_hours' => 1],
        ];

        // -------------------------------------------------------------
        // GARDEN & OUTDOOR
        // -------------------------------------------------------------
        $this->tierMap['grass-cutting'] = [
            ['name' => 'Small compound', 'price' => 3000, 'estimated_hours' => 1.5],
            ['name' => 'Large compound', 'price' => 7000, 'estimated_hours' => 3],
        ];

        $this->tierMap['gardening'] = [
            ['name' => 'Basic weeding / trimming', 'price' => 5000, 'estimated_hours' => 2],
            ['name' => 'Full garden makeover', 'price' => 20000, 'estimated_hours' => 8],
        ];

        $this->tierMap['weed-control'] = [
            ['name' => 'Small area', 'price' => 3000, 'estimated_hours' => 1],
            ['name' => 'Large field', 'price' => 10000, 'estimated_hours' => 4],
        ];

        $this->tierMap['pool-cleaning'] = [
            ['name' => 'Per visit', 'price' => 10000, 'estimated_hours' => 2],
            ['name' => 'Monthly (4 visits)', 'price' => 35000, 'estimated_hours' => 8],
        ];

        $this->tierMap['gutter-cleaning'] = [
            ['name' => 'Small house', 'price' => 5000, 'estimated_hours' => 2],
            ['name' => 'Large house / duplex', 'price' => 12000, 'estimated_hours' => 4],
        ];

        $this->tierMap['fumigation'] = [
            ['name' => '1-2 bedroom flat', 'price' => 15000, 'estimated_hours' => 2],
            ['name' => '3-4 bedroom', 'price' => 25000, 'estimated_hours' => 3],
            ['name' => 'Duplex / whole building', 'price' => 50000, 'estimated_hours' => 5],
        ];

        // -------------------------------------------------------------
        // DRIVING SERVICES
        // -------------------------------------------------------------
        $this->tierMap['personal-driver'] = [
            ['name' => 'Per hour', 'price' => 2000, 'estimated_hours' => 1],
            ['name' => 'Half day (4 hrs)', 'price' => 7000, 'estimated_hours' => 4],
            ['name' => 'Full day (8 hrs)', 'price' => 12000, 'estimated_hours' => 8],
        ];

        $this->tierMap['errand-driver'] = [
            ['name' => 'Single errand', 'price' => 3000, 'estimated_hours' => 1.5],
            ['name' => 'Multiple stops (half day)', 'price' => 6000, 'estimated_hours' => 3],
        ];

        $this->tierMap['airport-pickup-dropoff'] = [
            ['name' => 'Local airport (Lagos/Abuja)', 'price' => 8000, 'estimated_hours' => 2],
            ['name' => 'Interstate', 'price' => 30000, 'estimated_hours' => 4],
        ];

        // -------------------------------------------------------------
        // AUTOMOTIVE CARE
        // -------------------------------------------------------------
        $this->tierMap['car-wash'] = [
            ['name' => 'Exterior only', 'price' => 1500, 'estimated_hours' => 0.5],
            ['name' => 'Full wash (in & out)', 'price' => 3000, 'estimated_hours' => 1],
        ];

        $this->tierMap['car-detailing'] = [
            ['name' => 'Basic detailing', 'price' => 15000, 'estimated_hours' => 3],
            ['name' => 'Premium detailing', 'price' => 30000, 'estimated_hours' => 6],
        ];

        $this->tierMap['battery-jumpstart'] = [
            ['name' => 'On‑site jumpstart', 'price' => 3000, 'estimated_hours' => 0.5],
        ];

        $this->tierMap['tyre-change'] = [
            ['name' => 'Single tyre', 'price' => 2000, 'estimated_hours' => 0.5],
            ['name' => 'All 4 tyres', 'price' => 6000, 'estimated_hours' => 1.5],
        ];

        $this->tierMap['vulcanizer-tyre-repair-inflation'] = [
            ['name' => 'Puncture repair', 'price' => 1000, 'estimated_hours' => 0.5],
            ['name' => 'Tyre inflation (all 4)', 'price' => 200, 'estimated_hours' => 0.5],
        ];

        $this->tierMap['basic-car-diagnosis'] = [
            ['name' => 'OBD scan + report', 'price' => 5000, 'estimated_hours' => 1],
        ];

        $this->tierMap['oil-change-service'] = [
            ['name' => 'Oil + filter change', 'price' => 5000, 'estimated_hours' => 1],
        ];

        // -------------------------------------------------------------
        // BEAUTY & GROOMING
        // -------------------------------------------------------------
        $this->tierMap['barbing'] = [
            ['name' => 'Standard haircut', 'price' => 1500, 'estimated_hours' => 0.5],
            ['name' => 'Haircut + beard trim', 'price' => 2500, 'estimated_hours' => 1],
            ['name' => 'Kids cut', 'price' => 1000, 'estimated_hours' => 0.5],
        ];

        $this->tierMap['makeup'] = [
            ['name' => 'Everyday / natural', 'price' => 5000, 'estimated_hours' => 1],
            ['name' => 'Glam / party', 'price' => 10000, 'estimated_hours' => 2],
        ];

        $this->tierMap['bridal-makeup'] = [
            ['name' => 'Bridal only', 'price' => 25000, 'estimated_hours' => 2.5],
            ['name' => 'Bridal + bridesmaids', 'price' => 50000, 'estimated_hours' => 5],
        ];

        $this->tierMap['hair-styling'] = [
            ['name' => 'Basic styling', 'price' => 3000, 'estimated_hours' => 1],
            ['name' => 'Braids / cornrows', 'price' => 8000, 'estimated_hours' => 4],
            ['name' => 'Weave / wig install', 'price' => 10000, 'estimated_hours' => 3],
        ];

        $this->tierMap['hair-treatment'] = [
            ['name' => 'Deep conditioning', 'price' => 5000, 'estimated_hours' => 1.5],
            ['name' => 'Protein treatment', 'price' => 8000, 'estimated_hours' => 2],
        ];

        $this->tierMap['manicure-pedicure'] = [
            ['name' => 'Manicure only', 'price' => 3000, 'estimated_hours' => 1],
            ['name' => 'Pedicure only', 'price' => 4000, 'estimated_hours' => 1],
            ['name' => 'Both', 'price' => 6000, 'estimated_hours' => 2],
        ];

        $this->tierMap['nail-extensions-fixing'] = [
            ['name' => 'Acrylic full set', 'price' => 6000, 'estimated_hours' => 2],
            ['name' => 'Gel extensions', 'price' => 8000, 'estimated_hours' => 2.5],
            ['name' => 'Repair (single nail)', 'price' => 1500, 'estimated_hours' => 0.5],
        ];

        $this->tierMap['gele-tying'] = [
            ['name' => 'Standard gele', 'price' => 3000, 'estimated_hours' => 0.5],
            ['name' => 'Premium / Avant‑garde', 'price' => 7000, 'estimated_hours' => 1],
        ];

        $this->tierMap['eyelash-extensions'] = [
            ['name' => 'Classic set', 'price' => 5000, 'estimated_hours' => 1.5],
            ['name' => 'Volume set', 'price' => 10000, 'estimated_hours' => 2.5],
        ];

        $this->tierMap['waxing'] = [
            ['name' => 'Eyebrows', 'price' => 1500, 'estimated_hours' => 0.5],
            ['name' => 'Full face', 'price' => 3000, 'estimated_hours' => 1],
            ['name' => 'Full body', 'price' => 15000, 'estimated_hours' => 3],
        ];

        // -------------------------------------------------------------
        // TAILORING & FASHION
        // -------------------------------------------------------------
        $this->tierMap['quick-clothes-fixing'] = [
            ['name' => 'Hem / button', 'price' => 2000, 'estimated_hours' => 0.5],
            ['name' => 'Multiple alterations', 'price' => 5000, 'estimated_hours' => 1.5],
        ];

        $this->tierMap['general-tailoring'] = [
            ['name' => 'Simple top / skirt', 'price' => 5000, 'estimated_hours' => 3],
            ['name' => 'Trouser / shirt', 'price' => 7000, 'estimated_hours' => 4],
        ];

        $this->tierMap['native-wear-ankara'] = [
            ['name' => 'Ankara top & wrapper', 'price' => 8000, 'estimated_hours' => 5],
            ['name' => 'Ankara gown', 'price' => 12000, 'estimated_hours' => 8],
        ];

        $this->tierMap['african-wear-agbada-kaftan'] = [
            ['name' => 'Kaftan (simple)', 'price' => 15000, 'estimated_hours' => 6],
            ['name' => 'Agbada (full set)', 'price' => 35000, 'estimated_hours' => 16],
        ];

        $this->tierMap['bridal-wear'] = [
            ['name' => 'Bridal gown (simple)', 'price' => 50000, 'estimated_hours' => 20],
            ['name' => 'Bridal gown (luxury)', 'price' => 150000, 'estimated_hours' => 40],
            ['name' => 'Aso‑ebi (per person)', 'price' => 12000, 'estimated_hours' => 5],
        ];

        $this->tierMap['uniform-sewing'] = [
            ['name' => 'Per piece (simple)', 'price' => 4000, 'estimated_hours' => 2],
            ['name' => 'Bulk (10+ pieces)', 'price' => 35000, 'estimated_hours' => 16],
        ];

        // -------------------------------------------------------------
        // EVENT SERVICES
        // -------------------------------------------------------------
        $this->tierMap['dj-services'] = [
            ['name' => 'Small event (4 hrs)', 'price' => 50000, 'estimated_hours' => 4],
            ['name' => 'Wedding / large event', 'price' => 150000, 'estimated_hours' => 8],
        ];

        $this->tierMap['mc-services'] = [
            ['name' => 'Small event', 'price' => 30000, 'estimated_hours' => 3],
            ['name' => 'Wedding / corporate', 'price' => 100000, 'estimated_hours' => 6],
        ];

        $this->tierMap['event-decoration'] = [
            ['name' => 'Small party', 'price' => 40000, 'estimated_hours' => 6],
            ['name' => 'Wedding decoration', 'price' => 200000, 'estimated_hours' => 16],
        ];

        $this->tierMap['sound-system-setup'] = [
            ['name' => 'Small system', 'price' => 20000, 'estimated_hours' => 2],
            ['name' => 'Full PA system', 'price' => 50000, 'estimated_hours' => 4],
        ];

        $this->tierMap['singing-ushering-services'] = [
            ['name' => 'Ushering (per person/day)', 'price' => 5000, 'estimated_hours' => 6],
            ['name' => 'Live singing (per performance)', 'price' => 30000, 'estimated_hours' => 1],
        ];

        // -------------------------------------------------------------
        // PHOTOGRAPHY & VIDEO
        // -------------------------------------------------------------
        $this->tierMap['portrait-photography'] = [
            ['name' => 'Studio session (1 hr)', 'price' => 10000, 'estimated_hours' => 1],
            ['name' => 'Outdoor session', 'price' => 20000, 'estimated_hours' => 2],
        ];

        $this->tierMap['event-photography'] = [
            ['name' => 'Small event (2 hrs)', 'price' => 30000, 'estimated_hours' => 2],
            ['name' => 'Full day wedding', 'price' => 150000, 'estimated_hours' => 8],
        ];

        $this->tierMap['passport-photograph'] = [
            ['name' => 'Digital + 4 prints', 'price' => 1500, 'estimated_hours' => 0.5],
        ];

        $this->tierMap['event-videography'] = [
            ['name' => 'Small event (2 hrs)', 'price' => 40000, 'estimated_hours' => 2],
            ['name' => 'Full day wedding', 'price' => 200000, 'estimated_hours' => 8],
        ];

        $this->tierMap['video-editing'] = [
            ['name' => 'Basic edit (social media)', 'price' => 10000, 'estimated_hours' => 2],
            ['name' => 'Full wedding film', 'price' => 80000, 'estimated_hours' => 16],
        ];

        // -------------------------------------------------------------
        // PRINTING & FRAMING
        // -------------------------------------------------------------
        $this->tierMap['digital-document-printing'] = [
            ['name' => 'Small (1-50 copies)', 'price' => 2000, 'estimated_hours' => 0.5],
            ['name' => 'Medium (50-200 copies)', 'price' => 5000, 'estimated_hours' => 1.5],
            ['name' => 'Large (200-500 copies)', 'price' => 12000, 'estimated_hours' => 3],
            ['name' => 'Bulk (500+ copies)', 'price' => 25000, 'estimated_hours' => 5],
        ];

        $this->tierMap['large-format-printing'] = [
            ['name' => 'Small banner (3x4 ft)', 'price' => 4000, 'estimated_hours' => 1],
            ['name' => 'Medium banner (4x8 ft)', 'price' => 8000, 'estimated_hours' => 2],
            ['name' => 'Large banner (6x12 ft)', 'price' => 15000, 'estimated_hours' => 3],
            ['name' => 'Multiple banners (3+)', 'price' => 25000, 'estimated_hours' => 5],
        ];

        $this->tierMap['screen-printing'] = [
            ['name' => 'Small run (10-20 pieces)', 'price' => 15000, 'estimated_hours' => 4],
            ['name' => 'Medium run (50 pieces)', 'price' => 35000, 'estimated_hours' => 8],
            ['name' => 'Large run (100+ pieces)', 'price' => 60000, 'estimated_hours' => 14],
        ];

        $this->tierMap['photocopy-lamination-id-card'] = [
            ['name' => 'Small (1-20 copies)', 'price' => 1500, 'estimated_hours' => 0.5],
            ['name' => 'Medium (20-100 copies)', 'price' => 3000, 'estimated_hours' => 1],
            ['name' => 'Bulk (100+ copies)', 'price' => 6000, 'estimated_hours' => 2],
        ];

        $this->tierMap['binding-finishing'] = [
            ['name' => 'Single document (spiral)', 'price' => 2000, 'estimated_hours' => 0.5],
            ['name' => 'Bulk (5-10 documents)', 'price' => 6000, 'estimated_hours' => 2],
            ['name' => 'Project / thesis (multiple copies)', 'price' => 12000, 'estimated_hours' => 4],
        ];

        $this->tierMap['vinyl-wall-decal-printing'] = [
            ['name' => 'Small decal (1-2 sq ft)', 'price' => 3000, 'estimated_hours' => 1],
            ['name' => 'Medium wall (10 sq ft)', 'price' => 12000, 'estimated_hours' => 3],
            ['name' => 'Full wall / shop branding', 'price' => 35000, 'estimated_hours' => 8],
        ];

        $this->tierMap['picture-canvas-photo-framing'] = [
            ['name' => 'Small (A4/A3)', 'price' => 3000, 'estimated_hours' => 1.5],
            ['name' => 'Medium (20x24 inch)', 'price' => 6000, 'estimated_hours' => 3],
            ['name' => 'Large (30x40 inch and above)', 'price' => 12000, 'estimated_hours' => 5],
            ['name' => 'Canvas stretching only', 'price' => 4000, 'estimated_hours' => 2],
        ];

        $this->tierMap['certificate-document-framing'] = [
            ['name' => 'Single certificate (A4)', 'price' => 3000, 'estimated_hours' => 1],
            ['name' => 'Multiple (3-5 certificates)', 'price' => 8000, 'estimated_hours' => 3],
            ['name' => 'Bulk (10+ certificates)', 'price' => 18000, 'estimated_hours' => 5],
        ];

        $this->tierMap['mirror-framing-installation'] = [
            ['name' => 'Small mirror (up to 2 ft)', 'price' => 6000, 'estimated_hours' => 3],
            ['name' => 'Medium mirror (3-5 ft)', 'price' => 12000, 'estimated_hours' => 5],
            ['name' => 'Large / wall mirror', 'price' => 25000, 'estimated_hours' => 8],
        ];

        $this->tierMap['event-signage-framing'] = [
            ['name' => 'Single welcome board', 'price' => 8000, 'estimated_hours' => 3],
            ['name' => 'Set (welcome board + table plan + easel)', 'price' => 20000, 'estimated_hours' => 6],
            ['name' => 'Full event package', 'price' => 50000, 'estimated_hours' => 12],
        ];

        $this->tierMap['frame-repair-glass-replacement'] = [
            ['name' => 'Glass replacement (small)', 'price' => 2000, 'estimated_hours' => 0.5],
            ['name' => 'Glass replacement (large)', 'price' => 4000, 'estimated_hours' => 1],
            ['name' => 'Full frame repair + glass', 'price' => 5000, 'estimated_hours' => 1.5],
        ];

        // -------------------------------------------------------------
        // TECH & SUPPORT
        // -------------------------------------------------------------
        $this->tierMap['phone-repair'] = [
            ['name' => 'Screen replacement (budget)', 'price' => 15000, 'estimated_hours' => 1.5],
            ['name' => 'Battery replacement', 'price' => 8000, 'estimated_hours' => 1],
            ['name' => 'Charging port fix', 'price' => 10000, 'estimated_hours' => 1.5],
        ];

        $this->tierMap['internet-wifi-setup'] = [
            ['name' => 'Router configuration', 'price' => 5000, 'estimated_hours' => 1],
            ['name' => 'Whole home WiFi setup', 'price' => 15000, 'estimated_hours' => 3],
        ];

        $this->tierMap['smart-tv-installation'] = [
            ['name' => 'Wall mount + setup', 'price' => 8000, 'estimated_hours' => 1.5],
        ];

        $this->tierMap['software-os-installation'] = [
            ['name' => 'Windows / macOS install', 'price' => 5000, 'estimated_hours' => 1.5],
            ['name' => 'Software suite (Office, etc.)', 'price' => 3000, 'estimated_hours' => 1],
        ];

        $this->tierMap['phone-flashing-data-recovery'] = [
            ['name' => 'Flashing / unlock', 'price' => 5000, 'estimated_hours' => 1.5],
            ['name' => 'Data recovery (basic)', 'price' => 10000, 'estimated_hours' => 2],
        ];

        $this->tierMap['laptop-repair'] = [
            ['name' => 'Diagnosis + minor fix', 'price' => 8000, 'estimated_hours' => 2],
            ['name' => 'Screen / keyboard replacement', 'price' => 20000, 'estimated_hours' => 3],
            ['name' => 'Motherboard repair', 'price' => 30000, 'estimated_hours' => 4],
        ];

        $this->tierMap['cctv-installation'] = [
            ['name' => '2 cameras', 'price' => 50000, 'estimated_hours' => 6],
            ['name' => '4 cameras', 'price' => 90000, 'estimated_hours' => 10],
            ['name' => '8 cameras', 'price' => 180000, 'estimated_hours' => 16],
        ];

        $this->tierMap['satellite-dstv-installation'] = [
            ['name' => 'New installation', 'price' => 10000, 'estimated_hours' => 2],
            ['name' => 'Relocation / repair', 'price' => 5000, 'estimated_hours' => 1.5],
        ];

        // -------------------------------------------------------------
        // MOVING & LABOUR
        // -------------------------------------------------------------
        $this->tierMap['house-moving'] = [
            ['name' => 'Studio / 1 bedroom', 'price' => 30000, 'estimated_hours' => 4],
            ['name' => '2-3 bedroom', 'price' => 60000, 'estimated_hours' => 8],
            ['name' => '4+ bedroom', 'price' => 120000, 'estimated_hours' => 16],
        ];

        $this->tierMap['furniture-moving'] = [
            ['name' => 'Single item', 'price' => 5000, 'estimated_hours' => 1],
            ['name' => 'Multiple items', 'price' => 20000, 'estimated_hours' => 4],
        ];

        $this->tierMap['loading-unloading'] = [
            ['name' => 'Per hour (1 labourer)', 'price' => 1500, 'estimated_hours' => 1],
            ['name' => 'Full truck', 'price' => 10000, 'estimated_hours' => 3],
        ];

        $this->tierMap['general-labour'] = [
            ['name' => 'Per hour', 'price' => 1500, 'estimated_hours' => 1],
            ['name' => 'Full day (8 hrs)', 'price' => 10000, 'estimated_hours' => 8],
        ];

        $this->tierMap['site-cleanup'] = [
            ['name' => 'Small site', 'price' => 10000, 'estimated_hours' => 3],
            ['name' => 'Large construction site', 'price' => 30000, 'estimated_hours' => 8],
        ];

        // -------------------------------------------------------------
        // CASUAL SUPPORT
        // -------------------------------------------------------------
        $this->tierMap['market-errands'] = [
            ['name' => 'Single errand', 'price' => 2000, 'estimated_hours' => 1],
            ['name' => 'Multiple errands', 'price' => 5000, 'estimated_hours' => 3],
        ];

        $this->tierMap['security-guard'] = [
            ['name' => 'Event (per shift)', 'price' => 10000, 'estimated_hours' => 8],
            ['name' => 'Compound (per night)', 'price' => 7000, 'estimated_hours' => 12],
        ];

        $this->tierMap['errand-services'] = [
            ['name' => 'Per errand', 'price' => 1500, 'estimated_hours' => 1],
            ['name' => 'Half day', 'price' => 5000, 'estimated_hours' => 4],
        ];

        $this->tierMap['home-assistance-caregiving'] = [
            ['name' => 'Half day (4 hrs)', 'price' => 5000, 'estimated_hours' => 4],
            ['name' => 'Full day (8 hrs)', 'price' => 9000, 'estimated_hours' => 8],
        ];
    }

    private function seedPackages(): void
    {
        foreach ($this->tierMap as $slug => $tiers) {
            $service = Service::where('slug', $slug)->first();
            if (! $service) {
                $this->command?->warn("Service not found for slug: {$slug}");

                continue;
            }

            foreach ($tiers as $index => $tier) {
                ServicePackage::updateOrCreate(
                    [
                        'service_id' => $service->id,
                        'name' => $tier['name'],
                    ],
                    array_merge($tier, ['sort_order' => $index, 'is_active' => true])
                );
            }
        }
    }
}
