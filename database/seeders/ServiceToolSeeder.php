<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\Tool;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ServiceToolSeeder extends Seeder
{
    private array $serviceToolMap = [];

    public function run(): void
    {
        $this->buildMap();
        $this->seedRelations();
    }

    private function buildMap(): void
    {
        // ==================== CLEANING SERVICES ====================
        $cleaningTools = [
            ['tool' => 'Vacuum Cleaner', 'required' => false, 'recommended' => true],
            ['tool' => 'Mop & Bucket', 'required' => true, 'recommended' => false],
            ['tool' => 'Broom', 'required' => true, 'recommended' => false],
            ['tool' => 'Cleaning Chemicals', 'required' => false, 'recommended' => true],
            ['tool' => 'Microfiber Cloths', 'required' => false, 'recommended' => true],
            ['tool' => 'Scrub Brush', 'required' => false, 'recommended' => true],
            ['tool' => 'Gloves', 'required' => false, 'recommended' => true],
        ];

        $this->serviceToolMap['general-house-cleaning'] = $cleaningTools;
        $this->serviceToolMap['deep-cleaning'] = $cleaningTools;
        $this->serviceToolMap['post-construction-cleaning'] = array_merge($cleaningTools, [
            ['tool' => 'Safety Goggles', 'required' => false, 'recommended' => true],
            ['tool' => 'Dust Mask', 'required' => false, 'recommended' => true],
        ]);
        $this->serviceToolMap['laundry-ironing'] = [
            ['tool' => 'Iron', 'required' => true, 'recommended' => false],
            ['tool' => 'Washing Machine', 'required' => false, 'recommended' => true],
        ];
        $this->serviceToolMap['dish-washing'] = [
            ['tool' => 'Dish Soap', 'required' => true],
            ['tool' => 'Sponge', 'required' => true],
        ];

        // ==================== COOKING & KITCHEN ====================
        $this->serviceToolMap['meal-prep-service'] = [
            ['tool' => 'Cooking Utensils', 'required' => true],
            ['tool' => 'Pots & Pans', 'required' => true],
            ['tool' => 'Knife Set', 'required' => true],
            ['tool' => 'Food Containers', 'required' => false, 'recommended' => true],
        ];
        $this->serviceToolMap['small-chops-finger-foods'] = [
            ['tool' => 'Deep Fryer', 'required' => false, 'recommended' => true],
            ['tool' => 'Mixing Bowls', 'required' => true],
            ['tool' => 'Baking Sheets', 'required' => false, 'recommended' => true],
        ];
        $this->serviceToolMap['drinks-cocktail-service'] = [
            ['tool' => 'Blender', 'required' => true],
            ['tool' => 'Cocktail Shaker', 'required' => true],
            ['tool' => 'Jigger', 'required' => false, 'recommended' => true],
        ];

        // ==================== TUTORING & TRAINING ====================
        $this->serviceToolMap['home-tutoring'] = [
            ['tool' => 'Whiteboard', 'required' => false, 'recommended' => true],
            ['tool' => 'Markers', 'required' => false, 'recommended' => true],
        ];
        $this->serviceToolMap['exam-prep'] = $this->serviceToolMap['home-tutoring'];
        $this->serviceToolMap['music-lessons'] = [
            ['tool' => 'Musical Instrument', 'required' => true],
        ];
        $this->serviceToolMap['language-lessons'] = [];
        $this->serviceToolMap['computer-training'] = [
            ['tool' => 'Laptop', 'required' => true],
        ];
        $this->serviceToolMap['web-design'] = [
            ['tool' => 'Laptop', 'required' => true],
            ['tool' => 'Code Editor', 'required' => true],
            ['tool' => 'Graphic Software', 'required' => false, 'recommended' => true],
        ];
        $this->serviceToolMap['fitness-training'] = [
            ['tool' => 'Yoga Mat', 'required' => false, 'recommended' => true],
            ['tool' => 'Resistance Bands', 'required' => false, 'recommended' => true],
        ];

        // ==================== CAREGIVING ====================
        $this->serviceToolMap['babysitting'] = [];
        $this->serviceToolMap['nanny-service'] = [];
        $this->serviceToolMap['elderly-care'] = [];
        $this->serviceToolMap['home-assistance-casual'] = [];
        $this->serviceToolMap['home-assistance-caregiving'] = [];

        // ==================== PLUMBING ====================
        $plumbingTools = [
            ['tool' => 'Pipe Wrench', 'required' => true],
            ['tool' => 'Adjustable Wrench', 'required' => true],
            ['tool' => 'Plunger', 'required' => true],
            ['tool' => 'Teflon Tape', 'required' => false, 'recommended' => true],
            ['tool' => 'Pipe Cutter', 'required' => false, 'recommended' => true],
            ['tool' => 'Basin Wrench', 'required' => false, 'recommended' => true],
            ['tool' => 'Hacksaw', 'required' => false, 'recommended' => true],
            ['tool' => 'Drain Snake', 'required' => false, 'recommended' => true],
        ];

        $this->serviceToolMap['leak-repair'] = $plumbingTools;
        $this->serviceToolMap['burst-pipe-repair'] = $plumbingTools;
        $this->serviceToolMap['toilet-repair-installation'] = $plumbingTools;
        $this->serviceToolMap['sink-tap-installation'] = $plumbingTools;
        $this->serviceToolMap['shower-installation'] = $plumbingTools;
        $this->serviceToolMap['water-heater-installation'] = $plumbingTools;
        $this->serviceToolMap['borehole-repair'] = $plumbingTools;
        $this->serviceToolMap['water-tank-installation'] = $plumbingTools;
        $this->serviceToolMap['pipe-replacement'] = $plumbingTools;

        // ==================== ELECTRICAL ====================
        $electricalTools = [
            ['tool' => 'Multimeter', 'required' => true],
            ['tool' => 'Insulated Screwdriver Set', 'required' => true],
            ['tool' => 'Voltage Tester', 'required' => true],
            ['tool' => 'Wire Stripper', 'required' => true],
            ['tool' => 'Pliers Set', 'required' => false, 'recommended' => true],
            ['tool' => 'Electrical Tape', 'required' => false, 'recommended' => true],
            ['tool' => 'Circuit Tester', 'required' => false, 'recommended' => true],
            ['tool' => 'Fish Tape', 'required' => false, 'recommended' => true],
        ];

        $this->serviceToolMap['house-wiring'] = $electricalTools;
        $this->serviceToolMap['fault-detection-repair'] = $electricalTools;
        $this->serviceToolMap['socket-switch-installation'] = $electricalTools;
        $this->serviceToolMap['lighting-installation'] = $electricalTools;
        $this->serviceToolMap['generator-servicing-installation'] = $electricalTools;
        $this->serviceToolMap['inverter-installation'] = $electricalTools;
        $this->serviceToolMap['solar-panel-installation'] = array_merge($electricalTools, [
            ['tool' => 'Ladder', 'required' => true],
        ]);
        $this->serviceToolMap['electrical-maintenance'] = $electricalTools;

        // ==================== HOME APPLIANCES ====================
        $this->serviceToolMap['ac-installation'] = [
            ['tool' => 'Power Drill', 'required' => true],
            ['tool' => 'Spirit Level', 'required' => true],
            ['tool' => 'Screwdriver Set', 'required' => true],
            ['tool' => 'Ladder', 'required' => true],
        ];
        $this->serviceToolMap['ac-servicing-gas-refill'] = [
            ['tool' => 'Screwdriver Set', 'required' => true],
            ['tool' => 'Multimeter', 'required' => false, 'recommended' => true],
            ['tool' => 'Gas Manifold Gauge', 'required' => true],
        ];
        $this->serviceToolMap['washing-machine-repair'] = [
            ['tool' => 'Multimeter', 'required' => true],
            ['tool' => 'Screwdriver Set', 'required' => true],
            ['tool' => 'Pliers Set', 'required' => false, 'recommended' => true],
        ];
        $this->serviceToolMap['microwave-repair'] = [
            ['tool' => 'Multimeter', 'required' => true],
            ['tool' => 'Screwdriver Set', 'required' => true],
        ];
        $this->serviceToolMap['fan-repair'] = [
            ['tool' => 'Screwdriver Set', 'required' => true],
        ];
        $this->serviceToolMap['tv-repair'] = [
            ['tool' => 'Multimeter', 'required' => true],
            ['tool' => 'Screwdriver Kit (Precision)', 'required' => true],
        ];

        // ==================== CARPENTRY ====================
        $carpentryTools = [
            ['tool' => 'Hammer', 'required' => true],
            ['tool' => 'Power Drill', 'required' => true],
            ['tool' => 'Measuring Tape', 'required' => true],
            ['tool' => 'Hand Saw', 'required' => true],
            ['tool' => 'Screwdriver Set', 'required' => true],
            ['tool' => 'Spirit Level', 'required' => false, 'recommended' => true],
            ['tool' => 'Chisel Set', 'required' => false, 'recommended' => true],
            ['tool' => 'Clamps', 'required' => false, 'recommended' => true],
            ['tool' => 'Sander', 'required' => false, 'recommended' => true],
        ];

        $this->serviceToolMap['furniture-making'] = $carpentryTools;
        $this->serviceToolMap['furniture-repair'] = $carpentryTools;
        $this->serviceToolMap['wardrobe-installation'] = $carpentryTools;
        $this->serviceToolMap['kitchen-cabinet-installation'] = $carpentryTools;
        $this->serviceToolMap['bed-frame-making'] = $carpentryTools;
        $this->serviceToolMap['door-installation'] = $carpentryTools;
        $this->serviceToolMap['lock-installation'] = [
            ['tool' => 'Screwdriver Set', 'required' => true],
        ];
        $this->serviceToolMap['curtain-blind-installation'] = [
            ['tool' => 'Power Drill', 'required' => true],
            ['tool' => 'Measuring Tape', 'required' => true],
            ['tool' => 'Spirit Level', 'required' => true],
            ['tool' => 'Screwdriver Set', 'required' => false, 'recommended' => true],
            ['tool' => 'Ladder', 'required' => true],
        ];

        // ==================== WELDING ====================
        $weldingTools = [
            ['tool' => 'Welding Machine', 'required' => true],
            ['tool' => 'Angle Grinder', 'required' => true],
            ['tool' => 'Welding Mask', 'required' => true],
            ['tool' => 'Welding Gloves', 'required' => true],
            ['tool' => 'Electrode Holder', 'required' => true],
            ['tool' => 'Chipping Hammer', 'required' => false, 'recommended' => true],
            ['tool' => 'Wire Brush', 'required' => false, 'recommended' => true],
        ];

        $this->serviceToolMap['gate-fabrication'] = $weldingTools;
        $this->serviceToolMap['window-burglar-proof'] = $weldingTools;
        $this->serviceToolMap['staircase-railing'] = $weldingTools;
        $this->serviceToolMap['metal-door-repair'] = $weldingTools;
        $this->serviceToolMap['general-welding'] = $weldingTools;
        $this->serviceToolMap['tank-stand-fabrication'] = $weldingTools;

        // ==================== LEATHER WORKS ====================
        $leatherTools = [
            ['tool' => 'Leather Awl', 'required' => true],
            ['tool' => 'Leather Needles', 'required' => true],
            ['tool' => 'Leather Punch', 'required' => true],
            ['tool' => 'Cutting Mat (Leather)', 'required' => false, 'recommended' => true],
            ['tool' => 'Mallet', 'required' => false, 'recommended' => true],
        ];
        $this->serviceToolMap['shoe-sandal-making'] = $leatherTools;
        $this->serviceToolMap['shoe-repair-restoration'] = $leatherTools;
        $this->serviceToolMap['bag-accessory-making'] = $leatherTools;
        $this->serviceToolMap['bag-accessory-repair'] = $leatherTools;
        $this->serviceToolMap['traditional-footwear'] = $leatherTools;

        // ==================== PAINTING ====================
        $paintingTools = [
            ['tool' => 'Paint Roller Set', 'required' => true],
            ['tool' => 'Paint Brushes', 'required' => true],
            ['tool' => 'Drop Cloths', 'required' => false, 'recommended' => true],
            ['tool' => 'Painter\'s Tape', 'required' => false, 'recommended' => true],
            ['tool' => 'Putty Knife', 'required' => false, 'recommended' => true],
            ['tool' => 'Sandpaper', 'required' => false, 'recommended' => true],
            ['tool' => 'Ladder', 'required' => true],
            ['tool' => 'Paint Sprayer', 'required' => false, 'recommended' => true],
        ];
        $this->serviceToolMap['decorative-finishing'] = $paintingTools;
        $this->serviceToolMap['interior-painting'] = $paintingTools;
        $this->serviceToolMap['exterior-painting'] = $paintingTools;
        $this->serviceToolMap['pop-ceiling-installation'] = array_merge($carpentryTools, [
            ['tool' => 'POP Trowel', 'required' => true],
        ]);
        $this->serviceToolMap['screeding'] = [
            ['tool' => 'Trowel', 'required' => true],
            ['tool' => 'Spirit Level (Long)', 'required' => true],
        ];
        $this->serviceToolMap['wall-finishing'] = $paintingTools;
        $this->serviceToolMap['wallpaper-installation'] = [
            ['tool' => 'Measuring Tape', 'required' => true],
            ['tool' => 'Utility Knife', 'required' => true],
            ['tool' => 'Smoothing Tool', 'required' => true],
            ['tool' => 'Ladder', 'required' => true],
        ];
        $this->serviceToolMap['tiling'] = [
            ['tool' => 'Tile Cutter', 'required' => true],
            ['tool' => 'Trowel', 'required' => true],
            ['tool' => 'Spirit Level', 'required' => true],
            ['tool' => 'Grout Float', 'required' => true],
        ];

        // ==================== MASONRY ====================
        $masonryTools = [
            ['tool' => 'Trowel', 'required' => true],
            ['tool' => 'Spirit Level (Long)', 'required' => true],
            ['tool' => 'Masonry Hammer', 'required' => true],
            ['tool' => 'Concrete Mixer', 'required' => false, 'recommended' => true],
            ['tool' => 'Wheelbarrow', 'required' => false, 'recommended' => true],
            ['tool' => 'Shovel', 'required' => true],
            ['tool' => 'Plumb Bob', 'required' => false, 'recommended' => true],
            ['tool' => 'Masonry Line', 'required' => false, 'recommended' => true],
        ];
        $this->serviceToolMap['block-laying'] = $masonryTools;
        $this->serviceToolMap['plastering'] = $masonryTools;
        $this->serviceToolMap['concrete-work'] = $masonryTools;
        $this->serviceToolMap['foundation-repair'] = $masonryTools;
        $this->serviceToolMap['fence-construction'] = $masonryTools;
        $this->serviceToolMap['interlock-paving'] = array_merge($masonryTools, [
            ['tool' => 'Rubber Mallet', 'required' => true],
        ]);

        // ==================== GARDEN & OUTDOOR ====================
        $gardenTools = [
            ['tool' => 'Rake', 'required' => true],
            ['tool' => 'Shovel (Garden)', 'required' => true],
            ['tool' => 'Pruning Shears', 'required' => false, 'recommended' => true],
            ['tool' => 'Wheelbarrow (Garden)', 'required' => false, 'recommended' => true],
        ];
        $this->serviceToolMap['grass-cutting'] = [
            ['tool' => 'Lawn Mower', 'required' => true],
        ];
        $this->serviceToolMap['gardening'] = $gardenTools;
        $this->serviceToolMap['weed-control'] = [
            ['tool' => 'Hoe', 'required' => true],
            ['tool' => 'Gloves', 'required' => false, 'recommended' => true],
        ];
        $this->serviceToolMap['pool-cleaning'] = [
            ['tool' => 'Pool Net', 'required' => true],
            ['tool' => 'Pool Brush', 'required' => true],
            ['tool' => 'Water Testing Kit', 'required' => false, 'recommended' => true],
        ];
        $this->serviceToolMap['gutter-cleaning'] = [
            ['tool' => 'Ladder', 'required' => true],
            ['tool' => 'Gloves', 'required' => true],
            ['tool' => 'Scoop', 'required' => false, 'recommended' => true],
        ];
        $this->serviceToolMap['fumigation'] = [
            ['tool' => 'Fumigation Sprayer', 'required' => true],
            ['tool' => 'Safety Goggles', 'required' => true],
            ['tool' => 'Dust Mask', 'required' => true],
            ['tool' => 'Gloves', 'required' => true],
        ];

        // ==================== DRIVING SERVICES ====================
        $this->serviceToolMap['personal-driver'] = [
            // ['tool' => 'Car', 'required' => true],
        ];
        $this->serviceToolMap['errand-driver'] = [
            ['tool' => 'Bicycle', 'required' => true],
        ];
        $this->serviceToolMap['airport-pickup-dropoff'] = [
            // ['tool' => 'Car', 'required' => true],
        ];

        // ==================== AUTOMOTIVE CARE ====================
        $this->serviceToolMap['car-wash'] = [
            ['tool' => 'Car Wash Kit', 'required' => true],
            ['tool' => 'Microfiber Cloths', 'required' => false, 'recommended' => true],
        ];
        $this->serviceToolMap['car-detailing'] = [
            ['tool' => 'Car Wash Kit', 'required' => true],
            ['tool' => 'Vacuum Cleaner', 'required' => true],
            ['tool' => 'Polisher', 'required' => false, 'recommended' => true],
        ];
        $this->serviceToolMap['battery-jumpstart'] = [
            ['tool' => 'Jumper Cables', 'required' => true],
        ];
        $this->serviceToolMap['tyre-change'] = [
            ['tool' => 'Car Jack', 'required' => true],
            ['tool' => 'Tyre Iron', 'required' => true],
        ];
        $this->serviceToolMap['vulcanizer-tyre-repair-inflation'] = [
            ['tool' => 'Tyre Repair Kit', 'required' => true],
            ['tool' => 'Pressure Gauge', 'required' => true],
        ];
        $this->serviceToolMap['basic-car-diagnosis'] = [
            ['tool' => 'OBD Scanner', 'required' => true],
        ];
        $this->serviceToolMap['oil-change-service'] = [
            ['tool' => 'Oil Filter Wrench', 'required' => true],
            ['tool' => 'Spanner Set', 'required' => true],
            ['tool' => 'Oil Drain Pan', 'required' => true],
        ];

        $this->serviceToolMap['wheel-alignment-balancing'] = [
            ['tool' => 'Wheel Alignment Machine', 'required' => true],
            ['tool' => 'Tyre Iron', 'required' => true],
            ['tool' => 'Spirit Level', 'required' => false, 'recommended' => true],
        ];

        $this->serviceToolMap['car-ac-repair-gas-refill'] = [
            ['tool' => 'AC Manifold Gauge Set', 'required' => true],
            ['tool' => 'Vacuum Pump', 'required' => true],
            ['tool' => 'Spanner Set', 'required' => true],
        ];

        $this->serviceToolMap['brake-repair-pad-replacement'] = [
            ['tool' => 'Brake Caliper Tool', 'required' => true],
            ['tool' => 'Car Jack', 'required' => true],
            ['tool' => 'Spanner Set', 'required' => true],
            ['tool' => 'Torque Wrench', 'required' => false, 'recommended' => true],
        ];

        $this->serviceToolMap['engine-repair-overhaul'] = [
            ['tool' => 'Engine Hoist / Crane', 'required' => true],
            ['tool' => 'Spanner Set', 'required' => true],
            ['tool' => 'Socket Set', 'required' => true],
            ['tool' => 'Torque Wrench', 'required' => true],
        ];

        $this->serviceToolMap['suspension-shock-absorber-repair'] = [
            ['tool' => 'Spring Compressor', 'required' => true],
            ['tool' => 'Car Jack', 'required' => true],
            ['tool' => 'Spanner Set', 'required' => true],
        ];

        $this->serviceToolMap['auto-electrical-repair'] = [
            ['tool' => 'Multimeter (Automotive)', 'required' => true],
            ['tool' => 'OBD Scanner', 'required' => false, 'recommended' => true],
            ['tool' => 'Wire Stripper', 'required' => true],
            ['tool' => 'Insulated Screwdriver Set', 'required' => true],
        ];

        $this->serviceToolMap['radiator-cooling-system-repair'] = [
            ['tool' => 'Radiator Pressure Tester', 'required' => true],
            ['tool' => 'Spanner Set', 'required' => true],
            ['tool' => 'Coolant Tester', 'required' => false, 'recommended' => true],
        ];

        $this->serviceToolMap['clutch-gearbox-repair'] = [
            ['tool' => 'Clutch Alignment Tool', 'required' => true],
            ['tool' => 'Engine Hoist / Crane', 'required' => false, 'recommended' => true],
            ['tool' => 'Spanner Set', 'required' => true],
            ['tool' => 'Socket Set', 'required' => true],
        ];

        $this->serviceToolMap['exhaust-system-repair'] = [
            ['tool' => 'Exhaust Welding Machine', 'required' => true],
            ['tool' => 'Hacksaw', 'required' => true],
            ['tool' => 'Spanner Set', 'required' => true],
        ];

        $this->serviceToolMap['panel-beating-spray-painting'] = [
            ['tool' => 'Spray Gun & Compressor', 'required' => true],
            ['tool' => 'Hammer & Dolly Set', 'required' => true],
            ['tool' => 'Sander', 'required' => true],
            ['tool' => 'Masking Tape & Paper', 'required' => true],
        ];

        $this->serviceToolMap['windscreen-repair-replacement'] = [
            ['tool' => 'Windscreen Removal Kit', 'required' => true],
            ['tool' => 'Glass Sealant / Adhesive', 'required' => true],
            ['tool' => 'Safety Gloves', 'required' => true],
        ];

        $this->serviceToolMap['car-upholstery-repair'] = [
            ['tool' => 'Upholstery Sewing Machine', 'required' => true],
            ['tool' => 'Staple Gun', 'required' => true],
            ['tool' => 'Scissors (Fabric)', 'required' => true],
        ];

        $this->serviceToolMap['towing-service'] = [
            ['tool' => 'Tow Truck / Recovery Vehicle', 'required' => true],
            ['tool' => 'Safety Straps', 'required' => true],
            ['tool' => 'Warning Triangle / Beacon', 'required' => true],
        ];

        // ==================== BEAUTY & GROOMING ====================
        $this->serviceToolMap['barbing'] = [
            ['tool' => 'Hair Clipper', 'required' => true],
            ['tool' => 'Comb Set', 'required' => true],
        ];
        $this->serviceToolMap['makeup'] = [
            ['tool' => 'Makeup Kit', 'required' => true],
            ['tool' => 'Makeup Brushes', 'required' => true],
        ];
        $this->serviceToolMap['bridal-makeup'] = $this->serviceToolMap['makeup'];
        
        $this->serviceToolMap['hair-styling'] = [
            ['tool' => 'Hair Dryer', 'required' => true],
            ['tool' => 'Curling Iron', 'required' => false, 'recommended' => true],
            ['tool' => 'Hair Straightener', 'required' => false, 'recommended' => true],
        ];
        $this->serviceToolMap['hair-treatment'] = [
            ['tool' => 'Hair Dryer', 'required' => true],
        ];
        $this->serviceToolMap['manicure-pedicure'] = [
            ['tool' => 'Manicure Set', 'required' => true],
        ];
        $this->serviceToolMap['gele-tying'] = [
            ['tool' => 'Gele Materials', 'required' => true],
        ];
        $this->serviceToolMap['eyelash-extensions'] = [
            ['tool' => 'Eyelash Kit', 'required' => true],
        ];
        $this->serviceToolMap['waxing'] = [
            ['tool' => 'Waxing Kit', 'required' => true],
        ];

        // ==================== TAILORING & FASHION ====================
        $tailoringTools = [
            ['tool' => 'Sewing Machine', 'required' => true],
            ['tool' => 'Measuring Tape (Tailor)', 'required' => true],
            ['tool' => 'Scissors (Fabric)', 'required' => true],
            ['tool' => 'Iron', 'required' => true],
            ['tool' => 'Needle Set', 'required' => false, 'recommended' => true],
            ['tool' => 'Thread Assortment', 'required' => false, 'recommended' => true],
        ];
        $this->serviceToolMap['quick-clothes-fixing'] = $tailoringTools;
        $this->serviceToolMap['general-tailoring'] = $tailoringTools;
        $this->serviceToolMap['native-wear-ankara'] = $tailoringTools;
        $this->serviceToolMap['african-wear-agbada-kaftan'] = $tailoringTools;
        $this->serviceToolMap['bridal-wear'] = $tailoringTools;
        $this->serviceToolMap['uniform-sewing'] = $tailoringTools;

        // ==================== EVENT SERVICES ====================
        $this->serviceToolMap['event-planning-coordination'] = [
            ['tool' => 'Smartphone with Planner Apps', 'required' => true],
            ['tool' => 'Laptop / Tablet', 'required' => true],
            ['tool' => 'Event Timeline Template', 'required' => false, 'recommended' => true],
            ['tool' => 'Vendor Contact List', 'required' => true],
            ['tool' => 'Measuring Tape', 'required' => false, 'recommended' => true],
            ['tool' => 'Clipboard / Planner', 'required' => true],
            ['tool' => 'Sewing Kit / Safety Pins', 'required' => false, 'recommended' => true],
        ];
        $this->serviceToolMap['live-band-performance'] = [
            ['tool' => 'Musical Instruments', 'required' => true],
            ['tool' => 'Speakers', 'required' => true],
            ['tool' => 'Microphones',                           'required' => true],
        ];
        $this->serviceToolMap['dj-services'] = [
            ['tool' => 'DJ Controller', 'required' => true],
            ['tool' => 'Speakers', 'required' => true],
            ['tool' => 'Laptop / Tablet', 'required' => true],
        ];
        $this->serviceToolMap['mc-services'] = [];
        $this->serviceToolMap['event-decoration'] = [
            ['tool' => 'Fabric', 'required' => true],
            ['tool' => 'Lighting', 'required' => false, 'recommended' => true],
        ];
        $this->serviceToolMap['sound-system-setup'] = [
            ['tool' => 'Speakers', 'required' => true],
            ['tool' => 'Mixer', 'required' => true],
            ['tool' => 'Microphones', 'required' => true],
        ];
        $this->serviceToolMap['singing-ushering-services'] = [];

        // ==================== CATERING & BAKING ====================
        $this->serviceToolMap['catering-services'] = [
            ['tool' => 'Cooking Utensils', 'required' => true],
            ['tool' => 'Food Warmers', 'required' => true],
        ];
        $this->serviceToolMap['cake-baking'] = [
            ['tool' => 'Oven', 'required' => true],
            ['tool' => 'Mixer', 'required' => true],
            ['tool' => 'Cake Pans', 'required' => true],
        ];

        // ==================== PHOTOGRAPHY & VIDEO ====================
        $photoTools = [
            ['tool' => 'DSLR Camera', 'required' => true],
            ['tool' => 'Tripod', 'required' => false, 'recommended' => true],
            ['tool' => 'Lighting Kit', 'required' => false, 'recommended' => true],
            ['tool' => 'Memory Cards', 'required' => true],
        ];
        $this->serviceToolMap['portrait-photography'] = $photoTools;
        $this->serviceToolMap['event-photography'] = $photoTools;
        $this->serviceToolMap['passport-photograph'] = [
            ['tool' => 'Camera', 'required' => true],
            ['tool' => 'Backdrop', 'required' => true],
        ];
        $this->serviceToolMap['event-videography'] = [
            ['tool' => 'Video Camera', 'required' => true],
            ['tool' => 'Tripod', 'required' => true],
            ['tool' => 'Microphone', 'required' => false, 'recommended' => true],
        ];

        // ==================== PRINTING SERVICES (All share same printing tools) ====================
        $printingTools = [
            ['tool' => 'Digital Printer', 'required' => true],
            ['tool' => 'Guillotine / Paper Cutter', 'required' => true],
            ['tool' => 'Laminating Machine', 'required' => false, 'recommended' => true],
            ['tool' => 'Screen Printing Press', 'required' => false, 'recommended' => true],
            ['tool' => 'Heat Press', 'required' => false, 'recommended' => true],
            ['tool' => 'Vinyl Cutter', 'required' => false, 'recommended' => true],
        ];

        $this->serviceToolMap['digital-document-printing'] = $printingTools;
        $this->serviceToolMap['large-format-printing'] = $printingTools;
        $this->serviceToolMap['screen-printing'] = $printingTools;
        $this->serviceToolMap['photocopy-lamination-id-card'] = $printingTools;
        $this->serviceToolMap['binding-finishing'] = $printingTools;

        // ==================== FRAMING SERVICES (All share same framing tools) ====================

        $framingTools = [
            ['tool' => 'Mitre Saw', 'required' => true],
            ['tool' => 'Hammer', 'required' => true],
            ['tool' => 'Measuring Tape', 'required' => true],
            ['tool' => 'Staple Gun', 'required' => true],
            ['tool' => 'Clamps', 'required' => true],
            ['tool' => 'Spirit Level', 'required' => true],
            ['tool' => 'Glass Cutter', 'required' => false, 'recommended' => true],
            ['tool' => 'Wood Varnish/Paint', 'required' => false, 'recommended' => true],
        ];

        $this->serviceToolMap['picture-canvas-photo-framing'] = $framingTools;
        $this->serviceToolMap['certificate-document-framing'] = $framingTools;
        $this->serviceToolMap['event-signage-framing'] = $framingTools;
        $this->serviceToolMap['frame-repair-glass-replacement'] = $framingTools;

        // Link to specific printing services
        $this->serviceToolMap['digital-document-printing'] = [
            ['tool' => 'Digital Printer', 'required' => true],
            ['tool' => 'Guillotine / Paper Cutter', 'required' => true],
        ];

        $this->serviceToolMap['large-format-printing'] = [
            ['tool' => 'Large Format Printer', 'required' => true],
        ];

        $this->serviceToolMap['screen-printing'] = [
            ['tool' => 'Screen Printing Press', 'required' => true],
            ['tool' => 'Heat Press', 'required' => true],
        ];

        $this->serviceToolMap['picture-canvas-photo-framing'] = [
            ['tool' => 'Mitre Saw', 'required' => true],
            ['tool' => 'Hammer', 'required' => true],
            ['tool' => 'Measuring Tape', 'required' => true],
            ['tool' => 'Staple Gun', 'required' => true],
            ['tool' => 'Clamps', 'required' => true],
        ];

        // ==================== CREATIVE ARTS & MEDIA ====================

        $this->serviceToolMap['graphic-design'] = [
            ['tool' => 'Laptop', 'required' => true],
            ['tool' => 'Design Software', 'required' => true],
            ['tool' => 'Internet Connection', 'required' => true],
        ];

        $this->serviceToolMap['voice-over-recording'] = [
            ['tool' => 'Condenser Microphone', 'required' => true],
            ['tool' => 'Audio Interface', 'required' => true],
            ['tool' => 'Pop Filter', 'required' => false, 'recommended' => true],
            ['tool' => 'Soundproof / Quiet Room', 'required' => false, 'recommended' => true],
        ];

        $this->serviceToolMap['video-editing'] = [
            ['tool' => 'Computer', 'required' => true],
            ['tool' => 'Video Editing Software', 'required' => true],
            ['tool' => 'External Hard Drive', 'required' => false, 'recommended' => true],
        ];

        $this->serviceToolMap['custom-illustration-portrait'] = [
            ['tool' => 'Drawing Tablet', 'required' => false, 'recommended' => true],
            ['tool' => 'Pencils / Pens / Markers', 'required' => true],
            ['tool' => 'Quality Paper', 'required' => true],
        ];

        $this->serviceToolMap['calligraphy-hand-lettering'] = [
            ['tool' => 'Calligraphy Pens', 'required' => true],
            ['tool' => 'Ink', 'required' => true],
            ['tool' => 'Quality Paper', 'required' => true],
        ];

        $this->serviceToolMap['tie-dye-design'] = [
            ['tool' => 'Fabric Dyes (indigo, colors)', 'required' => true],
            ['tool' => 'Wax / Rubber Bands', 'required' => true],
            ['tool' => 'Fabric (cotton)', 'required' => true],
        ];

        $this->serviceToolMap['beadwork-jewellery-making'] = [
            ['tool' => 'Beads Assortment', 'required' => true],
            ['tool' => 'Pliers', 'required' => true],
            ['tool' => 'Thread / Wire', 'required' => true],
            ['tool' => 'Clasps / Findings', 'required' => false, 'recommended' => true],
        ];

        // ==================== TECH & SUPPORT ====================
        $techTools = [
            ['tool' => 'Screwdriver Kit (Precision)', 'required' => true],
            ['tool' => 'Multimeter (Tech)', 'required' => false, 'recommended' => true],
            ['tool' => 'Soldering Iron', 'required' => false, 'recommended' => true],
            ['tool' => 'Anti‑static Wrist Strap', 'required' => false, 'recommended' => true],
            ['tool' => 'Prying Tools', 'required' => true],
            ['tool' => 'USB Tester', 'required' => false, 'recommended' => true],
        ];
        $this->serviceToolMap['phone-repair'] = $techTools;
        $this->serviceToolMap['laptop-repair'] = $techTools;
        $this->serviceToolMap['internet-wifi-setup'] = [
            ['tool' => 'Network Cable Tester', 'required' => false, 'recommended' => true],
            ['tool' => 'Crimping Tool', 'required' => false, 'recommended' => true],
            ['tool' => 'Laptop', 'required' => true],
        ];
        $this->serviceToolMap['smart-tv-installation'] = [
            ['tool' => 'Power Drill', 'required' => true],
            ['tool' => 'Spirit Level', 'required' => true],
            ['tool' => 'Screwdriver Set', 'required' => true],
        ];
        $this->serviceToolMap['software-os-installation'] = [
            ['tool' => 'USB Drive', 'required' => true],
        ];
        $this->serviceToolMap['phone-flashing-data-recovery'] = [
            ['tool' => 'Computer', 'required' => true],
            ['tool' => 'USB Cable', 'required' => true],
        ];
        $this->serviceToolMap['cctv-installation'] = [
            ['tool' => 'Power Drill', 'required' => true],
            ['tool' => 'Screwdriver Set', 'required' => true],
            ['tool' => 'Ladder', 'required' => true],
            ['tool' => 'Network Cable Tester', 'required' => false, 'recommended' => true],
        ];
        $this->serviceToolMap['satellite-dstv-installation'] = [
            ['tool' => 'Power Drill', 'required' => true],
            ['tool' => 'Spirit Level', 'required' => true],
            ['tool' => 'Screwdriver Set', 'required' => true],
            ['tool' => 'Ladder', 'required' => true],
        ];

        // ==================== MOVING & LABOUR ====================
        $movingTools = [
            ['tool' => 'Hand Truck / Dolly', 'required' => true],
            ['tool' => 'Moving Blankets', 'required' => false, 'recommended' => true],
            ['tool' => 'Straps', 'required' => true],
            ['tool' => 'Work Gloves', 'required' => true],
        ];
        $this->serviceToolMap['house-moving'] = $movingTools;
        $this->serviceToolMap['furniture-moving'] = $movingTools;
        $this->serviceToolMap['loading-unloading'] = $movingTools;
        $this->serviceToolMap['general-labour'] = [];
        $this->serviceToolMap['site-cleanup'] = [
            ['tool' => 'Broom', 'required' => true],
            ['tool' => 'Shovel', 'required' => true],
            ['tool' => 'Gloves', 'required' => true],
        ];

        // ==================== CASUAL SUPPORT ====================
        $this->serviceToolMap['market-errands'] = [];
        $this->serviceToolMap['security-guard'] = [];
        $this->serviceToolMap['errand-services'] = [
            ['tool' => 'Bicycle', 'required' => true],
        ];

        // ==================== NEW/ADDED SERVICES ====================

        // Catering, Cooking & Baking (combined category)
        $this->serviceToolMap['nigerian-soups-swallows'] = [
            ['tool' => 'Cooking Utensils', 'required' => true],
            ['tool' => 'Pots & Pans', 'required' => true],
            ['tool' => 'Knife Set', 'required' => true],
            ['tool' => 'Blender', 'required' => false, 'recommended' => true],
        ];

        $this->serviceToolMap['shawarma-party-pack'] = [
            ['tool' => 'Shawarma Grill/Griddle', 'required' => true],
            ['tool' => 'Sharp Knife', 'required' => true],
            ['tool' => 'Tongs', 'required' => true],
            ['tool' => 'Parchment Paper', 'required' => false, 'recommended' => true],
        ];

        $this->serviceToolMap['bread-pastry-baking'] = [
            ['tool' => 'Oven', 'required' => true],
            ['tool' => 'Mixing Bowls', 'required' => true],
            ['tool' => 'Baking Sheets', 'required' => true],
            ['tool' => 'Dough Scraper', 'required' => false, 'recommended' => true],
        ];

        $this->serviceToolMap['small-chops-finger-foods'] = [
            ['tool' => 'Deep Fryer', 'required' => true],
            ['tool' => 'Mixing Bowls', 'required' => true],
            ['tool' => 'Food Containers', 'required' => true],
            ['tool' => 'Oil Thermometer', 'required' => false, 'recommended' => true],
        ];

        // Home & Kitchen Appliances
        $this->serviceToolMap['fridge-freezer-repair'] = [
            ['tool' => 'Multimeter', 'required' => true],
            ['tool' => 'Screwdriver Set', 'required' => true],
            ['tool' => 'Refrigerant Gauge', 'required' => true],
            ['tool' => 'Leak Detector', 'required' => false, 'recommended' => true],
        ];

        // Electrical
        $this->serviceToolMap['generator-repair-overhaul'] = [
            ['tool' => 'Multimeter', 'required' => true],
            ['tool' => 'Screwdriver Set', 'required' => true],
            ['tool' => 'Spanner Set', 'required' => true],
            ['tool' => 'Compression Tester', 'required' => false, 'recommended' => true],
            ['tool' => 'Spark Plug Wrench', 'required' => true],
        ];

        // Plumbing
        $this->serviceToolMap['water-pump-booster-installation'] = [
            ['tool' => 'Pipe Wrench', 'required' => true],
            ['tool' => 'Adjustable Wrench', 'required' => true],
            ['tool' => 'Teflon Tape', 'required' => true],
            ['tool' => 'Pipe Cutter', 'required' => false, 'recommended' => true],
        ];

        // Painting & Finishing
        $this->serviceToolMap['carpet-rug-fitting'] = [
            ['tool' => 'Carpet Knife', 'required' => true],
            ['tool' => 'Measuring Tape', 'required' => true],
            ['tool' => 'Carpet Stretcher', 'required' => true],
            ['tool' => 'Knee Kicker', 'required' => false, 'recommended' => true],
            ['tool' => 'Seam Roller', 'required' => false, 'recommended' => true],
        ];

        // Beauty & Grooming
        $this->serviceToolMap['nail-extensions-fixing'] = [
            ['tool' => 'Nail File', 'required' => true],
            ['tool' => 'UV/LED Lamp', 'required' => true],
            ['tool' => 'Acrylic Brush', 'required' => true],
            ['tool' => 'Nail Drill', 'required' => false, 'recommended' => true],
        ];

        // 
        $this->serviceToolMap['sales-assistance-casual'] = [
            ['tool' => 'Smartphone', 'required' => true],
        ];

        // Carpentry & Furniture
        $this->serviceToolMap['sofa-upholstery-repair'] = [
            ['tool' => 'Staple Gun', 'required' => true],
            ['tool' => 'Upholstery Needles', 'required' => true],
            ['tool' => 'Webbing Stretcher', 'required' => true],
            ['tool' => 'Foam Cutter', 'required' => false, 'recommended' => true],
        ];


        $this->serviceToolMap['roofing-roof-repair'] = [
            ['tool' => 'Hammer', 'required' => true],
            ['tool' => 'Hand Saw', 'required' => true],
            ['tool' => 'Measuring Tape', 'required' => true],
            ['tool' => 'Ladder', 'required' => true],
            ['tool' => 'Roofing Nails / Screws', 'required' => true],
            ['tool' => 'Power Drill', 'required' => false, 'recommended' => true],
        ];

        $this->serviceToolMap['lintel-formwork-installation'] = [
            ['tool' => 'Hammer', 'required' => true],
            ['tool' => 'Hand Saw', 'required' => true],
            ['tool' => 'Measuring Tape', 'required' => true],
            ['tool' => 'Spirit Level', 'required' => true],
            ['tool' => 'Nails / Formwork Timber', 'required' => true],
        ];

        $this->serviceToolMap['soakaway-cover-construction'] = [
            ['tool' => 'Shovel', 'required' => true],
            ['tool' => 'Trowel', 'required' => true],
            ['tool' => 'Spirit Level', 'required' => true],
            ['tool' => 'Concrete Mixer', 'required' => false, 'recommended' => true],
            ['tool' => 'Hammer', 'required' => true],
            ['tool' => 'Rebar / Wire Mesh', 'required' => true],
        ];

        //
        $this->serviceToolMap['content-writing'] = [
            ['tool' => 'Laptop', 'required' => true],
            ['tool' => 'Internet Connection', 'required' => true],
        ];

        $this->serviceToolMap['copywriting'] = [
            ['tool' => 'Laptop', 'required' => true],
            ['tool' => 'Internet Connection', 'required' => true],
        ];

        $this->serviceToolMap['brand-strategy'] = [
            ['tool' => 'Laptop', 'required' => true],
            ['tool' => 'Internet Connection', 'required' => true],
        ];

        $this->serviceToolMap['photo-editing-retouching'] = [
            ['tool' => 'Laptop', 'required' => true],
            ['tool' => 'Photo Editing Software', 'required' => true],
        ];

        $this->serviceToolMap['media-manager'] = [
            ['tool' => 'Laptop', 'required' => true],
            ['tool' => 'Internet Connection', 'required' => true],
        ];

        $this->serviceToolMap['digital-marketer'] = [
            ['tool' => 'Laptop', 'required' => true],
            ['tool' => 'Internet Connection', 'required' => true],
        ];

        $this->serviceToolMap['presentation-design'] = [
            ['tool' => 'Laptop', 'required' => true],
            ['tool' => 'Presentation Software', 'required' => true],
        ];

        $this->serviceToolMap['resume-cv-writing'] = [
            ['tool' => 'Laptop', 'required' => true],
            ['tool' => 'Internet Connection', 'required' => true],
        ];

        $this->serviceToolMap['animation-motion-graphics'] = [
            ['tool' => 'Laptop', 'required' => true],
            ['tool' => 'Animation Software', 'required' => true],
        ];


    }

    private function seedRelations(): void
    {
        foreach ($this->serviceToolMap as $serviceSlug => $tools) {
            $service = Service::where('slug', $serviceSlug)->first();
            if (! $service) {
                $this->command?->warn("Service slug '{$serviceSlug}' not found.");

                continue;
            }

            $priority = 0;
            foreach ($tools as $toolData) {
                $toolSlug = Str::slug($toolData['tool']);
                $tool = Tool::where('slug', $toolSlug)->first();
                if (! $tool) {
                    $this->command?->warn("Tool '{$toolData['tool']}' (slug: {$toolSlug}) not found.");

                    continue;
                }

                DB::table('service_tools')->updateOrInsert(
                    [
                        'service_id' => $service->id,
                        'tool_id' => $tool->id,
                    ],
                    [
                        'is_required' => $toolData['required'] ?? false,
                        'is_recommended' => $toolData['recommended'] ?? false,
                        'priority' => $priority++,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }
}
