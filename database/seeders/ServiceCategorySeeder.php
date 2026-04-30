<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceRequirement;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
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
                        ['name' => 'General house cleaning', 'price' => 1500, 'icon' => 'MaterialIcons/cleaning-services', 'avg_hours' => 2],
                        ['name' => 'Deep cleaning', 'price' => 2000, 'icon' => 'MaterialIcons/sanitizer', 'avg_hours' => 5],
                        ['name' => 'Post-construction cleaning', 'price' => 2500, 'icon' => 'MaterialIcons/construction', 'avg_hours' => 6],
                        ['name' => 'Laundry & ironing', 'price' => 1500, 'icon' => 'MaterialIcons/local-laundry-service', 'avg_hours' => 2],
                        ['name' => 'Dish washing', 'price' => 1300, 'icon' => 'MaterialIcons/dishwasher', 'avg_hours' => 1],
                    ],
                ],
                [
                    'name' => 'Cooking & Kitchen',
                    'slug' => 'cooking-kitchen',
                    'icon' => 'MaterialIcons/restaurant',
                    'services' => [
                        // Core cooking – covers daily meals, soups, stews, rice, swallows, party food
                        // ['name' => 'Meal cooking', 'price' => 2000, 'icon' => 'MaterialIcons/restaurant', 'avg_hours' => 3],
                        
                        // Bulk / weekly prep
                        ['name' => 'Meal prep service', 'price' => 2000, 'icon' => 'MaterialIcons/food-bank', 'avg_hours' => 3],
                        
                        // Small chops & finger foods – very high demand for events & home delivery
                        ['name' => 'Small chops & snacks', 'price' => 2000, 'icon' => 'MaterialIcons/fastfood', 'avg_hours' => 2],
                        
                        // Drinks service for parties (zobo, chapman, cocktails, fresh juice)
                        ['name' => 'Drinks & cocktail service', 'price' => 2500, 'icon' => 'MaterialIcons/local-bar', 'avg_hours' => 2],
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
                        ['name' => 'Home tutoring', 'price' => 2000, 'icon' => 'MaterialIcons/home', 'avg_hours' => 2],
                        // ['name' => 'Online tutoring', 'price' => 1800, 'icon' => 'MaterialIcons/computer'],
                        ['name' => 'Exam prep', 'price' => 2000, 'icon' => 'MaterialIcons/assignment', 'avg_hours' => 2],
                        ['name' => 'Music lessons', 'price' => 200, 'icon' => 'MaterialIcons/piano', 'avg_hours' => 2],
                        ['name' => 'Language lessons', 'price' => 2000, 'icon' => 'MaterialIcons/language', 'avg_hours' => 2],
                        ['name' => 'Computer training', 'price' => 2000, 'icon' => 'MaterialIcons/laptop', 'avg_hours' => 2],
                        // ['name' => 'Coding lessons', 'price' => 2500, 'icon' => 'MaterialIcons/code'],
                        ['name' => 'Fitness training', 'price' => 2000, 'icon' => 'MaterialIcons/fitness-center', 'avg_hours' => 1],
                    ],
                ],
                [
                    'name' => 'Caregiving',
                    'slug' => 'caregiving',
                    'icon' => 'MaterialIcons/favorite',
                    'services' => [
                        // ⚠️ HIGH TRUST: Should require background check / certification
                        ['name' => 'Babysitting', 'price' => 1200, 'icon' => 'MaterialIcons/child-care', 'avg_hours' => 4],
                        ['name' => 'Nanny service', 'price' => 1300, 'icon' => 'MaterialIcons/child-friendly', 'avg_hours' => 8],
                        ['name' => 'Elderly care', 'price' => 1600, 'icon' => 'MaterialIcons/elderly', 'avg_hours' => 4],
                        ['name' => 'Home assistance', 'price' => 1500, 'icon' => 'MaterialIcons/home', 'avg_hours' => 3],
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
                        // ['name' => 'General plumbing', 'price' => 2500, 'icon' => 'MaterialIcons/plumbing'],
                        ['name' => 'Leak repair', 'price' => 2000, 'icon' => 'MaterialIcons/water-damage', 'avg_hours' => 2],
                        ['name' => 'Burst pipe repair', 'price' => 3000, 'icon' => 'MaterialIcons/water-drop', 'avg_hours' => 3],
                        ['name' => 'Toilet repair & installation', 'price' => 2500, 'icon' => 'MaterialIcons/wc', 'avg_hours' => 2],
                        ['name' => 'Sink & tap installation', 'price' => 2000, 'icon' => 'MaterialIcons/faucet', 'avg_hours' => 2],
                        ['name' => 'Shower installation', 'price' => 2500, 'icon' => 'MaterialIcons/shower', 'avg_hours' => 3],
                        ['name' => 'Water heater installation', 'price' => 3500, 'icon' => 'MaterialIcons/hot-tub', 'avg_hours' => 3],
                        // ⚠️ HIGH TRUST: Drinking water contamination risk
                        ['name' => 'Borehole repair', 'price' => 4000, 'icon' => 'MaterialIcons/water-pump', 'avg_hours' => 4],
                        ['name' => 'Water tank installation', 'price' => 3000, 'icon' => 'MaterialIcons/storage', 'avg_hours' => 4],
                        ['name' => 'Pipe replacement', 'price' => 2500, 'icon' => 'MaterialIcons/pipe', 'avg_hours' => 3],
                    ],
                ],
                [
                    'name' => 'Electrical',
                    'slug' => 'electrical',
                    'icon' => 'MaterialIcons/electrical-services',
                    'services' => [
                        // ⚠️ HIGH TRUST: All electrical work should require certification
                        // ['name' => 'General electrical work', 'price' => 2500, 'icon' => 'MaterialIcons/electrical-services'],
                        ['name' => 'House wiring', 'price' => 2800, 'icon' => 'MaterialIcons/cable', 'avg_hours' => 8],
                        ['name' => 'Fault detection & repair', 'price' => 2300, 'icon' => 'MaterialIcons/troubleshoot', 'avg_hours' => 2],
                        ['name' => 'Socket & switch installation', 'price' => 1800, 'icon' => 'MaterialIcons/power', 'avg_hours' => 1],
                        ['name' => 'Lighting installation', 'price' => 2300, 'icon' => 'MaterialIcons/lightbulb', 'avg_hours' => 2],
                        // ⭐ NEW: Generator servicing
                        ['name' => 'Generator servicing & installation', 'price' => 2800, 'icon' => 'MaterialIcons/engineering', 'avg_hours' => 2],
                        ['name' => 'Inverter installation', 'price' => 3500, 'icon' => 'MaterialIcons/battery-charging-full', 'avg_hours' => 3],
                        // ⚠️ HIGH TRUST: High value equipment
                        ['name' => 'Solar panel installation', 'price' => 3800, 'icon' => 'MaterialIcons/solar-power', 'avg_hours' => 6],
                        ['name' => 'Electrical maintenance', 'price' => 2500, 'icon' => 'MaterialIcons/build-circle', 'avg_hours' => 2],
                    ],
                ],
                [
                    'name' => 'Home Appliances ',
                    'slug' => 'home-appliances',
                    'icon' => 'MaterialIcons/ac-unit',
                    'services' => [
                        ['name' => 'AC installation', 'price' => 3500, 'icon' => 'MaterialIcons/ac-unit', 'avg_hours' => 4],
                        ['name' => 'AC servicing & gas refill', 'price' => 2500, 'icon' => 'MaterialIcons/air', 'avg_hours' => 2],
                        ['name' => 'Refrigerator repair', 'price' => 2500, 'icon' => 'MaterialIcons/kitchen', 'avg_hours' => 2],
                        ['name' => 'Washing machine repair', 'price' => 2500, 'icon' => 'MaterialIcons/local-laundry-service', 'avg_hours' => 2],
                        ['name' => 'Microwave repair', 'price' => 2000, 'icon' => 'MaterialIcons/microwave', 'avg_hours' => 2],
                        ['name' => 'Fan repair', 'price' => 1500, 'icon' => 'MaterialIcons/mode-fan', 'avg_hours' => 2],
                        ['name' => 'TV repair', 'price' => 2500, 'icon' => 'MaterialIcons/tv', 'avg_hours' => 3],
                    ],
                ],
                [
                    'name' => 'Carpentry & Furniture',
                    'slug' => 'carpentry-furniture',
                    'icon' => 'MaterialIcons/carpenter',
                    'services' => [
                        ['name' => 'Furniture making', 'price' => 2800, 'icon' => 'MaterialIcons/chair', 'avg_hours' => 8],
                        ['name' => 'Furniture repair', 'price' => 2500, 'icon' => 'MaterialIcons/handyman', 'avg_hours' => 2],
                        ['name' => 'Wardrobe installation', 'price' => 3000, 'icon' => 'MaterialIcons/checkroom', 'avg_hours' => 3],
                        ['name' => 'Kitchen cabinet installation', 'price' => 3000, 'icon' => 'MaterialIcons/kitchen', 'avg_hours' => 4],
                        ['name' => 'Bed frame making', 'price' => 3000, 'icon' => 'MaterialIcons/bed', 'avg_hours' => 5],
                        ['name' => 'Door installation', 'price' => 2500, 'icon' => 'MaterialIcons/door-front', 'avg_hours' => 3],
                        ['name' => 'Lock installation', 'price' => 1500, 'icon' => 'MaterialIcons/lock', 'avg_hours' => 1],
                        ['name' => 'Curtain & blind installation', 'price' => 2000, 'icon' => 'MaterialIcons/blinds', 'avg_hours' => 2],
                        ['name' => 'Mirror framing & installation', 'price' => 4000, 'icon' => 'MaterialIcons/aspect-ratio', 'avg_hours' => 4],
                    ],
                ],
                [
                    'name' => 'Welding & Fabrication',
                    'slug' => 'welding-fabrication',
                    'icon' => 'MaterialIcons/precision-manufacturing',
                    'services' => [
                        ['name' => 'Gate fabrication', 'price' => 3000, 'icon' => 'MaterialIcons/gate', 'avg_hours' => 10],
                        ['name' => 'Window burglar proof', 'price' => 2500, 'icon' => 'MaterialIcons/security', 'avg_hours' => 6],
                        ['name' => 'Staircase railing', 'price' => 2500, 'icon' => 'MaterialIcons/stairs', 'avg_hours' => 8],
                        ['name' => 'Metal door repair', 'price' => 2300, 'icon' => 'MaterialIcons/door-back', 'avg_hours' => 2],
                        ['name' => 'General welding', 'price' => 2800, 'icon' => 'MaterialIcons/build', 'avg_hours' => 2],
                        ['name' => 'Tank stand fabrication', 'price' => 2800, 'icon' => 'MaterialIcons/water-tank', 'avg_hours' => 6],
                    ],
                ],
                [
                    'name' => 'Leather Works',
                    'slug' => 'leather-works',
                    'icon' => 'MaterialIcons/handyman',
                    'services' => [
                        // Covers custom shoes, sandals, traditional footwear
                        ['name' => 'Shoe & sandal making', 'price' => 3500, 'icon' => 'MaterialIcons/ice-skating', 'avg_hours' => 10],
                        
                        // Covers sole replacement, stitching, polishing, dyeing
                        ['name' => 'Shoe repair & restoration', 'price' => 2000, 'icon' => 'MaterialIcons/build-circle', 'avg_hours' => 2],
                        
                        // Covers bags, wallets, belts, purses
                        ['name' => 'Bag & accessory making', 'price' => 4000, 'icon' => 'MaterialIcons/shopping-bag', 'avg_hours' => 8],
                        
                        // Covers bag, belt, wallet repair
                        ['name' => 'Bag & accessory repair', 'price' => 2500, 'icon' => 'MaterialIcons/handyman', 'avg_hours' => 2],
                        
                        // Covers car seats, furniture, leather dyeing
                        // ['name' => 'Leather upholstery & dyeing', 'price' => 3000, 'icon' => 'MaterialIcons/chair', 'avg_hours' => 4],
                        ['name' => 'Traditional footwear', 'price' => 2500, 'icon' => 'MaterialIcons/history', 'avg_hours' => 8],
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
                        ['name' => 'Decorative Finishing', 'price' => 2500, 'icon' => 'MaterialIcons/format-paint', 'avg_hours' => 4],
                        ['name' => 'Interior painting', 'price' => 2500, 'icon' => 'MaterialIcons/home', 'avg_hours' => 8],
                        ['name' => 'Exterior painting', 'price' => 2800, 'icon' => 'MaterialIcons/house', 'avg_hours' => 12],
                        ['name' => 'POP ceiling installation', 'price' => 3200, 'icon' => 'MaterialIcons/ceiling', 'avg_hours' => 10],
                        ['name' => 'Screeding', 'price' => 2800, 'icon' => 'MaterialIcons/square-foot', 'avg_hours' => 6],
                        ['name' => 'Wall finishing', 'price' => 2500, 'icon' => 'MaterialIcons/wallpaper', 'avg_hours' => 4],
                        ['name' => 'Wallpaper installation', 'price' => 2800, 'icon' => 'MaterialIcons/wallpaper', 'avg_hours' => 6],
                        ['name' => 'Vinyl & wall decal printing', 'price' => 3500, 'icon' => 'MaterialIcons/wallpaper', 'avg_hours' => 2],
                        ['name' => 'Tiling', 'price' => 3200, 'icon' => 'MaterialIcons/grid-on', 'avg_hours' => 9],
                    ],
                ],
                [
                    'name' => 'Masonry & Bricklaying',
                    'slug' => 'masonry-bricklaying',
                    'icon' => 'MaterialIcons/construction',
                    'services' => [
                        ['name' => 'Block laying', 'price' => 3000, 'icon' => 'MaterialIcons/view-module', 'avg_hours' => 8],
                        ['name' => 'Plastering', 'price' => 2500, 'icon' => 'MaterialIcons/texture', 'avg_hours' => 6],
                        ['name' => 'Concrete work', 'price' => 3000, 'icon' => 'MaterialIcons/square-foot', 'avg_hours' => 6],
                        ['name' => 'Foundation repair', 'price' => 3200, 'icon' => 'MaterialIcons/foundation', 'avg_hours' => 8],
                        ['name' => 'Fence construction', 'price' => 3000, 'icon' => 'MaterialIcons/fence', 'avg_hours' => 12],
                        ['name' => 'Interlock paving', 'price' => 3300, 'icon' => 'MaterialIcons/grid-on', 'avg_hours' => 10],
                    ],
                ],
                [
                    'name' => 'Garden & Outdoor',
                    'slug' => 'garden-outdoor',
                    'icon' => 'MaterialIcons/yard',
                    'services' => [
                        ['name' => 'Grass cutting', 'price' => 1500, 'icon' => 'MaterialIcons/grass', 'avg_hours' => 2],
                        ['name' => 'Gardening', 'price' => 1500, 'icon' => 'MaterialIcons/local-florist', 'avg_hours' => 3],
                        ['name' => 'Weed control', 'price' => 1500, 'icon' => 'MaterialIcons/eco', 'avg_hours' => 2],
                        ['name' => 'Pool cleaning', 'price' => 3500, 'icon' => 'MaterialIcons/pool', 'avg_hours' => 3],
                        ['name' => 'Gutter cleaning', 'price' => 2000, 'icon' => 'MaterialIcons/waterfall-chart', 'avg_hours' => 2],
                        // ⚠️ HIGH TRUST: Chemical handling
                        ['name' => 'Fumigation', 'price' => 2500, 'icon' => 'MaterialIcons/pest-control', 'avg_hours' => 3],
                    ],
                ],
            ],
        ],

        // ============================================================
        // GROUP: automotive → Automotive
        // ============================================================
        [
            'group' => 'automotive',
            'categories' => [
                [
                    'name' => 'Driving Services',
                    'slug' => 'driving-services',
                    'icon' => 'MaterialIcons/drive-eta',
                    'services' => [
                        ['name' => 'Personal driver', 'price' => 2000, 'icon' => 'MaterialIcons/person', 'avg_hours' => 4],
                        ['name' => 'Errand driver', 'price' => 1800, 'icon' => 'MaterialIcons/local-shipping', 'avg_hours' => 2],
                        ['name' => 'Airport pickup/drop-off', 'price' => 2500, 'icon' => 'MaterialIcons/flight', 'avg_hours' => 3],
                    ],
                ],
                [
                    'name' => 'Automotive Care',
                    'slug' => 'automotive-care',
                    'icon' => 'MaterialIcons/car-repair',
                    'services' => [
                        ['name' => 'Car wash', 'price' => 1600, 'icon' => 'MaterialIcons/local-car-wash', 'avg_hours' => 1],
                        ['name' => 'Car detailing', 'price' => 2000, 'icon' => 'MaterialIcons/auto-awesome', 'avg_hours' => 3],
                        ['name' => 'Battery jumpstart', 'price' => 1500, 'icon' => 'MaterialIcons/battery-charging-full', 'avg_hours' => 1],
                        ['name' => 'Tyre change', 'price' => 1500, 'icon' => 'MaterialIcons/tire-repair', 'avg_hours' => 1],
                        // ⭐ NEW: Vulcanizer service
                        ['name' => 'Vulcanizer (tyre repair/inflation)', 'price' => 1000, 'icon' => 'MaterialIcons/tire-repair', 'avg_hours' => 1],
                        ['name' => 'Basic car diagnosis', 'price' => 2500, 'icon' => 'MaterialIcons/car-repair', 'avg_hours' => 1],
                        ['name' => 'Oil change service', 'price' => 1800, 'icon' => 'MaterialIcons/oil-barrel', 'avg_hours' => 1],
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
                        // ['name' => 'Haircut', 'price' => 1300, 'icon' => 'MaterialIcons/content-cut'],
                        ['name' => 'Barbing', 'price' => 1500, 'icon' => 'MaterialIcons/face', 'avg_hours' => 1],
                        ['name' => 'Makeup', 'price' => 2500, 'icon' => 'MaterialIcons/brush', 'avg_hours' => 2],
                        ['name' => 'Bridal makeup', 'price' => 3500, 'icon' => 'MaterialIcons/favorite', 'avg_hours' => 3],
                        ['name' => 'Hair styling', 'price' => 2000, 'icon' => 'MaterialIcons/auto-fix-high', 'avg_hours' => 2],
                        ['name' => 'Hair treatment', 'price' => 2000, 'icon' => 'MaterialIcons/health-and-beauty', 'avg_hours' => 2],
                        ['name' => 'Manicure & pedicure', 'price' => 1800, 'icon' => 'MaterialIcons/pan-tool', 'avg_hours' => 2],
                        ['name' => 'Gele tying', 'price' => 1500, 'icon' => 'MaterialIcons/auto-awesome', 'avg_hours' => 1],
                        ['name' => 'Eyelash extensions', 'price' => 2000, 'icon' => 'MaterialIcons/visibility', 'avg_hours' => 2],
                        ['name' => 'Waxing', 'price' => 1800, 'icon' => 'MaterialIcons/spa', 'avg_hours' => 1],
                    ],
                ],
                [
                    'name' => 'Tailoring & Fashion',
                    'slug' => 'tailoring-fashion',
                    'icon' => 'MaterialIcons/checkroom',
                    'services' => [
                        ['name' => 'Quick Clothes Fixing', 'price' => 1300, 'icon' => 'MaterialIcons/straighten', 'avg_hours' => 1],
                        ['name' => 'General Tailoring', 'price' => 1500, 'icon' => 'MaterialIcons/sewing', 'avg_hours' => 3],
                        ['name' => 'Native Wear (Ankara & Others)', 'price' => 1700, 'icon' => 'MaterialIcons/pattern', 'avg_hours' => 4],
                        ['name' => 'African Wear (Agbada & kaftan)', 'price' => 2500, 'icon' => 'MaterialIcons/checkroom', 'avg_hours' => 8],
                        ['name' => 'Bridal wear', 'price' => 3000, 'icon' => 'MaterialIcons/favorite', 'avg_hours' => 15],
                        ['name' => 'Uniform sewing', 'price' => 2000, 'icon' => 'MaterialIcons/groups', 'avg_hours' => 5],
                    ],
                ],
                [
                    'name' => 'Event Services',
                    'slug' => 'event-services',
                    'icon' => 'MaterialIcons/celebration',
                    'services' => [
                        ['name' => 'DJ services', 'price' => 3200, 'icon' => 'MaterialIcons/music-note', 'avg_hours' => 5],
                        ['name' => 'MC services', 'price' => 3000, 'icon' => 'MaterialIcons/mic', 'avg_hours' => 4],
                        ['name' => 'Event decoration', 'price' => 2800, 'icon' => 'MaterialIcons/auto-awesome', 'avg_hours' => 4],
                        ['name' => 'Sound system setup', 'price' => 2000, 'icon' => 'MaterialIcons/speaker', 'avg_hours' => 2],
                        ['name' => 'Singing & Ushering services', 'price' => 2000, 'icon' => 'MaterialIcons/group', 'avg_hours' => 5],
                    ],
                ],
                [
                    'name' => 'Catering & Baking',
                    'slug' => 'catering-baking',
                    'icon' => 'MaterialIcons/restaurant',
                    'services' => [
                        ['name' => 'Catering services', 'price' => 2500, 'icon' => 'MaterialIcons/restaurant', 'avg_hours' => 6],
                        ['name' => 'Cake baking', 'price' => 2500, 'icon' => 'MaterialIcons/cake', 'avg_hours' => 4],
                        ['name' => 'Small chops catering', 'price' => 2000, 'icon' => 'MaterialIcons/fastfood', 'avg_hours' => 3],
                    ],
                ],
                [
                    'name' => 'Photography & Video',
                    'slug' => 'photography-video',
                    'icon' => 'MaterialIcons/photo-camera',
                    'services' => [
                        ['name' => 'Portrait photography', 'price' => 3000, 'icon' => 'MaterialIcons/portrait', 'avg_hours' => 2],
                        ['name' => 'Event photography', 'price' => 3000, 'icon' => 'MaterialIcons/event', 'avg_hours' => 5],
                        ['name' => 'Passport photograph', 'price' => 1300, 'icon' => 'MaterialIcons/camera', 'avg_hours' => 1],
                        ['name' => 'Event videography', 'price' => 3500, 'icon' => 'MaterialIcons/videocam', 'avg_hours' => 5],
                        ['name' => 'Video editing', 'price' => 3000, 'icon' => 'MaterialIcons/edit', 'avg_hours' => 3],
                    ],
                ],
               [
                    'name' => 'Printing & Framing',
                    'slug' => 'printing-framing',
                    'icon' => 'MaterialIcons/print',
                    'services' => [
                        // ——— Printing ———
                        ['name' => 'Digital & document printing (A4/A3)', 'price' => 2500, 'icon' => 'MaterialIcons/print', 'avg_hours' => 1],
                        ['name' => 'Large format printing (banners & posters)', 'price' => 3500, 'icon' => 'MaterialIcons/photo', 'avg_hours' => 2],
                        ['name' => 'Screen printing (t‑shirts & branded wear)', 'price' => 5000, 'icon' => 'MaterialIcons/style', 'avg_hours' => 3],
                        ['name' => 'Photocopy, lamination & ID card printing', 'price' => 1800, 'icon' => 'MaterialIcons/file-copy', 'avg_hours' => 1],
                        ['name' => 'Binding & finishing (books/proposals)', 'price' => 2500, 'icon' => 'MaterialIcons/book', 'avg_hours' => 2],
                        // ——— Framing ———
                        ['name' => 'Picture, canvas & photo framing', 'price' => 3000, 'icon' => 'MaterialIcons/crop-original', 'avg_hours' => 2.5],
                        ['name' => 'Certificate & document framing', 'price' => 2000, 'icon' => 'MaterialIcons/description', 'avg_hours' => 1.5],
                        ['name' => 'Event signage framing (welcome boards)', 'price' => 4500, 'icon' => 'MaterialIcons/celebration', 'avg_hours' => 3],
                        ['name' => 'Frame repair & glass replacement', 'price' => 2000, 'icon' => 'MaterialIcons/build', 'avg_hours' => 1],
                    ],
                ],
            ],
        ],

        // ============================================================
        // GROUP: creative → Creative & media
        // ============================================================
        [
            'group' => 'support',
            'categories' => [
                [
                    'name' => 'Tech & Support',
                    'slug' => 'tech-support',
                    'icon' => 'MaterialIcons/devices',
                    'services' => [
                        ['name' => 'Phone repair', 'price' => 3000, 'icon' => 'MaterialIcons/phone-android', 'avg_hours' => 2],
                        ['name' => 'Internet & WiFi setup', 'price' => 2500, 'icon' => 'MaterialIcons/wifi', 'avg_hours' => 2],
                        ['name' => 'Smart TV installation', 'price' => 2500, 'icon' => 'MaterialIcons/smart-tv', 'avg_hours' => 1],
                        ['name' => 'Software & Operating System installation', 'price' => 2000, 'icon' => 'MaterialIcons/install-desktop', 'avg_hours' => 2],
                        ['name' => 'Phone flashing & Data recovery', 'price' => 1800, 'icon' => 'MaterialIcons/phone-android', 'avg_hours' => 2],
                        ['name' => 'Laptop repair', 'price' => 3000, 'icon' => 'MaterialIcons/laptop', 'avg_hours' => 3],
                        // ⚠️ HIGH TRUST: Access to home security system
                        ['name' => 'CCTV installation', 'price' => 3000, 'icon' => 'MaterialIcons/videocam', 'avg_hours' => 4],
                        ['name' => 'Satellite/DSTV installation', 'price' => 2300, 'icon' => 'MaterialIcons/satellite-alt', 'avg_hours' => 3],
                    ],
                ],
                
                [
                    'name' => 'Moving & Labour',
                    'slug' => 'moving-labour',
                    'icon' => 'MaterialIcons/local-shipping',
                    'services' => [
                        ['name' => 'House moving', 'price' => 2000, 'icon' => 'MaterialIcons/local-shipping', 'avg_hours' => 5],
                        ['name' => 'Furniture moving', 'price' => 2000, 'icon' => 'MaterialIcons/chair', 'avg_hours' => 3],
                        ['name' => 'Loading & unloading', 'price' => 1500, 'icon' => 'MaterialIcons/upload', 'avg_hours' => 2],
                        ['name' => 'General labour', 'price' => 1300, 'icon' => 'MaterialIcons/engineering', 'avg_hours' => 4],
                        ['name' => 'Site cleanup', 'price' => 1500, 'icon' => 'MaterialIcons/delete-sweep', 'avg_hours' => 3],
                    ],
                ],
                [
                    'name' => 'Casual Support',
                    'slug' => 'casual-support',
                    'icon' => 'MaterialIcons/support-agent',
                    'services' => [
                        // Moved from Moving & Labour
                        ['name' => 'Market errands', 'price' => 1300, 'icon' => 'MaterialIcons/shopping-bag', 'avg_hours' => 2],
                        // New
                        ['name' => 'Security guard (event/compound)', 'price' => 2000, 'icon' => 'MaterialIcons/security', 'avg_hours' => 8],
                        ['name' => 'Errand services', 'price' => 1300, 'icon' => 'MaterialIcons/directions-run', 'avg_hours' => 2],
                        ['name' => 'Home assistance', 'price' => 1500, 'icon' => 'MaterialIcons/home', 'avg_hours' => 3],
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
                        'description' => $catData['name'],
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
                            'slug' => Str::slug($serviceData['name']),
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