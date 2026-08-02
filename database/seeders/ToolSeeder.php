<?php

namespace Database\Seeders;

use App\Models\Tool;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ToolSeeder extends Seeder
{
    private array $tools = [
        // Electrical
        ['name' => 'Multimeter', 'icon' => 'MaterialIcons/electrical-services', 'category' => 'Electrical'],
        ['name' => 'Insulated Screwdriver Set', 'icon' => 'MaterialIcons/build', 'category' => 'Electrical'],
        ['name' => 'Voltage Tester', 'icon' => 'MaterialIcons/power', 'category' => 'Electrical'],
        ['name' => 'Wire Stripper', 'icon' => 'MaterialIcons/cable', 'category' => 'Electrical'],
        ['name' => 'Pliers Set', 'icon' => 'MaterialIcons/handyman', 'category' => 'Electrical'],
        ['name' => 'Fish Tape', 'icon' => 'MaterialIcons/swap-calls', 'category' => 'Electrical'],
        ['name' => 'Circuit Tester', 'icon' => 'MaterialIcons/check-circle', 'category' => 'Electrical'],
        ['name' => 'Electrical Tape', 'icon' => 'MaterialIcons/circle', 'category' => 'Electrical'],

        // Plumbing
        ['name' => 'Pipe Wrench', 'icon' => 'MaterialIcons/plumbing', 'category' => 'Plumbing'],
        ['name' => 'Adjustable Wrench', 'icon' => 'MaterialIcons/build', 'category' => 'Plumbing'],
        ['name' => 'Plunger', 'icon' => 'MaterialIcons/water-damage', 'category' => 'Plumbing'],
        ['name' => 'Pipe Cutter', 'icon' => 'MaterialIcons/content-cut', 'category' => 'Plumbing'],
        ['name' => 'Teflon Tape', 'icon' => 'MaterialIcons/circle', 'category' => 'Plumbing'],
        ['name' => 'Basin Wrench', 'icon' => 'MaterialIcons/faucet', 'category' => 'Plumbing'],
        ['name' => 'Hacksaw', 'icon' => 'MaterialIcons/cut', 'category' => 'Plumbing'],
        ['name' => 'Drain Snake', 'icon' => 'MaterialIcons/swap-vert', 'category' => 'Plumbing'],

        // Carpentry
        ['name' => 'Hammer', 'icon' => 'MaterialIcons/gavel', 'category' => 'Carpentry'],
        ['name' => 'Power Drill', 'icon' => 'MaterialIcons/build-circle', 'category' => 'Carpentry'],
        ['name' => 'Measuring Tape', 'icon' => 'MaterialIcons/straighten', 'category' => 'Carpentry'],
        ['name' => 'Hand Saw', 'icon' => 'MaterialIcons/cut', 'category' => 'Carpentry'],
        ['name' => 'Chisel Set', 'icon' => 'MaterialIcons/format-paint', 'category' => 'Carpentry'],
        ['name' => 'Screwdriver Set', 'icon' => 'MaterialIcons/build', 'category' => 'Carpentry'],
        ['name' => 'Spirit Level', 'icon' => 'MaterialIcons/align-horizontal-center', 'category' => 'Carpentry'],
        ['name' => 'Clamps', 'icon' => 'MaterialIcons/compress', 'category' => 'Carpentry'],
        ['name' => 'Sander', 'icon' => 'MaterialIcons/texture', 'category' => 'Carpentry'],

        // Welding
        ['name' => 'Welding Machine', 'icon' => 'MaterialIcons/precision-manufacturing', 'category' => 'Welding'],
        ['name' => 'Angle Grinder', 'icon' => 'MaterialIcons/autorenew', 'category' => 'Welding'],
        ['name' => 'Welding Mask', 'icon' => 'MaterialIcons/visibility', 'category' => 'Welding'],
        ['name' => 'Welding Gloves', 'icon' => 'MaterialIcons/pan-tool', 'category' => 'Welding'],
        ['name' => 'Electrode Holder', 'icon' => 'MaterialIcons/flash-on', 'category' => 'Welding'],
        ['name' => 'Chipping Hammer', 'icon' => 'MaterialIcons/gavel', 'category' => 'Welding'],
        ['name' => 'Wire Brush', 'icon' => 'MaterialIcons/brush', 'category' => 'Welding'],

        // Painting
        ['name' => 'Paint Roller Set', 'icon' => 'MaterialIcons/format-paint', 'category' => 'Painting'],
        ['name' => 'Paint Brushes', 'icon' => 'MaterialIcons/brush', 'category' => 'Painting'],
        ['name' => 'Paint Sprayer', 'icon' => 'MaterialIcons/air', 'category' => 'Painting'],
        ['name' => 'Drop Cloths', 'icon' => 'MaterialIcons/square', 'category' => 'Painting'],
        ['name' => 'Painter\'s Tape', 'icon' => 'MaterialIcons/circle', 'category' => 'Painting'],
        ['name' => 'Putty Knife', 'icon' => 'MaterialIcons/handyman', 'category' => 'Painting'],
        ['name' => 'Sandpaper', 'icon' => 'MaterialIcons/texture', 'category' => 'Painting'],
        ['name' => 'Ladder', 'icon' => 'MaterialIcons/stairs', 'category' => 'General'],

        // Masonry
        ['name' => 'Trowel', 'icon' => 'MaterialIcons/handyman', 'category' => 'Masonry'],
        ['name' => 'Spirit Level (Long)', 'icon' => 'MaterialIcons/align-horizontal-center', 'category' => 'Masonry'],
        ['name' => 'Masonry Hammer', 'icon' => 'MaterialIcons/gavel', 'category' => 'Masonry'],
        ['name' => 'Concrete Mixer', 'icon' => 'MaterialIcons/autorenew', 'category' => 'Masonry'],
        ['name' => 'Wheelbarrow', 'icon' => 'MaterialIcons/shopping-cart', 'category' => 'Masonry'],
        ['name' => 'Shovel', 'icon' => 'MaterialIcons/outdoor-grill', 'category' => 'Masonry'],
        ['name' => 'Plumb Bob', 'icon' => 'MaterialIcons/vertical-align-bottom', 'category' => 'Masonry'],
        ['name' => 'Masonry Line', 'icon' => 'MaterialIcons/linear-scale', 'category' => 'Masonry'],

        // Cleaning
        ['name' => 'Vacuum Cleaner', 'icon' => 'MaterialIcons/cleaning-services', 'category' => 'Cleaning'],
        ['name' => 'Mop & Bucket', 'icon' => 'MaterialIcons/wash', 'category' => 'Cleaning'],
        ['name' => 'Broom', 'icon' => 'MaterialIcons/sweep', 'category' => 'Cleaning'],
        ['name' => 'Cleaning Chemicals', 'icon' => 'MaterialIcons/science', 'category' => 'Cleaning'],
        ['name' => 'Microfiber Cloths', 'icon' => 'MaterialIcons/auto-awesome', 'category' => 'Cleaning'],
        ['name' => 'Scrub Brush', 'icon' => 'MaterialIcons/brush', 'category' => 'Cleaning'],
        ['name' => 'Squeegee', 'icon' => 'MaterialIcons/water-drop', 'category' => 'Cleaning'],
        ['name' => 'Gloves', 'icon' => 'MaterialIcons/pan-tool', 'category' => 'Cleaning'],

        // Gardening
        ['name' => 'Lawn Mower', 'icon' => 'MaterialIcons/grass', 'category' => 'Gardening'],
        ['name' => 'Hedge Trimmer', 'icon' => 'MaterialIcons/content-cut', 'category' => 'Gardening'],
        ['name' => 'Rake', 'icon' => 'MaterialIcons/auto-fix-high', 'category' => 'Gardening'],
        ['name' => 'Shovel (Garden)', 'icon' => 'MaterialIcons/outdoor-grill', 'category' => 'Gardening'],
        ['name' => 'Watering Can', 'icon' => 'MaterialIcons/opacity', 'category' => 'Gardening'],
        ['name' => 'Pruning Shears', 'icon' => 'MaterialIcons/cut', 'category' => 'Gardening'],
        ['name' => 'Wheelbarrow (Garden)', 'icon' => 'MaterialIcons/shopping-cart', 'category' => 'Gardening'],
        ['name' => 'Fumigation Sprayer', 'icon' => 'MaterialIcons/pest-control', 'category' => 'Gardening'],

        // Automotive
        ['name' => 'Car Jack', 'icon' => 'MaterialIcons/car-repair', 'category' => 'Automotive'],
        ['name' => 'Tyre Iron', 'icon' => 'MaterialIcons/tire-repair', 'category' => 'Automotive'],
        ['name' => 'Spanner Set', 'icon' => 'MaterialIcons/build', 'category' => 'Automotive'],
        ['name' => 'OBD Scanner', 'icon' => 'MaterialIcons/car-info', 'category' => 'Automotive'],
        ['name' => 'Oil Filter Wrench', 'icon' => 'MaterialIcons/oil-barrel', 'category' => 'Automotive'],
        ['name' => 'Jumper Cables', 'icon' => 'MaterialIcons/battery-charging-full', 'category' => 'Automotive'],
        ['name' => 'Pressure Gauge', 'icon' => 'MaterialIcons/speed', 'category' => 'Automotive'],
        ['name' => 'Car Wash Kit', 'icon' => 'MaterialIcons/local-car-wash', 'category' => 'Automotive'],
        ['name' => 'Wheel Alignment Machine', 'icon' => 'MaterialIcons/tune', 'category' => 'Automotive'],
        ['name' => 'AC Manifold Gauge Set', 'icon' => 'MaterialIcons/device-thermostat', 'category' => 'Automotive'],
        ['name' => 'Brake Caliper Tool', 'icon' => 'MaterialIcons/warning', 'category' => 'Automotive'],
        ['name' => 'Engine Hoist / Crane', 'icon' => 'MaterialIcons/settings', 'category' => 'Automotive'],
        ['name' => 'Spring Compressor', 'icon' => 'MaterialIcons/build', 'category' => 'Automotive'],
        ['name' => 'Multimeter (Automotive)', 'icon' => 'MaterialIcons/electrical-services', 'category' => 'Automotive'],
        ['name' => 'Radiator Pressure Tester', 'icon' => 'MaterialIcons/device-thermostat', 'category' => 'Automotive'],
        ['name' => 'Clutch Alignment Tool', 'icon' => 'MaterialIcons/settings-suggest', 'category' => 'Automotive'],
        ['name' => 'Exhaust Welding Machine', 'icon' => 'MaterialIcons/air', 'category' => 'Automotive'],
        ['name' => 'Spray Gun & Compressor', 'icon' => 'MaterialIcons/format-paint', 'category' => 'Automotive'],
        ['name' => 'Windscreen Removal Kit', 'icon' => 'MaterialIcons/window', 'category' => 'Automotive'],
        ['name' => 'Upholstery Sewing Machine', 'icon' => 'MaterialIcons/chair', 'category' => 'Automotive'],
        ['name' => 'Tow Truck / Recovery Vehicle', 'icon' => 'MaterialIcons/local-shipping', 'category' => 'Automotive'],

        ['name' => 'Vacuum Pump', 'icon' => 'MaterialIcons/compress', 'category' => 'Automotive'],
        ['name' => 'Torque Wrench', 'icon' => 'MaterialIcons/build', 'category' => 'Automotive'],
        ['name' => 'Socket Set', 'icon' => 'MaterialIcons/build-circle', 'category' => 'Automotive'],
        ['name' => 'Coolant Tester', 'icon' => 'MaterialIcons/device-thermostat', 'category' => 'Automotive'],
        ['name' => 'Hammer & Dolly Set', 'icon' => 'MaterialIcons/gavel', 'category' => 'Automotive'],
        ['name' => 'Masking Tape & Paper', 'icon' => 'MaterialIcons/sticky-note-2', 'category' => 'Automotive'],
        ['name' => 'Glass Sealant / Adhesive', 'icon' => 'MaterialIcons/water-drop', 'category' => 'Automotive'],
        ['name' => 'Safety Gloves', 'icon' => 'MaterialIcons/pan-tool', 'category' => 'General'],
        ['name' => 'Safety Straps', 'icon' => 'MaterialIcons/linear-scale', 'category' => 'Automotive'],
        ['name' => 'Warning Triangle / Beacon', 'icon' => 'MaterialIcons/warning', 'category' => 'Automotive'],

        // Tech
        ['name' => 'Screwdriver Kit (Precision)', 'icon' => 'MaterialIcons/build', 'category' => 'Tech'],
        ['name' => 'Multimeter (Tech)', 'icon' => 'MaterialIcons/electrical-services', 'category' => 'Tech'],
        ['name' => 'Soldering Iron', 'icon' => 'MaterialIcons/whatshot', 'category' => 'Tech'],
        ['name' => 'Anti‑static Wrist Strap', 'icon' => 'MaterialIcons/wifi-protected-setup', 'category' => 'Tech'],
        ['name' => 'Prying Tools', 'icon' => 'MaterialIcons/pan-tool', 'category' => 'Tech'],
        ['name' => 'USB Tester', 'icon' => 'MaterialIcons/usb', 'category' => 'Tech'],
        ['name' => 'Network Cable Tester', 'icon' => 'MaterialIcons/network-check', 'category' => 'Tech'],
        ['name' => 'Crimping Tool', 'icon' => 'MaterialIcons/compress', 'category' => 'Tech'],

        // Photography
        ['name' => 'DSLR Camera', 'icon' => 'MaterialIcons/photo-camera', 'category' => 'Photography'],
        ['name' => 'Tripod', 'icon' => 'MaterialIcons/tripod', 'category' => 'Photography'],
        ['name' => 'Lighting Kit', 'icon' => 'MaterialIcons/wb-sunny', 'category' => 'Photography'],
        ['name' => 'Lens Kit', 'icon' => 'MaterialIcons/camera', 'category' => 'Photography'],
        ['name' => 'Memory Cards', 'icon' => 'MaterialIcons/sd-card', 'category' => 'Photography'],
        ['name' => 'External Flash', 'icon' => 'MaterialIcons/flash-on', 'category' => 'Photography'],
        ['name' => 'Backdrop Stand', 'icon' => 'MaterialIcons/wallpaper', 'category' => 'Photography'],
        ['name' => 'Reflector', 'icon' => 'MaterialIcons/brightness-5', 'category' => 'Photography'],

        // Beauty
        ['name' => 'Makeup Kit', 'icon' => 'MaterialIcons/brush', 'category' => 'Beauty'],
        ['name' => 'Hair Clipper', 'icon' => 'MaterialIcons/content-cut', 'category' => 'Beauty'],
        ['name' => 'Hair Dryer', 'icon' => 'MaterialIcons/air', 'category' => 'Beauty'],
        ['name' => 'Curling Iron', 'icon' => 'MaterialIcons/autorenew', 'category' => 'Beauty'],
        ['name' => 'Manicure Set', 'icon' => 'MaterialIcons/pan-tool', 'category' => 'Beauty'],
        ['name' => 'Gele Materials', 'icon' => 'MaterialIcons/auto-awesome', 'category' => 'Beauty'],
        ['name' => 'Waxing Kit', 'icon' => 'MaterialIcons/spa', 'category' => 'Beauty'],
        ['name' => 'Makeup Brushes', 'icon' => 'MaterialIcons/brush', 'category' => 'Beauty'],

        // Tailoring
        ['name' => 'Sewing Machine', 'icon' => 'MaterialIcons/sewing', 'category' => 'Tailoring'],
        ['name' => 'Measuring Tape (Tailor)', 'icon' => 'MaterialIcons/straighten', 'category' => 'Tailoring'],
        ['name' => 'Scissors (Fabric)', 'icon' => 'MaterialIcons/content-cut', 'category' => 'Tailoring'],
        ['name' => 'Iron', 'icon' => 'MaterialIcons/local-laundry-service', 'category' => 'Tailoring'],
        ['name' => 'Needle Set', 'icon' => 'MaterialIcons/fiber-pin', 'category' => 'Tailoring'],
        ['name' => 'Thread Assortment', 'icon' => 'MaterialIcons/circle', 'category' => 'Tailoring'],
        ['name' => 'Seam Ripper', 'icon' => 'MaterialIcons/delete', 'category' => 'Tailoring'],
        ['name' => 'Cutting Mat', 'icon' => 'MaterialIcons/square', 'category' => 'Tailoring'],

        // Leather Works
        ['name' => 'Leather Awl', 'icon' => 'MaterialIcons/fiber-pin', 'category' => 'Leather'],
        ['name' => 'Leather Needles', 'icon' => 'MaterialIcons/linear-scale', 'category' => 'Leather'],
        ['name' => 'Leather Punch', 'icon' => 'MaterialIcons/circle', 'category' => 'Leather'],
        ['name' => 'Cutting Mat (Leather)', 'icon' => 'MaterialIcons/square', 'category' => 'Leather'],
        ['name' => 'Edge Beveler', 'icon' => 'MaterialIcons/horizontal-rule', 'category' => 'Leather'],
        ['name' => 'Mallet', 'icon' => 'MaterialIcons/gavel', 'category' => 'Leather'],
        ['name' => 'Leather Dye', 'icon' => 'MaterialIcons/format-paint', 'category' => 'Leather'],
        ['name' => 'Skiving Knife', 'icon' => 'MaterialIcons/cut', 'category' => 'Leather'],

        // Moving
        ['name' => 'Hand Truck / Dolly', 'icon' => 'MaterialIcons/local-shipping', 'category' => 'Moving'],
        ['name' => 'Moving Blankets', 'icon' => 'MaterialIcons/bed', 'category' => 'Moving'],
        ['name' => 'Straps', 'icon' => 'MaterialIcons/linear-scale', 'category' => 'Moving'],
        ['name' => 'Work Gloves', 'icon' => 'MaterialIcons/pan-tool', 'category' => 'General'],

        // General Safety
        ['name' => 'Safety Goggles', 'icon' => 'MaterialIcons/visibility', 'category' => 'General'],
        ['name' => 'Ear Protection', 'icon' => 'MaterialIcons/hearing', 'category' => 'General'],
        ['name' => 'Dust Mask', 'icon' => 'MaterialIcons/masks', 'category' => 'General'],
        ['name' => 'Toolbox', 'icon' => 'MaterialIcons/inventory', 'category' => 'General'],

        // Kitchen & Cooking
        ['name' => 'Washing Machine', 'icon' => 'MaterialIcons/local-laundry-service', 'category' => 'Appliances'],
        ['name' => 'Dish Soap', 'icon' => 'MaterialIcons/cleaning-services', 'category' => 'Kitchen'],
        ['name' => 'Sponge', 'icon' => 'MaterialIcons/cleaning-services', 'category' => 'Kitchen'],
        ['name' => 'Cooking Utensils', 'icon' => 'MaterialIcons/restaurant', 'category' => 'Kitchen'],
        ['name' => 'Pots & Pans', 'icon' => 'MaterialIcons/kitchen', 'category' => 'Kitchen'],
        ['name' => 'Knife Set', 'icon' => 'MaterialIcons/cut', 'category' => 'Kitchen'],
        ['name' => 'Food Containers', 'icon' => 'MaterialIcons/inventory', 'category' => 'Kitchen'],
        ['name' => 'Deep Fryer', 'icon' => 'MaterialIcons/fastfood', 'category' => 'Kitchen'],
        ['name' => 'Mixing Bowls', 'icon' => 'MaterialIcons/blender', 'category' => 'Kitchen'],
        ['name' => 'Baking Sheets', 'icon' => 'MaterialIcons/cake', 'category' => 'Kitchen'],
        ['name' => 'Blender', 'icon' => 'MaterialIcons/blender', 'category' => 'Kitchen'],
        ['name' => 'Cocktail Shaker', 'icon' => 'MaterialIcons/local-bar', 'category' => 'Kitchen'],
        ['name' => 'Jigger', 'icon' => 'MaterialIcons/local-drink', 'category' => 'Kitchen'],
        ['name' => 'Oven', 'icon' => 'MaterialIcons/kitchen', 'category' => 'Kitchen'],
        ['name' => 'Cake Pans', 'icon' => 'MaterialIcons/cake', 'category' => 'Kitchen'],
        ['name' => 'Food Warmers', 'icon' => 'MaterialIcons/outdoor-grill', 'category' => 'Catering'],

        // Tutoring & Training
        ['name' => 'Whiteboard', 'icon' => 'MaterialIcons/edit', 'category' => 'Training'],
        ['name' => 'Markers', 'icon' => 'MaterialIcons/edit', 'category' => 'Training'],
        ['name' => 'Musical Instrument', 'icon' => 'MaterialIcons/piano', 'category' => 'Training'],
        ['name' => 'Laptop', 'icon' => 'MaterialIcons/laptop', 'category' => 'Tech'],
        ['name' => 'Computer', 'icon' => 'MaterialIcons/computer', 'category' => 'Tech'],
        ['name' => 'Yoga Mat', 'icon' => 'MaterialIcons/fitness-center', 'category' => 'Fitness'],
        ['name' => 'Resistance Bands', 'icon' => 'MaterialIcons/fitness-center', 'category' => 'Fitness'],

        // HVAC / Appliances
        ['name' => 'Gas Manifold Gauge', 'icon' => 'MaterialIcons/speed', 'category' => 'HVAC'],

        // Painting / POP
        ['name' => 'POP Trowel', 'icon' => 'MaterialIcons/handyman', 'category' => 'Painting'],
        ['name' => 'Utility Knife', 'icon' => 'MaterialIcons/cut', 'category' => 'General'],
        ['name' => 'Smoothing Tool', 'icon' => 'MaterialIcons/auto-awesome', 'category' => 'Painting'],

        // Tiling
        ['name' => 'Tile Cutter', 'icon' => 'MaterialIcons/content-cut', 'category' => 'Tiling'],
        ['name' => 'Grout Float', 'icon' => 'MaterialIcons/handyman', 'category' => 'Tiling'],

        // Masonry
        ['name' => 'Rubber Mallet', 'icon' => 'MaterialIcons/gavel', 'category' => 'Masonry'],

        // Gardening
        ['name' => 'Hoe', 'icon' => 'MaterialIcons/agriculture', 'category' => 'Gardening'],
        ['name' => 'Pool Net', 'icon' => 'MaterialIcons/pool', 'category' => 'Pool'],
        ['name' => 'Pool Brush', 'icon' => 'MaterialIcons/brush', 'category' => 'Pool'],
        ['name' => 'Water Testing Kit', 'icon' => 'MaterialIcons/science', 'category' => 'Pool'],
        ['name' => 'Scoop', 'icon' => 'MaterialIcons/pan-tool', 'category' => 'General'],

        // Driving (these might be misplaced; consider removing or adding proper tools)
        ['name' => 'Car', 'icon' => 'MaterialIcons/directions-car', 'category' => 'Driving'],
        ['name' => 'Bicycle', 'icon' => 'MaterialIcons/directions-bike', 'category' => 'Driving'],

        // Automotive
        ['name' => 'Polisher', 'icon' => 'MaterialIcons/auto-awesome', 'category' => 'Automotive'],
        ['name' => 'Tyre Repair Kit', 'icon' => 'MaterialIcons/tire-repair', 'category' => 'Automotive'],
        ['name' => 'Oil Drain Pan', 'icon' => 'MaterialIcons/oil-barrel', 'category' => 'Automotive'],

        // Beauty
        ['name' => 'Comb Set', 'icon' => 'MaterialIcons/content-cut', 'category' => 'Beauty'],
        ['name' => 'Hair Straightener', 'icon' => 'MaterialIcons/straighten', 'category' => 'Beauty'],
        ['name' => 'Eyelash Kit', 'icon' => 'MaterialIcons/visibility', 'category' => 'Beauty'],

        // Events & DJ
        // Event Planning & Coordination
        ['name' => 'Smartphone with Planner Apps', 'icon' => 'MaterialIcons/phone-android', 'category' => 'Events'],
        ['name' => 'Laptop / Tablet', 'icon' => 'MaterialIcons/laptop', 'category' => 'Events'],
        ['name' => 'Event Timeline Template', 'icon' => 'MaterialIcons/event-note', 'category' => 'Events'],
        ['name' => 'Vendor Contact List', 'icon' => 'MaterialIcons/contacts', 'category' => 'Events'],
        ['name' => 'Clipboard / Planner', 'icon' => 'MaterialIcons/assignment', 'category' => 'Events'],
        ['name' => 'Sewing Kit / Safety Pins', 'icon' => 'MaterialIcons/sewing', 'category' => 'Events'],

        // Live Band
        ['name' => 'Musical Instruments', 'icon' => 'MaterialIcons/music-note', 'category' => 'Events'],
        ['name' => 'DJ Controller', 'icon' => 'MaterialIcons/music-note', 'category' => 'Events'],
        ['name' => 'Speakers', 'icon' => 'MaterialIcons/speaker', 'category' => 'Events'],
        ['name' => 'Mixer', 'icon' => 'MaterialIcons/tune', 'category' => 'Events'],
        ['name' => 'Microphones', 'icon' => 'MaterialIcons/mic', 'category' => 'Events'],
        ['name' => 'Microphone', 'icon' => 'MaterialIcons/mic', 'category' => 'Events'],
        ['name' => 'Fabric', 'icon' => 'MaterialIcons/checkroom', 'category' => 'Events'],
        ['name' => 'Lighting', 'icon' => 'MaterialIcons/wb-sunny', 'category' => 'Events'],

        // Add these to your ToolSeeder
        ['name' => 'Digital Printer', 'icon' => 'MaterialIcons/print', 'category' => 'Printing'],
        ['name' => 'Large Format Printer', 'icon' => 'MaterialIcons/photo', 'category' => 'Printing'],
        ['name' => 'Screen Printing Press', 'icon' => 'MaterialIcons/style', 'category' => 'Printing'],
        ['name' => 'Heat Press', 'icon' => 'MaterialIcons/whatshot', 'category' => 'Printing'],
        ['name' => 'Guillotine / Paper Cutter', 'icon' => 'MaterialIcons/content-cut', 'category' => 'Printing'],
        ['name' => 'Vinyl Cutter', 'icon' => 'MaterialIcons/wallpaper', 'category' => 'Printing'],
        ['name' => 'Laminating Machine', 'icon' => 'MaterialIcons/file-copy', 'category' => 'Printing'],
        ['name' => 'Mitre Saw', 'icon' => 'MaterialIcons/cut', 'category' => 'Framing'],
        ['name' => 'Staple Gun', 'icon' => 'MaterialIcons/hardware', 'category' => 'Framing'],
        ['name' => 'Glass Cutter', 'icon' => 'MaterialIcons/crop', 'category' => 'Framing'],
        ['name' => 'Wood Varnish/Paint', 'icon' => 'MaterialIcons/format-paint', 'category' => 'Framing'],

        // Photography / Videography
        ['name' => 'Camera', 'icon' => 'MaterialIcons/photo-camera', 'category' => 'Photography'],
        ['name' => 'Backdrop', 'icon' => 'MaterialIcons/wallpaper', 'category' => 'Photography'],
        ['name' => 'Video Camera', 'icon' => 'MaterialIcons/videocam', 'category' => 'Videography'],

        // Tech Accessories
        ['name' => 'USB Drive', 'icon' => 'MaterialIcons/usb', 'category' => 'Tech'],
        ['name' => 'USB Cable', 'icon' => 'MaterialIcons/usb', 'category' => 'Tech'],

        // ==================== NEW TOOLS FOR RECENT SERVICES ====================

        // Kitchen/Catering
        ['name' => 'Shawarma Grill/Griddle', 'icon' => 'MaterialIcons/restaurant', 'category' => 'Kitchen'],
        ['name' => 'Sharp Knife', 'icon' => 'MaterialIcons/cut', 'category' => 'Kitchen'],
        ['name' => 'Tongs', 'icon' => 'MaterialIcons/pan-tool', 'category' => 'Kitchen'],
        ['name' => 'Parchment Paper', 'icon' => 'MaterialIcons/description', 'category' => 'Kitchen'],
        ['name' => 'Dough Scraper', 'icon' => 'MaterialIcons/pan-tool', 'category' => 'Kitchen'],
        ['name' => 'Oil Thermometer', 'icon' => 'MaterialIcons/speed', 'category' => 'Kitchen'],

        // HVAC/Appliance Repair
        ['name' => 'Refrigerant Gauge', 'icon' => 'MaterialIcons/speed', 'category' => 'HVAC'],
        ['name' => 'Leak Detector', 'icon' => 'MaterialIcons/science', 'category' => 'HVAC'],

        // Generator Repair
        ['name' => 'Compression Tester', 'icon' => 'MaterialIcons/speed', 'category' => 'Automotive'],
        ['name' => 'Spark Plug Wrench', 'icon' => 'MaterialIcons/build', 'category' => 'Automotive'],

        // Plumbing
        ['name' => 'Water Pump Tools', 'icon' => 'MaterialIcons/plumbing', 'category' => 'Plumbing'],

        // Carpet Fitting
        ['name' => 'Carpet Knife', 'icon' => 'MaterialIcons/cut', 'category' => 'General'],
        ['name' => 'Carpet Stretcher', 'icon' => 'MaterialIcons/handyman', 'category' => 'General'],
        ['name' => 'Knee Kicker', 'icon' => 'MaterialIcons/handyman', 'category' => 'General'],
        ['name' => 'Seam Roller', 'icon' => 'MaterialIcons/handyman', 'category' => 'General'],

        // Nail Extensions
        ['name' => 'Nail File', 'icon' => 'MaterialIcons/pan-tool', 'category' => 'Beauty'],
        ['name' => 'UV/LED Lamp', 'icon' => 'MaterialIcons/lightbulb', 'category' => 'Beauty'],
        ['name' => 'Acrylic Brush', 'icon' => 'MaterialIcons/brush', 'category' => 'Beauty'],
        ['name' => 'Nail Drill', 'icon' => 'MaterialIcons/build', 'category' => 'Beauty'],

        // Upholstery
        ['name' => 'Upholstery Needles', 'icon' => 'MaterialIcons/fiber-pin', 'category' => 'Carpentry'],
        ['name' => 'Webbing Stretcher', 'icon' => 'MaterialIcons/handyman', 'category' => 'Carpentry'],
        ['name' => 'Foam Cutter', 'icon' => 'MaterialIcons/cut', 'category' => 'Carpentry'],

        // Digital / Software
        ['name' => 'Code Editor', 'icon' => 'MaterialIcons/code', 'category' => 'Tech'],
        ['name' => 'Graphic Software', 'icon' => 'MaterialIcons/design-services', 'category' => 'Creative'],
        ['name' => 'Design Software', 'icon' => 'MaterialIcons/design-services', 'category' => 'Creative'],
        ['name' => 'Internet Connection', 'icon' => 'MaterialIcons/wifi', 'category' => 'General'],
        ['name' => 'Laptop / Desktop', 'icon' => 'MaterialIcons/laptop', 'category' => 'Tech'],
        ['name' => 'Video Editing Software', 'icon' => 'MaterialIcons/movie-edit', 'category' => 'Creative'],
        ['name' => 'External Hard Drive', 'icon' => 'MaterialIcons/usb', 'category' => 'Tech'],
        ['name' => 'Projector', 'icon' => 'MaterialIcons/projector', 'category' => 'Training'],
        ['name' => 'Sample Domain & Hosting Account', 'icon' => 'MaterialIcons/web', 'category' => 'Tech'],

        ['name' => 'Photo Editing Software', 'icon' => 'MaterialIcons/tune', 'category' => 'Digital'],
        ['name' => 'Presentation Software', 'icon' => 'MaterialIcons/slideshow', 'category' => 'Digital'],
        ['name' => 'Animation Software', 'icon' => 'MaterialIcons/movie-filter', 'category' => 'Digital'],
        ['name' => 'Roofing Nails / Screws', 'icon' => 'MaterialIcons/hardware', 'category' => 'Carpentry'],
        ['name' => 'Nails / Formwork Timber', 'icon' => 'MaterialIcons/hardware', 'category' => 'Carpentry'],
        ['name' => 'Rebar / Wire Mesh', 'icon' => 'MaterialIcons/grid-on', 'category' => 'Carpentry'],

        // Voice-over
        ['name' => 'Condenser Microphone', 'icon' => 'MaterialIcons/mic', 'category' => 'Creative'],
        ['name' => 'Audio Interface', 'icon' => 'MaterialIcons/settings-input-component', 'category' => 'Creative'],
        ['name' => 'Pop Filter', 'icon' => 'MaterialIcons/mic', 'category' => 'Creative'],
        ['name' => 'Soundproof / Quiet Room', 'icon' => 'MaterialIcons/volume-mute', 'category' => 'Creative'],

        // Drawing & Illustration
        ['name' => 'Drawing Tablet', 'icon' => 'MaterialIcons/edit', 'category' => 'Creative'],
        ['name' => 'Pencils / Pens / Markers', 'icon' => 'MaterialIcons/edit', 'category' => 'Creative'],
        ['name' => 'Quality Paper', 'icon' => 'MaterialIcons/description', 'category' => 'Creative'],
        ['name' => 'Calligraphy Pens', 'icon' => 'MaterialIcons/format-size', 'category' => 'Creative'],
        ['name' => 'Ink', 'icon' => 'MaterialIcons/opacity', 'category' => 'Creative'],

        // Tie-dye / Adire
        ['name' => 'Fabric Dyes (indigo, colors)', 'icon' => 'MaterialIcons/colorize', 'category' => 'Creative'],
        ['name' => 'Wax / Rubber Bands', 'icon' => 'MaterialIcons/circle', 'category' => 'Creative'],
        ['name' => 'Fabric (cotton)', 'icon' => 'MaterialIcons/checkroom', 'category' => 'Creative'],

        // Beadwork & Jewellery
        ['name' => 'Beads Assortment', 'icon' => 'MaterialIcons/diamond', 'category' => 'Creative'],
        ['name' => 'Pliers', 'icon' => 'MaterialIcons/handyman', 'category' => 'Creative'],
        ['name' => 'Thread / Wire', 'icon' => 'MaterialIcons/linear-scale', 'category' => 'Creative'],
        ['name' => 'Clasps / Findings', 'icon' => 'MaterialIcons/link', 'category' => 'Creative'],

        // Tech
        ['name' => 'Design Software', 'icon' => 'MaterialIcons/design-services', 'category' => 'Tech'],

        // Dispatch
        ['name' => 'Motorcycle', 'icon' => 'MaterialIcons/two-wheeler', 'category' => 'Transport'],
        ['name' => 'Helmet', 'icon' => 'MaterialIcons/safety-helmet', 'category' => 'Safety'],
        ['name' => 'Smartphone', 'icon' => 'MaterialIcons/phone-android', 'category' => 'General'],
    ];

    public function run(): void
    {
        foreach ($this->tools as $tool) {
            Tool::updateOrCreate(
                ['slug' => Str::slug($tool['name'])],
                array_merge($tool, ['is_active' => true])
            );
        }
    }
}
