<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class ServiceCategorySeeder extends Seeder
{
    private array $tree = [
        // ============================================================
        // GROUP: care_wellness → Home chores & care
        // ============================================================
        [
            'group' => 'care_wellness',
            'categories' => [
                [
                    'name' => 'Cleaning Services',
                    'slug' => 'cleaning-services',
                    'icon' => 'MaterialIcons/cleaning-services',
                    'services' => [
                        ['name' => 'General house cleaning', 'slug' => 'general-house-cleaning', 'price' => 1500, 'icon' => 'MaterialIcons/cleaning-services', 'avg_hours' => 2],
                        ['name' => 'Deep cleaning', 'slug' => 'deep-cleaning', 'price' => 2000, 'icon' => 'MaterialIcons/sanitizer', 'avg_hours' => 5],
                        ['name' => 'Post-construction cleaning', 'slug' => 'post-construction-cleaning', 'price' => 2500, 'icon' => 'MaterialIcons/construction', 'avg_hours' => 6],
                        ['name' => 'Laundry & ironing', 'slug' => 'laundry-ironing', 'price' => 1500, 'icon' => 'MaterialIcons/local-laundry-service', 'avg_hours' => 2],
                        ['name' => 'Dish washing', 'slug' => 'dish-washing', 'price' => 1300, 'icon' => 'MaterialIcons/dishwasher', 'avg_hours' => 1],
                    ],
                ],
                [
                    'name' => 'Catering & Cooking',
                    'description' => 'Catering, cooking & baking services',
                    'slug' => 'catering-cooking-baking',
                    'icon' => 'MaterialIcons/restaurant',
                    'services' => [
                        // Daily cooking
                        ['name' => 'Private Chef service', 'slug' => 'private-chef-service', 'price' => 2500, 'icon' => 'MaterialIcons/food-bank', 'avg_hours' => 3],
                        ['name' => 'Nigerian soups & swallows', 'slug' => 'nigerian-soups-swallows', 'price' => 3000, 'icon' => 'MaterialIcons/food-bank', 'avg_hours' => 4],
                        ['name' => 'Meal prep service', 'slug' => 'meal-prep-service', 'price' => 2000, 'icon' => 'MaterialIcons/food-bank', 'avg_hours' => 3],

                        // Catering
                        ['name' => 'Catering services', 'slug' => 'catering-services', 'price' => 2500, 'icon' => 'MaterialIcons/restaurant', 'avg_hours' => 6],
                        ['name' => 'Small chops & finger foods', 'slug' => 'small-chops-finger-foods', 'price' => 2500, 'icon' => 'MaterialIcons/fastfood', 'avg_hours' => 3],
                        ['name' => 'Shawarma party pack', 'slug' => 'shawarma-party-pack', 'price' => 4000, 'icon' => 'MaterialIcons/fastfood', 'avg_hours' => 3],

                        // Baking
                        ['name' => 'Cake baking', 'slug' => 'cake-baking', 'price' => 3000, 'icon' => 'MaterialIcons/cake', 'avg_hours' => 4],
                        ['name' => 'Bread & pastry baking', 'slug' => 'bread-pastry-baking', 'price' => 2500, 'icon' => 'MaterialIcons/cake', 'avg_hours' => 4],

                        // Drinks
                        ['name' => 'Drinks & cocktail service', 'slug' => 'drinks-cocktail-service', 'price' => 2500, 'icon' => 'MaterialIcons/local-bar', 'avg_hours' => 2],
                    ],
                ],

                // =========================
                // 🎓 TUTORING & TRAINING
                // =========================
                [
                    'name' => 'Tutoring & Training',
                    'slug' => 'tutoring-training',
                    'display_group' => 'care_wellness',
                    'icon' => 'MaterialIcons/school',
                    'services' => [
                        ['name' => 'Home tutoring', 'slug' => 'home-tutoring', 'price' => 2000, 'icon' => 'MaterialIcons/home', 'avg_hours' => 2],
                        ['name' => 'Exam prep', 'slug' => 'exam-prep', 'price' => 2000, 'icon' => 'MaterialIcons/assignment', 'avg_hours' => 2],
                        ['name' => 'Music lessons', 'slug' => 'music-lessons', 'price' => 200, 'icon' => 'MaterialIcons/piano', 'avg_hours' => 2],
                        ['name' => 'Language lessons', 'slug' => 'language-lessons', 'price' => 2000, 'icon' => 'MaterialIcons/language', 'avg_hours' => 2],
                        ['name' => 'Computer training', 'slug' => 'computer-training', 'price' => 2000, 'icon' => 'MaterialIcons/laptop', 'avg_hours' => 2],
                        ['name' => 'Fitness training', 'slug' => 'fitness-training', 'price' => 2000, 'icon' => 'MaterialIcons/fitness-center', 'avg_hours' => 1],
                        ['name' => 'Web design', 'slug' => 'web-design', 'price' => 3000, 'icon' => 'MaterialIcons/web', 'avg_hours' => 2],
                    ],
                ],
                [
                    'name' => 'Caregiving',
                    'slug' => 'caregiving',
                    'icon' => 'MaterialIcons/favorite',
                    'services' => [
                        // ⚠️ HIGH TRUST: Should require background check / certification
                        ['name' => 'Babysitting', 'slug' => 'babysitting', 'price' => 1200, 'icon' => 'MaterialIcons/child-care', 'avg_hours' => 4],
                        ['name' => 'Nanny service', 'slug' => 'nanny-service', 'price' => 1300, 'icon' => 'MaterialIcons/child-friendly', 'avg_hours' => 8],
                        ['name' => 'Elderly care', 'slug' => 'elderly-care', 'price' => 1600, 'icon' => 'MaterialIcons/elderly', 'avg_hours' => 4],
                        ['name' => 'Home assistance', 'slug' => 'home-assistance-caregiving', 'price' => 1500, 'icon' => 'MaterialIcons/home', 'avg_hours' => 3],
                    ],
                ],
            ],
        ],

        // ============================================================
        // GROUP: blue_collar → Skilled trades
        // ============================================================
        [
            'group' => 'blue_collar',
            'categories' => [
                [
                    'name' => 'Plumbing & Water',
                    'slug' => 'plumbing-water',
                    'icon' => 'MaterialIcons/plumbing',
                    'services' => [
                        ['name' => 'Leak repair', 'slug' => 'leak-repair', 'price' => 2000, 'icon' => 'MaterialIcons/water-damage', 'avg_hours' => 2],
                        ['name' => 'Burst pipe repair', 'slug' => 'burst-pipe-repair', 'price' => 3000, 'icon' => 'MaterialIcons/water-drop', 'avg_hours' => 3],
                        ['name' => 'Toilet repair & installation', 'slug' => 'toilet-repair-installation', 'price' => 2500, 'icon' => 'MaterialIcons/wc', 'avg_hours' => 2],
                        ['name' => 'Sink & tap installation', 'slug' => 'sink-tap-installation', 'price' => 2000, 'icon' => 'MaterialIcons/faucet', 'avg_hours' => 2],
                        ['name' => 'Shower installation', 'slug' => 'shower-installation', 'price' => 2500, 'icon' => 'MaterialIcons/shower', 'avg_hours' => 3],
                        ['name' => 'Water heater installation', 'slug' => 'water-heater-installation', 'price' => 3500, 'icon' => 'MaterialIcons/hot-tub', 'avg_hours' => 3],
                        [
                            'name' => 'Water Pump & Booster Installation',
                            'slug' => 'water-pump-booster-installation',
                            'price' => 3500,
                            'icon' => 'MaterialIcons/water-pump',
                            'avg_hours' => 3,
                        ],
                        // ⚠️ HIGH TRUST: Drinking water contamination risk
                        ['name' => 'Borehole repair', 'slug' => 'borehole-repair', 'price' => 4000, 'icon' => 'MaterialIcons/water-pump', 'avg_hours' => 4],
                        ['name' => 'Water tank installation', 'slug' => 'water-tank-installation', 'price' => 3000, 'icon' => 'MaterialIcons/storage', 'avg_hours' => 4],
                        ['name' => 'Pipe replacement', 'slug' => 'pipe-replacement', 'price' => 2500, 'icon' => 'MaterialIcons/pipe', 'avg_hours' => 3],
                    ],
                ],
                [
                    'name' => 'Electrical',
                    'slug' => 'electrical',
                    'icon' => 'MaterialIcons/electrical-services',
                    'services' => [
                        // ⚠️ HIGH TRUST: All electrical work should require certification
                        ['name' => 'House wiring', 'slug' => 'house-wiring', 'price' => 2800, 'icon' => 'MaterialIcons/cable', 'avg_hours' => 8],
                        ['name' => 'Fault detection & repair', 'slug' => 'fault-detection-repair', 'price' => 2300, 'icon' => 'MaterialIcons/troubleshoot', 'avg_hours' => 2],
                        ['name' => 'Socket & switch installation', 'slug' => 'socket-switch-installation', 'price' => 1800, 'icon' => 'MaterialIcons/power', 'avg_hours' => 1],
                        ['name' => 'Lighting installation', 'slug' => 'lighting-installation', 'price' => 2300, 'icon' => 'MaterialIcons/lightbulb', 'avg_hours' => 2],
                        // ⭐ NEW: Generator servicing
                        ['name' => 'Generator servicing & installation', 'slug' => 'generator-servicing-installation', 'price' => 2800, 'icon' => 'MaterialIcons/engineering', 'avg_hours' => 2],
                        [
                            'name' => 'Generator Repair & Overhaul',
                            'slug' => 'generator-repair-overhaul',
                            'price' => 3500,
                            'icon' => 'MaterialIcons/engineering',
                            'avg_hours' => 4,
                        ],
                        ['name' => 'Inverter installation', 'slug' => 'inverter-installation', 'price' => 3500, 'icon' => 'MaterialIcons/battery-charging-full', 'avg_hours' => 3],
                        // ⚠️ HIGH TRUST: High value equipment
                        ['name' => 'Solar panel installation', 'slug' => 'solar-panel-installation', 'price' => 3800, 'icon' => 'MaterialIcons/solar-power', 'avg_hours' => 6],
                        ['name' => 'Electrical maintenance', 'slug' => 'electrical-maintenance', 'price' => 2500, 'icon' => 'MaterialIcons/build-circle', 'avg_hours' => 2],
                    ],
                ],
                [
                    'name' => 'Home Appliances (HVAC)',
                    'slug' => 'home-appliances',
                    'icon' => 'MaterialIcons/ac-unit',
                    'services' => [
                        ['name' => 'AC installation & repair', 'slug' => 'ac-installation-repair', 'price' => 3500, 'icon' => 'MaterialIcons/ac-unit', 'avg_hours' => 4],
                        ['name' => 'AC servicing & gas refill', 'slug' => 'ac-servicing-gas-refill', 'price' => 2500, 'icon' => 'MaterialIcons/air', 'avg_hours' => 2],
                        ['name' => 'Fridge & Freezer  repair',  'slug' => 'fridge-freezer-repair', 'price' => 2500, 'icon' => 'MaterialIcons/kitchen', 'avg_hours' => 2],
                        ['name' => 'Washing machine repair', 'slug' => 'washing-machine-repair', 'price' => 2500, 'icon' => 'MaterialIcons/local-laundry-service', 'avg_hours' => 2],
                        ['name' => 'Microwave repair', 'slug' => 'microwave-repair', 'price' => 2000, 'icon' => 'MaterialIcons/microwave', 'avg_hours' => 2],
                        ['name' => 'Fan repair', 'slug' => 'fan-repair', 'price' => 1500, 'icon' => 'MaterialIcons/mode-fan', 'avg_hours' => 2],
                        ['name' => 'TV repair', 'slug' => 'tv-repair', 'price' => 2500, 'icon' => 'MaterialIcons/tv', 'avg_hours' => 3],
                    ],
                ],
                [
                    'name' => 'Carpentry & Furniture',
                    'slug' => 'carpentry-furniture',
                    'icon' => 'MaterialIcons/carpenter',
                    'services' => [
                        ['name' => 'Furniture making', 'slug' => 'furniture-making', 'price' => 2800, 'icon' => 'MaterialIcons/chair', 'avg_hours' => 8],
                        ['name' => 'Furniture repair', 'slug' => 'furniture-repair', 'price' => 2500, 'icon' => 'MaterialIcons/handyman', 'avg_hours' => 2],
                        ['name' => 'Wardrobe installation', 'slug' => 'wardrobe-installation', 'price' => 3000, 'icon' => 'MaterialIcons/checkroom', 'avg_hours' => 3],
                        ['name' => 'Kitchen cabinet installation', 'slug' => 'kitchen-cabinet-installation', 'price' => 3000, 'icon' => 'MaterialIcons/kitchen', 'avg_hours' => 4],
                        ['name' => 'Bed frame making', 'slug' => 'bed-frame-making', 'price' => 3000, 'icon' => 'MaterialIcons/bed', 'avg_hours' => 5],
                        ['name' => 'Door installation', 'slug' => 'door-installation', 'price' => 2500, 'icon' => 'MaterialIcons/door-front', 'avg_hours' => 3],
                        ['name' => 'Lock installation', 'slug' => 'lock-installation', 'price' => 1500, 'icon' => 'MaterialIcons/lock', 'avg_hours' => 1],
                        ['name' => 'Curtain & blind installation', 'slug' => 'curtain-blind-installation', 'price' => 2000, 'icon' => 'MaterialIcons/blinds', 'avg_hours' => 2],
                        ['name' => 'Mirror framing & installation', 'slug' => 'mirror-framing-installation', 'price' => 4000, 'icon' => 'MaterialIcons/aspect-ratio', 'avg_hours' => 4],
                        [
                            'name' => 'Sofa & Upholstery Repair',
                            'slug' => 'sofa-upholstery-repair',
                            'price' => 3500,
                            'icon' => 'MaterialIcons/chair',
                            'avg_hours' => 4,
                        ],
                        ['name' => 'Roofing & roof repair',                  'slug' => 'roofing-roof-repair',             'price' => 3500, 'icon' => 'MaterialIcons/roofing',       'avg_hours' => 8],
                        ['name' => 'Lintel & formwork installation',         'slug' => 'lintel-formwork-installation',    'price' => 3000, 'icon' => 'MaterialIcons/construction',   'avg_hours' => 4],
                        ['name' => 'Soakaway & septic tank cover construction', 'slug' => 'soakaway-cover-construction','price' => 4000, 'icon' => 'MaterialIcons/outdoor-grill', 'avg_hours' => 6],
                    ],
                ],
                [
                    'name' => 'Welding & Aluminum',
                    'description' => 'Welding & Aluminum Fabrication',
                    'slug' => 'welding-fabrication',
                    'icon' => 'MaterialIcons/precision-manufacturing',
                    'services' => [
                        // ['name' => 'Aluminum fabrication & installation', 'slug' => 'aluminum-fabrication-installation', 'price' => 3000, 'icon' => 'MaterialIcons/build', 'avg_hours' => 6],
                        ['name' => 'Gate fabrication', 'slug' => 'gate-fabrication', 'price' => 3000, 'icon' => 'MaterialIcons/gate', 'avg_hours' => 10],
                        ['name' => 'Window burglar proof', 'slug' => 'window-burglar-proof', 'price' => 2500, 'icon' => 'MaterialIcons/security', 'avg_hours' => 6],
                        ['name' => 'Staircase railing', 'slug' => 'staircase-railing', 'price' => 2500, 'icon' => 'MaterialIcons/stairs', 'avg_hours' => 8],
                        ['name' => 'Metal door repair', 'slug' => 'metal-door-repair', 'price' => 2300, 'icon' => 'MaterialIcons/door-back', 'avg_hours' => 2],
                        ['name' => 'General welding', 'slug' => 'general-welding', 'price' => 2800, 'icon' => 'MaterialIcons/build', 'avg_hours' => 2],
                        ['name' => 'Tank stand fabrication', 'slug' => 'tank-stand-fabrication', 'price' => 2800, 'icon' => 'MaterialIcons/water-tank', 'avg_hours' => 6],
                    ],
                ],
                [
                    'name' => 'Leather Works',
                    'slug' => 'leather-works',
                    'icon' => 'MaterialIcons/handyman',
                    'services' => [
                        // Covers custom shoes, sandals, traditional footwear
                        ['name' => 'Shoe & sandal making', 'slug' => 'shoe-sandal-making', 'price' => 3500, 'icon' => 'MaterialIcons/ice-skating', 'avg_hours' => 10],
                        // Covers sole replacement, stitching, polishing, dyeing
                        ['name' => 'Shoe repair & restoration', 'slug' => 'shoe-repair-restoration', 'price' => 2000, 'icon' => 'MaterialIcons/build-circle', 'avg_hours' => 2],
                        // Covers bags, wallets, belts, purses
                        ['name' => 'Bag & accessory making', 'slug' => 'bag-accessory-making', 'price' => 4000, 'icon' => 'MaterialIcons/shopping-bag', 'avg_hours' => 8],
                        // Covers bag, belt, wallet repair
                        ['name' => 'Bag & accessory repair', 'slug' => 'bag-accessory-repair', 'price' => 2500, 'icon' => 'MaterialIcons/handyman', 'avg_hours' => 2],
                        // Covers car seats, furniture, leather dyeing
                        ['name' => 'Traditional footwear', 'slug' => 'traditional-footwear', 'price' => 2500, 'icon' => 'MaterialIcons/history', 'avg_hours' => 8],
                    ],
                ],
            ],
        ],

        // ============================================================
        // GROUP: home_property → Home & property
        // ============================================================
        [
            'group' => 'home_property',
            'categories' => [
                [
                    'name' => 'Painting & Finishing',
                    'slug' => 'painting-finishing',
                    'icon' => 'MaterialIcons/format-paint',
                    'services' => [
                        ['name' => 'Decorative Finishing', 'slug' => 'decorative-finishing', 'price' => 2500, 'icon' => 'MaterialIcons/format-paint', 'avg_hours' => 4],
                        ['name' => 'Interior painting', 'slug' => 'interior-painting', 'price' => 2500, 'icon' => 'MaterialIcons/home', 'avg_hours' => 8],
                        ['name' => 'Exterior painting', 'slug' => 'exterior-painting', 'price' => 2800, 'icon' => 'MaterialIcons/house', 'avg_hours' => 12],
                        ['name' => 'POP ceiling installation', 'slug' => 'pop-ceiling-installation', 'price' => 3200, 'icon' => 'MaterialIcons/ceiling', 'avg_hours' => 10],
                        ['name' => 'Screeding', 'slug' => 'screeding', 'price' => 2800, 'icon' => 'MaterialIcons/square-foot', 'avg_hours' => 6],
                        ['name' => 'Wall finishing', 'slug' => 'wall-finishing', 'price' => 2500, 'icon' => 'MaterialIcons/wallpaper', 'avg_hours' => 4],
                        ['name' => 'Wallpaper installation', 'slug' => 'wallpaper-installation', 'price' => 2800, 'icon' => 'MaterialIcons/wallpaper', 'avg_hours' => 6],
                        ['name' => 'Vinyl & wall decal printing', 'slug' => 'vinyl-wall-decal-printing', 'price' => 3500, 'icon' => 'MaterialIcons/wallpaper', 'avg_hours' => 2],
                        ['name' => 'Tiling', 'slug' => 'tiling', 'price' => 3200, 'icon' => 'MaterialIcons/grid-on', 'avg_hours' => 9],
                        [
                            'name' => 'Carpet & Rug Fitting',
                            'slug' => 'carpet-rug-fitting',
                            'price' => 2500,
                            'icon' => 'MaterialIcons/carpenter',
                            'avg_hours' => 4,
                        ],
                    ],
                ],
                [
                    'name' => 'Masonry & Bricklaying',
                    'slug' => 'masonry-bricklaying',
                    'icon' => 'MaterialIcons/construction',
                    'services' => [
                        ['name' => 'Block laying', 'slug' => 'block-laying', 'price' => 3000, 'icon' => 'MaterialIcons/view-module', 'avg_hours' => 8],
                        ['name' => 'Plastering', 'slug' => 'plastering', 'price' => 2500, 'icon' => 'MaterialIcons/texture', 'avg_hours' => 6],
                        ['name' => 'Concrete work', 'slug' => 'concrete-work', 'price' => 3000, 'icon' => 'MaterialIcons/square-foot', 'avg_hours' => 6],
                        ['name' => 'Foundation repair', 'slug' => 'foundation-repair', 'price' => 3200, 'icon' => 'MaterialIcons/foundation', 'avg_hours' => 8],
                        ['name' => 'Fence construction', 'slug' => 'fence-construction', 'price' => 3000, 'icon' => 'MaterialIcons/fence', 'avg_hours' => 12],
                        ['name' => 'Interlock paving', 'slug' => 'interlock-paving', 'price' => 3300, 'icon' => 'MaterialIcons/grid-on', 'avg_hours' => 10],
                    ],
                ],
                [
                    'name' => 'Garden & Outdoor',
                    'slug' => 'garden-outdoor',
                    'icon' => 'MaterialIcons/yard',
                    'services' => [
                        ['name' => 'Grass cutting', 'slug' => 'grass-cutting', 'price' => 1500, 'icon' => 'MaterialIcons/grass', 'avg_hours' => 2],
                        ['name' => 'Gardening', 'slug' => 'gardening', 'price' => 1500, 'icon' => 'MaterialIcons/local-florist', 'avg_hours' => 3],
                        ['name' => 'Weed control', 'slug' => 'weed-control', 'price' => 1500, 'icon' => 'MaterialIcons/eco', 'avg_hours' => 2],
                        ['name' => 'Pool cleaning', 'slug' => 'pool-cleaning', 'price' => 3500, 'icon' => 'MaterialIcons/pool', 'avg_hours' => 3],
                        ['name' => 'Gutter cleaning', 'slug' => 'gutter-cleaning', 'price' => 2000, 'icon' => 'MaterialIcons/waterfall-chart', 'avg_hours' => 2],
                        // ⚠️ HIGH TRUST: Chemical handling
                        ['name' => 'Fumigation', 'slug' => 'fumigation', 'price' => 2500, 'icon' => 'MaterialIcons/pest-control', 'avg_hours' => 3],
                    ],
                ],
                [
                    'name' => 'Casual Support',
                    'slug' => 'casual-support',
                    'icon' => 'MaterialIcons/support-agent',
                    'services' => [
                        // Moved from Moving & Labour
                        ['name' => 'Market errands', 'slug' => 'market-errands', 'price' => 1300, 'icon' => 'MaterialIcons/shopping-bag', 'avg_hours' => 2],
                        ['name' => 'Errand services', 'slug' => 'errand-services', 'price' => 1300, 'icon' => 'MaterialIcons/directions-run', 'avg_hours' => 2],
                        ['name' => 'Home Assistance', 'slug' => 'home-assistance-casual', 'price' => 1500, 'icon' => 'MaterialIcons/home', 'avg_hours' => 3],
                        ['name' => 'Security guard (event/compound)', 'slug' => 'security-guard', 'price' => 2000, 'icon' => 'MaterialIcons/security', 'avg_hours' => 8],
                        ['name' => 'Sales Assistance',  'slug' => 'sales-assistance-casual',  'price' => 1500, 'icon' => 'MaterialIcons/storefront', 'avg_hours' => 4],
                        ['name' => 'Office Assistance', 'slug' => 'office-assistance', 'price' => 1500, 'icon' => 'MaterialIcons/desk', 'avg_hours' => 8],
                    ],
                ],
            ],
        ],


        // ============================================================
        // GROUP: personal_artisan → Personal & beauty
        // ============================================================
        [
            'group' => 'personal_artisan',
            'categories' => [
                [
                    'name' => 'Beauty & Grooming',
                    'slug' => 'beauty-grooming',
                    'icon' => 'MaterialIcons/face',
                    'services' => [
                        ['name' => 'Barbing', 'slug' => 'barbing', 'price' => 1500, 'icon' => 'MaterialIcons/face', 'avg_hours' => 1],
                        ['name' => 'Makeup', 'slug' => 'makeup', 'price' => 2500, 'icon' => 'MaterialIcons/brush', 'avg_hours' => 2],
                        ['name' => 'Bridal makeup', 'slug' => 'bridal-makeup', 'price' => 3500, 'icon' => 'MaterialIcons/favorite', 'avg_hours' => 3],
                        ['name' => 'Hair styling', 'slug' => 'hair-styling', 'price' => 2000, 'icon' => 'MaterialIcons/auto-fix-high', 'avg_hours' => 2],
                        [
                            'name' => 'Nail Extensions & Fixing', 'slug' => 'nail-extensions-fixing', 'price' => 2500,
                            'icon' => 'MaterialIcons/pan-tool',  'avg_hours' => 2,
                        ],
                        ['name' => 'Hair treatment', 'slug' => 'hair-treatment', 'price' => 2000, 'icon' => 'MaterialIcons/health-and-beauty', 'avg_hours' => 2],
                        ['name' => 'Manicure & pedicure', 'slug' => 'manicure-pedicure', 'price' => 1800, 'icon' => 'MaterialIcons/pan-tool', 'avg_hours' => 2],
                        ['name' => 'Gele tying', 'slug' => 'gele-tying', 'price' => 1500, 'icon' => 'MaterialIcons/auto-awesome', 'avg_hours' => 1],
                        ['name' => 'Eyelash extensions', 'slug' => 'eyelash-extensions', 'price' => 2000, 'icon' => 'MaterialIcons/visibility', 'avg_hours' => 2],
                        ['name' => 'Waxing', 'slug' => 'waxing', 'price' => 1800, 'icon' => 'MaterialIcons/spa', 'avg_hours' => 1],
                    ],
                ],
                [
                    'name' => 'Tailoring & Fashion',
                    'slug' => 'tailoring-fashion',
                    'icon' => 'MaterialIcons/checkroom',
                    'services' => [
                        ['name' => 'Quick Clothes Fixing', 'slug' => 'quick-clothes-fixing', 'price' => 1300, 'icon' => 'MaterialIcons/straighten', 'avg_hours' => 1],
                        ['name' => 'General Tailoring', 'slug' => 'general-tailoring', 'price' => 1500, 'icon' => 'MaterialIcons/sewing', 'avg_hours' => 3],
                        ['name' => 'Native Wear (Ankara & Others)', 'slug' => 'native-wear-ankara', 'price' => 1700, 'icon' => 'MaterialIcons/pattern', 'avg_hours' => 4],
                        ['name' => 'African Wear (Agbada & kaftan)', 'slug' => 'african-wear-agbada-kaftan', 'price' => 2500, 'icon' => 'MaterialIcons/checkroom', 'avg_hours' => 8],
                        ['name' => 'Bridal wear', 'slug' => 'bridal-wear', 'price' => 3000, 'icon' => 'MaterialIcons/favorite', 'avg_hours' => 15],
                        ['name' => 'Uniform sewing', 'slug' => 'uniform-sewing', 'price' => 2000, 'icon' => 'MaterialIcons/groups', 'avg_hours' => 5],
                        ['name' => 'Hat making (fila & fascinators)', 'slug' => 'hat-making-fascinators', 'price' => 5000, 'icon' => 'MaterialIcons/checkroom', 'avg_hours' => 2]
                    ],
                ],
                [
                    'name' => 'Event Services',
                    'slug' => 'event-services',
                    'icon' => 'MaterialIcons/celebration',
                    'services' => [
                        ['name' => 'Event planning & coordination', 'slug' => 'event-planning-coordination', 'price' => 5000, 'icon' => 'MaterialIcons/event', 'avg_hours' => 8],
                        ['name' => 'DJ services', 'slug' => 'dj-services', 'price' => 3200, 'icon' => 'MaterialIcons/music-note', 'avg_hours' => 5],
                        ['name' => 'MC services', 'slug' => 'mc-services', 'price' => 3000, 'icon' => 'MaterialIcons/mic', 'avg_hours' => 4],
                        ['name' => 'Event decoration', 'slug' => 'event-decoration', 'price' => 2800, 'icon' => 'MaterialIcons/auto-awesome', 'avg_hours' => 4],
                        ['name' => 'Sound system setup', 'slug' => 'sound-system-setup', 'price' => 2000, 'icon' => 'MaterialIcons/speaker', 'avg_hours' => 2],
                        ['name' => 'Singing & Ushering services', 'slug' => 'singing-ushering-services', 'price' => 2000, 'icon' => 'MaterialIcons/group', 'avg_hours' => 5],
                        ['name' => 'Live band performance', 'slug' => 'live-band-performance', 'price' => 8000, 'icon' => 'MaterialIcons/library-music', 'avg_hours' => 4],
                    ],
                ],
                [
                    'name' => 'Photography & Video',
                    'slug' => 'photography-video',
                    'icon' => 'MaterialIcons/photo-camera',
                    'services' => [
                        ['name' => 'Portrait photography', 'slug' => 'portrait-photography', 'price' => 3000, 'icon' => 'MaterialIcons/portrait', 'avg_hours' => 2],
                        ['name' => 'Event photography', 'slug' => 'event-photography', 'price' => 3000, 'icon' => 'MaterialIcons/event', 'avg_hours' => 5],
                        ['name' => 'Passport photograph', 'slug' => 'passport-photograph', 'price' => 1300, 'icon' => 'MaterialIcons/camera', 'avg_hours' => 1],
                        ['name' => 'Event videography', 'slug' => 'event-videography', 'price' => 3500, 'icon' => 'MaterialIcons/videocam', 'avg_hours' => 5],
                        ['name' => 'Video editing', 'slug' => 'video-editing', 'price' => 3000, 'icon' => 'MaterialIcons/edit', 'avg_hours' => 3],
                        ['name' => 'Photo editing & retouching',   'slug' => 'photo-editing-retouching',     'price' => 2500, 'icon' => 'MaterialIcons/tune',           'avg_hours' => 1],
                    ],
                ],
                [
                    'name' => 'Printing & Framing',
                    'slug' => 'printing-framing',
                    'icon' => 'MaterialIcons/print',
                    'services' => [
                        // ——— Printing ———
                        ['name' => 'Digital & document printing (A4/A3)', 'slug' => 'digital-document-printing', 'price' => 2500, 'icon' => 'MaterialIcons/print', 'avg_hours' => 1],
                        ['name' => 'Large format printing (banners & posters)', 'slug' => 'large-format-printing', 'price' => 3500, 'icon' => 'MaterialIcons/photo', 'avg_hours' => 2],
                        ['name' => 'Screen printing (t‑shirts & branded wear)', 'slug' => 'screen-printing', 'price' => 5000, 'icon' => 'MaterialIcons/style', 'avg_hours' => 3],
                        ['name' => 'Photocopy, lamination & ID card printing', 'slug' => 'photocopy-lamination-id-card', 'price' => 1800, 'icon' => 'MaterialIcons/file-copy', 'avg_hours' => 1],
                        ['name' => 'Binding & finishing (books/proposals)', 'slug' => 'binding-finishing', 'price' => 2500, 'icon' => 'MaterialIcons/book', 'avg_hours' => 2],
                        // ——— Framing ———
                        ['name' => 'Picture, canvas & photo framing', 'slug' => 'picture-canvas-photo-framing', 'price' => 3000, 'icon' => 'MaterialIcons/crop-original', 'avg_hours' => 2.5],
                        ['name' => 'Certificate & document framing', 'slug' => 'certificate-document-framing', 'price' => 2000, 'icon' => 'MaterialIcons/description', 'avg_hours' => 1.5],
                        ['name' => 'Event signage framing (welcome boards)', 'slug' => 'event-signage-framing', 'price' => 4500, 'icon' => 'MaterialIcons/celebration', 'avg_hours' => 3],
                        ['name' => 'Frame repair & glass replacement', 'slug' => 'frame-repair-glass-replacement', 'price' => 2000, 'icon' => 'MaterialIcons/build', 'avg_hours' => 1],
                    ],
                ],
                [
                    'name' => 'Creative Arts & Media',
                    'slug' => 'creative-arts-media',
                    'icon' => 'MaterialIcons/brush',
                    'services' => [
                        // ['name' => 'Graphic design', 'slug' => 'graphic-design', 'price' => 5000, 'icon' => 'MaterialIcons/design-services', 'avg_hours' => 2],
                        ['name' => 'Voice‑over recording', 'slug' => 'voice-over-recording', 'price' => 5000, 'icon' => 'MaterialIcons/mic', 'avg_hours' => 1],
                        // ['name' => 'Video editing', 'slug' => 'video-editing', 'price' => 10000, 'icon' => 'MaterialIcons/videocam', 'avg_hours' => 3],
                        ['name' => 'Custom illustration & portrait', 'slug' => 'custom-illustration-portrait', 'price' => 8000, 'icon' => 'MaterialIcons/palette', 'avg_hours' => 3],
                        ['name' => 'Calligraphy & hand lettering', 'slug' => 'calligraphy-hand-lettering', 'price' => 3000, 'icon' => 'MaterialIcons/format-paint', 'avg_hours' => 1.5],
                        ['name' => 'Tie‑dye (adire) design', 'slug' => 'tie-dye-design', 'price' => 5000, 'icon' => 'MaterialIcons/style', 'avg_hours' => 4],
                        ['name' => 'Beadwork & jewellery making', 'slug' => 'beadwork-jewellery-making', 'price' => 3000, 'icon' => 'MaterialIcons/diamond', 'avg_hours' => 2],
                    ],
                ],
            ],
        ],


        // ============================================================
        // GROUP: automotive → Automotive
        // ============================================================
        // [
        //     'group' => 'automotive',
        //     'categories' => [
        //         [
        //             'name' => 'Driving Services',
        //             'slug' => 'driving-services',
        //             'icon' => 'MaterialIcons/drive-eta',
        //             'services' => [
        //                 ['name' => 'Personal driver', 'slug' => 'personal-driver', 'price' => 2000, 'icon' => 'MaterialIcons/person', 'avg_hours' => 4],
        //                 ['name' => 'Errand driver', 'slug' => 'errand-driver', 'price' => 1800, 'icon' => 'MaterialIcons/local-shipping', 'avg_hours' => 2],
        //                 // ['name' => 'Airport pickup/drop-off', 'slug' => 'airport-pickup-dropoff', 'price' => 2500, 'icon' => 'MaterialIcons/flight', 'avg_hours' => 3],
        //             ],
        //         ],
        //         [
        //             'name' => 'Automotive Care',
        //             'slug' => 'automotive-care',
        //             'icon' => 'MaterialIcons/car-repair',
        //             'services' => [
        //                 ['name' => 'Car wash', 'slug' => 'car-wash', 'price' => 1600, 'icon' => 'MaterialIcons/local-car-wash', 'avg_hours' => 1],
        //                 ['name' => 'Car detailing', 'slug' => 'car-detailing', 'price' => 2000, 'icon' => 'MaterialIcons/auto-awesome', 'avg_hours' => 3],
        //                 ['name' => 'Battery jumpstart', 'slug' => 'battery-jumpstart', 'price' => 1500, 'icon' => 'MaterialIcons/battery-charging-full', 'avg_hours' => 1],
        //                 ['name' => 'Tyre change', 'slug' => 'tyre-change', 'price' => 1500, 'icon' => 'MaterialIcons/tire-repair', 'avg_hours' => 1],
        //                 // ⭐ NEW: Vulcanizer service
        //                 ['name' => 'Vulcanizer (tyre repair/inflation)', 'slug' => 'vulcanizer-tyre-repair-inflation', 'price' => 1000, 'icon' => 'MaterialIcons/tire-repair', 'avg_hours' => 1],
        //                 ['name' => 'Basic car diagnosis', 'slug' => 'basic-car-diagnosis', 'price' => 2500, 'icon' => 'MaterialIcons/car-repair', 'avg_hours' => 1],
        //                 ['name' => 'Oil change service', 'slug' => 'oil-change-service', 'price' => 1800, 'icon' => 'MaterialIcons/oil-barrel', 'avg_hours' => 1],
        //             ],
        //         ],

        //         [
        //             'name' => 'Moving & Labour',
        //             'slug' => 'moving-labour',
        //             'icon' => 'MaterialIcons/local-shipping',
        //             'services' => [
        //                 ['name' => 'House moving', 'slug' => 'house-moving', 'price' => 2000, 'icon' => 'MaterialIcons/local-shipping', 'avg_hours' => 5],
        //                 ['name' => 'Furniture moving', 'slug' => 'furniture-moving', 'price' => 2000, 'icon' => 'MaterialIcons/chair', 'avg_hours' => 3],
        //                 ['name' => 'Loading & unloading', 'slug' => 'loading-unloading', 'price' => 1500, 'icon' => 'MaterialIcons/upload', 'avg_hours' => 2],
        //                 ['name' => 'General labour', 'slug' => 'general-labour', 'price' => 1300, 'icon' => 'MaterialIcons/engineering', 'avg_hours' => 4],
        //                 ['name' => 'Site cleanup', 'slug' => 'site-cleanup', 'price' => 1500, 'icon' => 'MaterialIcons/delete-sweep', 'avg_hours' => 3],
        //             ],
        //         ],
        //     ],
        // ],
        [
            'group' => 'automotive',
            'categories' => [
                [
                    'name' => 'Moving & Driving',
                    'description' => 'Moving, Labour & Driving',
                    'slug' => 'moving-labour-driving',
                    'icon' => 'MaterialIcons/local-shipping',
                    'services' => [
                        // ⭐ MOVED from old "Driving Services" category
                        ['name' => 'Personal driver', 'slug' => 'personal-driver', 'price' => 2000, 'icon' => 'MaterialIcons/person', 'avg_hours' => 4],
                        ['name' => 'Errand driver', 'slug' => 'errand-driver', 'price' => 1800, 'icon' => 'MaterialIcons/local-shipping', 'avg_hours' => 2],

                        // Existing — unchanged
                        ['name' => 'House moving', 'slug' => 'house-moving', 'price' => 2000, 'icon' => 'MaterialIcons/local-shipping', 'avg_hours' => 5],
                        ['name' => 'Furniture moving', 'slug' => 'furniture-moving', 'price' => 2000, 'icon' => 'MaterialIcons/chair', 'avg_hours' => 3],
                        ['name' => 'Loading & unloading', 'slug' => 'loading-unloading', 'price' => 1500, 'icon' => 'MaterialIcons/upload', 'avg_hours' => 2],
                        ['name' => 'General labour', 'slug' => 'general-labour', 'price' => 1300, 'icon' => 'MaterialIcons/engineering', 'avg_hours' => 4],
                        ['name' => 'Site cleanup', 'slug' => 'site-cleanup', 'price' => 1500, 'icon' => 'MaterialIcons/delete-sweep', 'avg_hours' => 3],
                    ],
                ],

                // ⭐ SPLIT 1 of 2: "Automotive Care" — kept for light, routine,
                // low-skill services (cosmetic + basic maintenance an artisan can
                // do roadside with minimal tools).
                [
                    'name' => 'Automotive Care',
                    'slug' => 'automotive-care',
                    'icon' => 'MaterialIcons/local-car-wash',
                    'services' => [
                        ['name' => 'Car wash', 'slug' => 'car-wash', 'price' => 1600, 'icon' => 'MaterialIcons/local-car-wash', 'avg_hours' => 1],
                        ['name' => 'Car detailing', 'slug' => 'car-detailing', 'price' => 2000, 'icon' => 'MaterialIcons/auto-awesome', 'avg_hours' => 3],
                        ['name' => 'Battery jumpstart', 'slug' => 'battery-jumpstart', 'price' => 1500, 'icon' => 'MaterialIcons/battery-charging-full', 'avg_hours' => 1],
                        ['name' => 'Tyre change', 'slug' => 'tyre-change', 'price' => 1500, 'icon' => 'MaterialIcons/tire-repair', 'avg_hours' => 1],
                        ['name' => 'Vulcanizer (tyre repair/inflation)', 'slug' => 'vulcanizer-tyre-repair-inflation', 'price' => 1000, 'icon' => 'MaterialIcons/tire-repair', 'avg_hours' => 1],
                        ['name' => 'Oil change service', 'slug' => 'oil-change-service', 'price' => 1800, 'icon' => 'MaterialIcons/oil-barrel', 'avg_hours' => 1],
                        ['name' => 'Wheel alignment & balancing', 'slug' => 'wheel-alignment-balancing', 'price' => 3000, 'icon' => 'MaterialIcons/tune', 'avg_hours' => 1],
                    ],
                ],

                // ⭐ SPLIT 2 of 2: NEW "Automotive Repair" category — for skilled
                // mechanical/diagnostic work needing trained mechanics, distinct
                // from the light-maintenance jobs above. "Basic car diagnosis"
                // moved here since diagnosis logically belongs with repair, not
                // routine care.
                [
                    'name' => 'Automotive Repair',
                    'slug' => 'automotive-repair',
                    'icon' => 'MaterialIcons/car-repair',
                    'services' => [
                        // ⭐ MOVED from old "Automotive Care"
                        ['name' => 'Basic car diagnosis', 'slug' => 'basic-car-diagnosis', 'price' => 2500, 'icon' => 'MaterialIcons/car-repair', 'avg_hours' => 1],

                        // ⭐ NEW — critical gaps filled in
                        ['name' => 'Car AC repair & gas refill', 'slug' => 'car-ac-repair-gas-refill', 'price' => 5000, 'icon' => 'MaterialIcons/ac-unit', 'avg_hours' => 2],
                        ['name' => 'Brake repair & pad replacement', 'slug' => 'brake-repair-pad-replacement', 'price' => 4000, 'icon' => 'MaterialIcons/warning', 'avg_hours' => 2],
                        ['name' => 'Engine repair & overhaul', 'slug' => 'engine-repair-overhaul', 'price' => 15000, 'icon' => 'MaterialIcons/settings', 'avg_hours' => 6],
                        ['name' => 'Suspension & shock absorber repair', 'slug' => 'suspension-shock-absorber-repair', 'price' => 6000, 'icon' => 'MaterialIcons/build', 'avg_hours' => 3],
                        ['name' => 'Auto electrical repair', 'slug' => 'auto-electrical-repair', 'price' => 4000, 'icon' => 'MaterialIcons/electrical-services', 'avg_hours' => 2],
                        ['name' => 'Radiator & cooling system repair', 'slug' => 'radiator-cooling-system-repair', 'price' => 5000, 'icon' => 'MaterialIcons/device-thermostat', 'avg_hours' => 2],
                        ['name' => 'Clutch & gearbox repair', 'slug' => 'clutch-gearbox-repair', 'price' => 8000, 'icon' => 'MaterialIcons/settings-suggest', 'avg_hours' => 4],
                        ['name' => 'Exhaust system repair', 'slug' => 'exhaust-system-repair', 'price' => 3500, 'icon' => 'MaterialIcons/air', 'avg_hours' => 2],
                        ['name' => 'Panel beating & spray painting', 'slug' => 'panel-beating-spray-painting', 'price' => 10000, 'icon' => 'MaterialIcons/format-paint', 'avg_hours' => 5],
                        ['name' => 'Windscreen repair & replacement', 'slug' => 'windscreen-repair-replacement', 'price' => 6000, 'icon' => 'MaterialIcons/window', 'avg_hours' => 2],
                        ['name' => 'Car upholstery repair', 'slug' => 'car-upholstery-repair', 'price' => 5000, 'icon' => 'MaterialIcons/chair', 'avg_hours' => 3],
                        ['name' => 'Towing service', 'slug' => 'towing-service', 'price' => 5000, 'icon' => 'MaterialIcons/local-shipping', 'avg_hours' => 1],
                    ],
                ],
            ],
        ],

        // ============================================================
        // GROUP: support → Support services
        // ============================================================
        [
            'group' => 'support',
            'categories' => [
                [
                    'name' => 'Tech & Support',
                    'slug' => 'tech-support',
                    'icon' => 'MaterialIcons/devices',
                    'services' => [
                        ['name' => 'Phone repair', 'slug' => 'phone-repair', 'price' => 3000, 'icon' => 'MaterialIcons/phone-android', 'avg_hours' => 2],
                        ['name' => 'Internet & WiFi setup', 'slug' => 'internet-wifi-setup', 'price' => 2500, 'icon' => 'MaterialIcons/wifi', 'avg_hours' => 2],
                        ['name' => 'Smart TV installation', 'slug' => 'smart-tv-installation', 'price' => 2500, 'icon' => 'MaterialIcons/smart-tv', 'avg_hours' => 1],
                        ['name' => 'Software & Operating System installation', 'slug' => 'software-os-installation', 'price' => 2000, 'icon' => 'MaterialIcons/install-desktop', 'avg_hours' => 2],
                        ['name' => 'Phone flashing & Data recovery', 'slug' => 'phone-flashing-data-recovery', 'price' => 1800, 'icon' => 'MaterialIcons/phone-android', 'avg_hours' => 2],
                        ['name' => 'Laptop repair', 'slug' => 'laptop-repair', 'price' => 3000, 'icon' => 'MaterialIcons/laptop', 'avg_hours' => 3],
                        // ⚠️ HIGH TRUST: Access to home security system
                        ['name' => 'CCTV installation', 'slug' => 'cctv-installation', 'price' => 3000, 'icon' => 'MaterialIcons/videocam', 'avg_hours' => 4],
                        ['name' => 'Satellite/DSTV installation', 'slug' => 'satellite-dstv-installation', 'price' => 2300, 'icon' => 'MaterialIcons/satellite-alt', 'avg_hours' => 3],
                    ],
                ],
              [
                'name' => 'Digital Skills',
                'slug' => 'digital-skills',
                'icon' => 'MaterialIcons/computer',
                'services' => [
                    ['name' => 'Graphic design for print', 'slug' => 'graphic-design', 'price' => 5000, 'icon' => 'MaterialIcons/design-services', 'avg_hours' => 2],
                    ['name' => 'Content writing',              'slug' => 'content-writing',              'price' => 3000, 'icon' => 'MaterialIcons/edit-note',      'avg_hours' => 2],
                    ['name' => 'Copywriting',                  'slug' => 'copywriting',                  'price' => 4000, 'icon' => 'MaterialIcons/create',         'avg_hours' => 2],
                    ['name' => 'Brand strategy',               'slug' => 'brand-strategy',               'price' => 8000, 'icon' => 'MaterialIcons/insights',       'avg_hours' => 4],
                    // ['name' => 'Graphic design for print & digital', 'slug' => 'graphic-design-print-digital', 'price' => 5000, 'icon' => 'MaterialIcons/design-services','avg_hours' => 3],
                    ['name' => 'Media Manager',                'slug' => 'media-manager',                'price' => 5000, 'icon' => 'MaterialIcons/calendar-month', 'avg_hours' => 3],
                    ['name' => 'Digital Marketer',             'slug' => 'digital-marketer',             'price' => 6000, 'icon' => 'MaterialIcons/trending-up',    'avg_hours' => 4],
                    ['name' => 'Presentation design',          'slug' => 'presentation-design',          'price' => 5000, 'icon' => 'MaterialIcons/slideshow',      'avg_hours' => 3],
                    ['name' => 'Resume & CV writing',          'slug' => 'resume-cv-writing',            'price' => 3000, 'icon' => 'MaterialIcons/description',    'avg_hours' => 2],
                    ['name' => 'Animation & motion graphics',  'slug' => 'animation-motion-graphics',   'price' => 8000, 'icon' => 'MaterialIcons/movie-filter',   'avg_hours' => 5],
                ],
            ],
            ],
        ],
    ];

    public function run(): void
    {
        $categoryOrder = 0;

        foreach ($this->tree as $groupData) {
            foreach ($groupData['categories'] as $catData) {
                $categoryOrder++;

                $category = ServiceCategory::updateOrCreate(
                    ['slug' => $catData['slug']],
                    [
                        'name' => $catData['name'],
                        'description' => isset($catData['description']) ? $catData['description'] : $catData['name'],
                        'group' => $groupData['group'],
                        'icon' => $catData['icon'] ?? '📂',
                        'is_active' => true,
                        'sort_order' => $categoryOrder,
                    ]
                );

                foreach ($catData['services'] as $index => $serviceData) {
                    $service = Service::updateOrCreate(
                        [
                            'service_category_id' => $category->id,
                            'slug' => $serviceData['slug'],
                        ],
                        [
                            'name' => $serviceData['name'],
                            'icon' => $serviceData['icon'] ?? '🛠️',
                            'price' => $serviceData['price'] ?? null,
                            'avg_hours' => $serviceData['avg_hours'] ?? 1,
                            'is_active' => true,
                            'sort_order' => $index,
                        ]
                    );
                }
            }
        }

        // Clear cache
        Cache::forget('api:v1:services_catalog_flat_v1');
        Cache::forget('api:v1:services_catalog_v3');
        Cache::forget('api:v1:services_catalog_v4');
        Cache::forget('api:v1:services_catalog_v5');
        Cache::forget('api:v1:services_catalog_v7');
    }
}
