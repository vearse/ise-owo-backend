<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServiceCollection;
use App\Models\CollectionTier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ServiceCollectionSeeder extends Seeder
{
    private array $collections = [];

    public function run(): void
    {
        $this->buildCollections();
        $this->seedCollections();
    }

    private function buildCollections(): void
    {
        // ================================================================
        // 🚚 1. COMPLETE HOUSE RELOCATION
        // ================================================================
        $this->collections['complete-house-relocation'] = [
            'name' => 'Complete House Relocation',
            'description' => 'End‑to‑end moving: disassembly, moving, setup, cleaning, and touch‑ups. Everything you need to move without lifting a finger.',
            'icon' => 'MaterialIcons/local-shipping',
            'group' => 'moving',
            'services' => [
                ['slug' => 'furniture-repair', 'step_order' => 1, 'notes' => 'Disassemble large furniture (bed, wardrobe, shelves)', 'is_optional' => false],
                ['slug' => 'house-moving', 'step_order' => 2, 'notes' => 'Move all belongings to new location', 'is_optional' => false],
                ['slug' => 'general-house-cleaning', 'step_order' => 3, 'notes' => 'Deep clean the new apartment before arranging', 'is_optional' => false],
                ['slug' => 'furniture-repair', 'step_order' => 4, 'notes' => 'Reassemble furniture in the new home', 'is_optional' => false],
                ['slug' => 'socket-switch-installation', 'step_order' => 5, 'notes' => 'Reconnect light switches, sockets, and bulbs', 'is_optional' => false],
                ['slug' => 'interior-painting', 'step_order' => 6, 'notes' => 'Touch‑up scuffs and repaint accent walls if needed', 'is_optional' => true],
                ['slug' => 'curtain-blind-installation', 'step_order' => 7, 'notes' => 'Install curtains or blinds in the new home', 'is_optional' => true],
                ['slug' => 'post-event-cleanup', 'step_order' => 8, 'notes' => 'Final cleanup and packaging removal', 'is_optional' => false],
            ],
            'tiers' => [
                [
                    'name' => 'Studio / 1 Bedroom',
                    'description' => 'Moving from a small apartment. Includes disassembly of up to 2 large items, transport, cleaning, and reassembly.',
                    'price' => 80000,
                    'estimated_hours' => 10,
                ],
                [
                    'name' => '2-3 Bedroom Flat',
                    'description' => 'Standard family flat move. Full service for all rooms, including curtain installation.',
                    'price' => 180000,
                    'estimated_hours' => 18,
                ],
                [
                    'name' => '4 Bedroom / Duplex',
                    'description' => 'Large home relocation with multiple large furniture pieces. Includes painting touch‑ups if needed.',
                    'price' => 350000,
                    'estimated_hours' => 30,
                ],
            ],
        ];

        // ================================================================
        // 🏠 2. NEW HOME SETUP (JUST GOT KEYS)
        // ================================================================
        $this->collections['new-home-setup'] = [
            'name' => 'New Home Setup (Just Got Keys)',
            'description' => 'When you get the keys to a new apartment, this bundle ensures everything is safe, clean, and live‑in ready.',
            'icon' => 'MaterialIcons/home',
            'group' => 'home_setup',
            'services' => [
                ['slug' => 'fault-detection-repair', 'step_order' => 1, 'notes' => 'Inspect all electrical points and wiring', 'is_optional' => false],
                ['slug' => 'plumbing-water', 'step_order' => 2, 'notes' => 'Check all taps, pipes, and toilet for leaks', 'is_optional' => false],
                ['slug' => 'general-house-cleaning', 'step_order' => 3, 'notes' => 'Full deep cleaning of the apartment', 'is_optional' => false],
                ['slug' => 'curtain-blind-installation', 'step_order' => 4, 'notes' => 'Install curtains or blinds on all windows', 'is_optional' => false],
                ['slug' => 'ac-installation', 'step_order' => 5, 'notes' => 'Install AC unit in at least one room', 'is_optional' => true],
                ['slug' => 'generator-servicing-installation', 'step_order' => 6, 'notes' => 'Set up generator or service existing one', 'is_optional' => true],
            ],
            'tiers' => [
                [
                    'name' => 'Studio / 1 Bedroom',
                    'description' => 'Setup for a small apartment. Includes essential checks, cleaning, and curtain installation.',
                    'price' => 45000,
                    'estimated_hours' => 8,
                ],
                [
                    'name' => '2-3 Bedroom Flat',
                    'description' => 'Standard setup with full cleaning, curtain installation, and optional AC/generator setup.',
                    'price' => 85000,
                    'estimated_hours' => 14,
                ],
            ],
        ];

        // ================================================================
        // 🎉 3. FULL OWAMBE PARTY PACKAGE
        // ================================================================
        $this->collections['full-owambe-party-package'] = [
            'name' => 'Full Owambe Party Package',
            'description' => 'Everything for a world‑class Nigerian party: food, drinks, music, decoration, photography, and post‑party cleanup.',
            'icon' => 'MaterialIcons/celebration',
            'group' => 'events',
            'services' => [
                ['slug' => 'event-decoration', 'step_order' => 1, 'notes' => 'Venue decoration with balloons, backdrops, table settings', 'is_optional' => false],
                ['slug' => 'catering-services', 'step_order' => 2, 'notes' => 'Full meal service (rice, swallow, soup, protein)', 'is_optional' => false],
                ['slug' => 'small-chops-catering', 'step_order' => 3, 'notes' => 'Small chops and finger foods for guests', 'is_optional' => false],
                ['slug' => 'drinks-cocktail-service', 'step_order' => 4, 'notes' => 'Bar service with cocktails, soft drinks, and ice', 'is_optional' => true],
                ['slug' => 'dj-services', 'step_order' => 5, 'notes' => 'DJ with sound system for music', 'is_optional' => false],
                ['slug' => 'event-photography', 'step_order' => 6, 'notes' => 'Capture every moment', 'is_optional' => true],
                ['slug' => 'post-event-cleanup', 'step_order' => 7, 'notes' => 'Venue cleanup after the party', 'is_optional' => false],
            ],
            'tiers' => [
                [
                    'name' => 'Intimate Owambe (20-30 guests)',
                    'description' => 'Small gathering with decoration, meal, small chops, DJ, and cleanup.',
                    'price' => 250000,
                    'estimated_hours' => 8,
                ],
                [
                    'name' => 'Standard Owambe (50-100 guests)',
                    'description' => 'Full party with premium decoration, catering, small chops, drinks, DJ, photography, and cleanup.',
                    'price' => 600000,
                    'estimated_hours' => 12,
                ],
                [
                    'name' => 'Grand Owambe (100+ guests)',
                    'description' => 'Large‑scale event with luxury decoration, gourmet catering, cocktail service, live band option, photography/videography, full coordination.',
                    'price' => 1500000,
                    'estimated_hours' => 16,
                ],
            ],
        ];

        // ================================================================
        // 💍 4. BRIDE'S WEDDING PREP
        // ================================================================
        $this->collections['bridal-wedding-prep'] = [
            'name' => 'Bride\'s Wedding Prep',
            'description' => 'From beauty to tailoring to on‑the‑day coordination — all the services a bride needs to shine.',
            'icon' => 'MaterialIcons/favorite',
            'group' => 'events',
            'services' => [
                ['slug' => 'bridal-makeup', 'step_order' => 1, 'notes' => 'Bridal makeup on wedding morning', 'is_optional' => false],
                ['slug' => 'hair-styling', 'step_order' => 2, 'notes' => 'Bridal hair styling', 'is_optional' => false],
                ['slug' => 'gele-tying', 'step_order' => 3, 'notes' => 'Gele tying for the bride', 'is_optional' => true],
                ['slug' => 'bridal-wear', 'step_order' => 4, 'notes' => 'Final fitting and adjustments to wedding gown', 'is_optional' => false],
                ['slug' => 'event-decoration', 'step_order' => 5, 'notes' => 'Bridal suite decoration', 'is_optional' => true],
                ['slug' => 'event-planning-coordination', 'step_order' => 6, 'notes' => 'On‑the‑day wedding coordination', 'is_optional' => true],
            ],
            // No tiers: bride's personal prep is a fixed package; scaling not needed.
        ];

        // ================================================================
        // 🎂 5. BIRTHDAY PARTY (now a general collection with subtypes)
        // ================================================================
        $this->collections['birthday-party'] = [
            'name' => 'Birthday Party',
            'description' => 'Celebrate any age with our themed party packages: children, adults, and milestone celebrations.',
            'icon' => 'MaterialIcons/cake',
            'group' => 'events',
            'services' => [
                ['slug' => 'event-decoration', 'step_order' => 1, 'notes' => 'Themed decoration (balloons, backdrops)', 'is_optional' => false],
                ['slug' => 'cake-baking', 'step_order' => 2, 'notes' => 'Custom birthday cake', 'is_optional' => false],
                ['slug' => 'small-chops-snacks', 'step_order' => 3, 'notes' => 'Finger foods and snacks', 'is_optional' => false],
                ['slug' => 'event-photography', 'step_order' => 4, 'notes' => 'Photography coverage', 'is_optional' => true],
                ['slug' => 'dj-services', 'step_order' => 5, 'notes' => 'Music and games (MC optional)', 'is_optional' => true],
                ['slug' => 'post-event-cleanup', 'step_order' => 6, 'notes' => 'Clean venue after party', 'is_optional' => false],
            ],
            'tiers' => [
                [
                    'name' => 'Child’s Birthday (5-15 kids)',
                    'description' => 'Colorful balloon decoration, kids’ cake, small chops, children’s music/DJ, and cleanup.',
                    'price' => 120000,
                    'estimated_hours' => 5,
                ],
                [
                    'name' => 'Adult Birthday (20-40 guests)',
                    'description' => 'Elegant decoration, premium cake, assorted small chops, DJ, photography, and cleanup.',
                    'price' => 250000,
                    'estimated_hours' => 7,
                ],
                [
                    'name' => 'Milestone / Elderly Celebration (20-50 guests)',
                    'description' => 'Dignified decoration, classic cake, full catering, live background music, photography, and cleanup.',
                    'price' => 350000,
                    'estimated_hours' => 8,
                ],
            ],
        ];

        // ================================================================
        // 🧹 6. MONTHLY HOME MAINTENANCE
        // ================================================================
        $this->collections['monthly-home-maintenance'] = [
            'name' => 'Monthly Home Maintenance',
            'description' => 'Keep your home in top shape every month: cleaning, AC servicing, generator check, fumigation, and plumbing.',
            'icon' => 'MaterialIcons/build-circle',
            'group' => 'maintenance',
            'services' => [
                ['slug' => 'general-house-cleaning', 'step_order' => 1, 'notes' => 'Weekly cleaning (4 visits per month)', 'is_optional' => false],
                ['slug' => 'ac-servicing-gas-refill', 'step_order' => 2, 'notes' => 'Monthly AC servicing', 'is_optional' => false],
                ['slug' => 'generator-servicing-installation', 'step_order' => 3, 'notes' => 'Monthly generator oil and filter check', 'is_optional' => false],
                ['slug' => 'fumigation', 'step_order' => 4, 'notes' => 'Quarterly fumigation (automatically scheduled)', 'is_optional' => false],
                ['slug' => 'plumbing-water', 'step_order' => 5, 'notes' => 'Quarterly check of taps, pipes and toilets', 'is_optional' => true],
            ],
            // No tiers: fixed monthly package.
        ];

        // ================================================================
        // 🎄 7. FESTIVE SEASON PREP (CHRISTMAS / SALAH)
        // ================================================================
        $this->collections['festive-season-prep'] = [
            'name' => 'Festive Season Prep',
            'description' => 'Get your home ready for Christmas or Salah: deep cleaning, painting touch‑ups, cooking, and decoration.',
            'icon' => 'MaterialIcons/auto-awesome',
            'group' => 'seasonal',
            'services' => [
                ['slug' => 'deep-cleaning', 'step_order' => 1, 'notes' => 'Whole house deep cleaning', 'is_optional' => false],
                ['slug' => 'interior-painting', 'step_order' => 2, 'notes' => 'Touch‑up walls and repaint living areas', 'is_optional' => true],
                ['slug' => 'curtain-blind-installation', 'step_order' => 3, 'notes' => 'Change to festive curtains or add blinds', 'is_optional' => true],
                ['slug' => 'event-decoration', 'step_order' => 4, 'notes' => 'Set up festive decorations (tree, lights)', 'is_optional' => true],
                ['slug' => 'meal-prep-service', 'step_order' => 5, 'notes' => 'Pre‑cook festive meals (jollof rice, fried rice, stew)', 'is_optional' => false],
                ['slug' => 'car-wash', 'step_order' => 6, 'notes' => 'Car wash for the family vehicle', 'is_optional' => true],
            ],
            'tiers' => [
                [
                    'name' => 'Small Home (1-2 bedrooms)',
                    'description' => 'Deep clean, basic painting touch‑up, meal prep for 4, car wash.',
                    'price' => 80000,
                    'estimated_hours' => 10,
                ],
                [
                    'name' => 'Large Home (3+ bedrooms)',
                    'description' => 'Full deep clean, interior painting, curtain change, festive decoration, meal prep for 10, car wash.',
                    'price' => 180000,
                    'estimated_hours' => 20,
                ],
            ],
        ];

        // ================================================================
        // 👶 8. NEW BABY / OMUGWO PACKAGE
        // ================================================================
        $this->collections['new-baby-package'] = [
            'name' => 'New Baby Package (Omugwo)',
            'description' => 'Support for new parents: cleaning, meal prep, laundry, babysitting, and postpartum care.',
            'icon' => 'MaterialIcons/child-care',
            'group' => 'care',
            'services' => [
                ['slug' => 'general-house-cleaning', 'step_order' => 1, 'notes' => 'Daily or weekly cleaning', 'is_optional' => false],
                ['slug' => 'meal-prep-service', 'step_order' => 2, 'notes' => 'Prepare nutritious meals for the nursing mother', 'is_optional' => false],
                ['slug' => 'laundry-ironing', 'step_order' => 3, 'notes' => 'Baby clothes and household laundry', 'is_optional' => true],
                ['slug' => 'babysitting', 'step_order' => 4, 'notes' => 'Help with older children while mother rests', 'is_optional' => true],
                ['slug' => 'nanny-service', 'step_order' => 5, 'notes' => 'Full‑time nanny for the newborn (can be extended)', 'is_optional' => true],
                ['slug' => 'elderly-care', 'step_order' => 6, 'notes' => 'If a grandmother is visiting, assistance for her', 'is_optional' => true],
            ],
            // No tiers: one size fits most.
        ];

        // ================================================================
        // 🏡 9. LANDLORD MOVE‑OUT INSPECTION
        // ================================================================
        $this->collections['landlord-move-out-inspection'] = [
            'name' => 'Landlord Move‑Out Inspection Ready',
            'description' => 'Get your deposit back: deep cleaning, wall touch‑ups, minor repairs, and a professional finish.',
            'icon' => 'MaterialIcons/assignment',
            'group' => 'moving',
            'services' => [
                ['slug' => 'deep-cleaning', 'step_order' => 1, 'notes' => 'Move‑out deep cleaning of every room', 'is_optional' => false],
                ['slug' => 'interior-painting', 'step_order' => 2, 'notes' => 'Paint over scuffs and marks', 'is_optional' => false],
                ['slug' => 'furniture-repair', 'step_order' => 3, 'notes' => 'Fix any furniture that belongs to the landlord', 'is_optional' => true],
                ['slug' => 'plumbing-water', 'step_order' => 4, 'notes' => 'Fix leaking taps or running toilets', 'is_optional' => true],
                ['slug' => 'socket-switch-installation', 'step_order' => 5, 'notes' => 'Replace broken switches/sockets', 'is_optional' => true],
                ['slug' => 'site-cleanup', 'step_order' => 6, 'notes' => 'Remove all trash, leave the apartment spotless', 'is_optional' => false],
            ],
            'tiers' => [
                [
                    'name' => 'Studio / 1 Bedroom',
                    'price' => 40000,
                    'estimated_hours' => 6,
                ],
                [
                    'name' => '2-3 Bedroom Flat',
                    'price' => 75000,
                    'estimated_hours' => 12,
                ],
                [
                    'name' => '4+ Bedroom / Duplex',
                    'price' => 140000,
                    'estimated_hours' => 20,
                ],
            ],
        ];

        // ================================================================
        // 🛠️ 10. QUICK EMERGENCY REPAIR BUNDLE
        // ================================================================
        $this->collections['quick-emergency-repair-bundle'] = [
            'name' => 'Quick Emergency Repair Bundle',
            'description' => 'One call for urgent home fixes: plumbing leak, electrical fault, and a broken lock.',
            'icon' => 'MaterialIcons/report-problem',
            'group' => 'emergency',
            'services' => [
                ['slug' => 'leak-repair', 'step_order' => 1, 'notes' => 'Fix the most urgent leak', 'is_optional' => false],
                ['slug' => 'fault-detection-repair', 'step_order' => 2, 'notes' => 'Trace and fix electrical fault', 'is_optional' => false],
                ['slug' => 'lock-installation', 'step_order' => 3, 'notes' => 'Replace or repair broken lock', 'is_optional' => true],
            ],
            // Fixed price; no tiers.
        ];

        // ================================================================
        // 💄 11. HOME BEAUTY DAY
        // ================================================================
        $this->collections['home-beauty-day'] = [
            'name' => 'Home Beauty Day',
            'description' => 'Full glam squad at your doorstep: makeup, hair, nails, and gele tying.',
            'icon' => 'MaterialIcons/face',
            'group' => 'personal_care',
            'services' => [
                ['slug' => 'makeup', 'step_order' => 1, 'notes' => 'Everyday or party makeup', 'is_optional' => false],
                ['slug' => 'hair-styling', 'step_order' => 2, 'notes' => 'Hair styling (braids, curls, or updo)', 'is_optional' => false],
                ['slug' => 'manicure-pedicure', 'step_order' => 3, 'notes' => 'Manicure and pedicure', 'is_optional' => false],
                ['slug' => 'gele-tying', 'step_order' => 4, 'notes' => 'Gele tying for asoebi or event', 'is_optional' => true],
                ['slug' => 'eyelash-extensions', 'step_order' => 5, 'notes' => 'Eyelash extensions', 'is_optional' => true],
            ],
            // No tiers.
        ];

        // ================================================================
        // 👗 12. TAILORING WARDROBE REFRESH
        // ================================================================
        $this->collections['tailoring-wardrobe-refresh'] = [
            'name' => 'Tailoring Wardrobe Refresh',
            'description' => 'Multiple tailoring services in one booking: native wear, alterations, and uniforms.',
            'icon' => 'MaterialIcons/checkroom',
            'group' => 'personal_care',
            'services' => [
                ['slug' => 'general-tailoring', 'step_order' => 1, 'notes' => 'Sew new everyday outfit (top and skirt/trouser)', 'is_optional' => false],
                ['slug' => 'native-wear-ankara-others', 'step_order' => 2, 'notes' => 'Ankara gown or top and wrapper', 'is_optional' => true],
                ['slug' => 'african-wear-agbada-kaftan', 'step_order' => 3, 'notes' => 'Agbada or kaftan for special occasion', 'is_optional' => true],
                ['slug' => 'quick-clothes-fixing', 'step_order' => 4, 'notes' => 'Alterations and hemming on existing clothes', 'is_optional' => false],
            ],
            // No tiers.
        ];

        // ================================================================
        // 🏢 13. SMALL OFFICE / SHOP SETUP
        // ================================================================
        $this->collections['small-office-shop-setup'] = [
            'name' => 'Small Office / Shop Setup',
            'description' => 'Get your new office or shop ready: painting, electrical, cleaning, signage, and branding.',
            'icon' => 'MaterialIcons/storefront',
            'group' => 'business',
            'services' => [
                ['slug' => 'interior-painting', 'step_order' => 1, 'notes' => 'Paint office walls', 'is_optional' => false],
                ['slug' => 'socket-switch-installation', 'step_order' => 2, 'notes' => 'Add extra sockets and network points', 'is_optional' => false],
                ['slug' => 'general-house-cleaning', 'step_order' => 3, 'notes' => 'Post‑construction cleanup', 'is_optional' => false],
                ['slug' => 'digital-document-printing-a4-a3', 'step_order' => 4, 'notes' => 'Print business cards, letterheads, flyers', 'is_optional' => true],
                ['slug' => 'large-format-printing-banners-posters', 'step_order' => 5, 'notes' => 'Print shop banner and signage', 'is_optional' => true],
                ['slug' => 'curtain-blind-installation', 'step_order' => 6, 'notes' => 'Install blinds for windows', 'is_optional' => true],
            ],
            'tiers' => [
                [
                    'name' => 'Single Room Office',
                    'description' => 'Painting, basic electrical, cleaning, and printing of 100 business cards.',
                    'price' => 60000,
                    'estimated_hours' => 10,
                ],
                [
                    'name' => 'Full Shop / Suite',
                    'description' => 'Full interior painting, 5+ sockets, deep clean, banner printing, and branding materials.',
                    'price' => 150000,
                    'estimated_hours' => 20,
                ],
            ],
        ];

        // ================================================================
        // 🖼️ 14. GRADUATION / CERTIFICATE FRAMING BUNDLE
        // ================================================================
        $this->collections['graduation-certificate-framing-bundle'] = [
            'name' => 'Graduation / Certificate Framing Bundle',
            'description' => 'Frame your hard‑earned certificates and portraits: printing, framing, and hanging.',
            'icon' => 'MaterialIcons/school',
            'group' => 'personal',
            'services' => [
                ['slug' => 'digital-document-printing-a4-a3', 'step_order' => 1, 'notes' => 'Reprint certificates if needed', 'is_optional' => true],
                ['slug' => 'certificate-document-framing', 'step_order' => 2, 'notes' => 'Frame degree, NYSC, and professional certificates', 'is_optional' => false],
                ['slug' => 'picture-canvas-photo-framing', 'step_order' => 3, 'notes' => 'Frame graduation portrait', 'is_optional' => false],
                ['slug' => 'curtain-blind-installation', 'step_order' => 4, 'notes' => 'Hang framed pictures on the wall (if service includes drilling)', 'is_optional' => true],
            ],
            // No tiers: one size fits most.
        ];

        // ================================================================
        // ✈️ 15. I JUST GOT BACK (DIASPORA RETURN)
        // ================================================================
        $this->collections['i-just-got-back-diaspora'] = [
            'name' => 'I Just Got Back (Diaspora Return)',
            'description' => 'Arriving from abroad? Get your home cleaned, fridge stocked, AC serviced, and car washed.',
            'icon' => 'MaterialIcons/flight-land',
            'group' => 'home_setup',
            'services' => [
                ['slug' => 'general-house-cleaning', 'step_order' => 1, 'notes' => 'Deep clean the house after months of being closed', 'is_optional' => false],
                ['slug' => 'meal-prep-service', 'step_order' => 2, 'notes' => 'Stock the fridge with homemade meals (stews, soups)', 'is_optional' => false],
                ['slug' => 'ac-servicing-gas-refill', 'step_order' => 3, 'notes' => 'Service all AC units', 'is_optional' => false],
                ['slug' => 'generator-servicing-installation', 'step_order' => 4, 'notes' => 'Service generator and fill fuel', 'is_optional' => false],
                ['slug' => 'car-wash', 'step_order' => 5, 'notes' => 'Wash the car that has been parked', 'is_optional' => true],
            ],
            'tiers' => [
                [
                    'name' => 'Small Home (1-2 bedrooms)',
                    'price' => 50000,
                    'estimated_hours' => 8,
                ],
                [
                    'name' => 'Large Home (3+ bedrooms)',
                    'price' => 100000,
                    'estimated_hours' => 14,
                ],
            ],
        ];

        // ================================================================
        // 👵 16. ELDERLY PARENT CARE PACKAGE
        // ================================================================
        $this->collections['elderly-parent-care-package'] = [
            'name' => 'Elderly Parent Care Package',
            'description' => 'Regular care for elderly parents: cleaning, cooking, caregiving, and home maintenance.',
            'icon' => 'MaterialIcons/elderly',
            'group' => 'care',
            'services' => [
                ['slug' => 'elderly-care', 'step_order' => 1, 'notes' => 'Daily or weekly caregiving visits', 'is_optional' => false],
                ['slug' => 'general-house-cleaning', 'step_order' => 2, 'notes' => 'House cleaning', 'is_optional' => false],
                ['slug' => 'meal-prep-service', 'step_order' => 3, 'notes' => 'Cook healthy meals', 'is_optional' => false],
                ['slug' => 'laundry-ironing', 'step_order' => 4, 'notes' => 'Wash and iron clothes', 'is_optional' => true],
                ['slug' => 'generator-servicing-installation', 'step_order' => 5, 'notes' => 'Ensure generator is working for the elderly', 'is_optional' => true],
            ],
            // No tiers.
        ];

        // ================================================================
        // 🎤 17. SMALL EVENT HOSTING (HOUSE PARTY)
        // ================================================================
        $this->collections['small-event-hosting'] = [
            'name' => 'Small Event Hosting (House Party)',
            'description' => 'Host a small gathering at home: snacks, drinks, music, and cleanup.',
            'icon' => 'MaterialIcons/nightlife',
            'group' => 'events',
            'services' => [
                ['slug' => 'small-chops-snacks', 'step_order' => 1, 'notes' => 'Small chops for guests', 'is_optional' => false],
                ['slug' => 'drinks-cocktail-service', 'step_order' => 2, 'notes' => 'Cocktails and drinks service', 'is_optional' => true],
                ['slug' => 'dj-services', 'step_order' => 3, 'notes' => 'DJ for music', 'is_optional' => true],
                ['slug' => 'post-event-cleanup', 'step_order' => 4, 'notes' => 'Clean up after the party', 'is_optional' => false],
            ],
            'tiers' => [
                [
                    'name' => '5-10 guests',
                    'price' => 50000,
                    'estimated_hours' => 4,
                ],
                [
                    'name' => '15-25 guests',
                    'price' => 100000,
                    'estimated_hours' => 6,
                ],
            ],
        ];

        // ================================================================
        // 🖨️ 18. BUSINESS BRANDING LAUNCH PACK
        // ================================================================
        $this->collections['business-branding-launch-pack'] = [
            'name' => 'Business Branding Launch Pack',
            'description' => 'Everything a small business needs to brand: printing, framing, photography, and signage.',
            'icon' => 'MaterialIcons/rocket-launch',
            'group' => 'business',
            'services' => [
                ['slug' => 'digital-document-printing-a4-a3', 'step_order' => 1, 'notes' => 'Print flyers, business cards, letterheads', 'is_optional' => false],
                ['slug' => 'large-format-printing-banners-posters', 'step_order' => 2, 'notes' => 'Banners and posters for the launch', 'is_optional' => false],
                ['slug' => 'screen-printing-t-shirts-branded-wear', 'step_order' => 3, 'notes' => 'Branded t‑shirts for staff', 'is_optional' => true],
                ['slug' => 'event-signage-framing-welcome-boards', 'step_order' => 4, 'notes' => 'Welcome board for the shop', 'is_optional' => true],
                ['slug' => 'portrait-photography', 'step_order' => 5, 'notes' => 'Professional headshots for the team', 'is_optional' => true],
            ],
            'tiers' => [
                [
                    'name' => 'Startup Pack',
                    'description' => '200 business cards, 50 A4 flyers, 1 banner, and 1 welcome board.',
                    'price' => 35000,
                    'estimated_hours' => 8,
                ],
                [
                    'name' => 'Premium Launch Pack',
                    'description' => '500 business cards, 200 flyers, 2 banners, 10 branded t‑shirts, welcome board, and team headshots.',
                    'price' => 100000,
                    'estimated_hours' => 16,
                ],
            ],
        ];

        // ================================================================
        // 🎯 19. ALL‑IN‑ONE WEDDING PACKAGE (FULL)
        // ================================================================
        $this->collections['all-in-one-wedding-package'] = [
            'name' => 'All‑In‑One Wedding Package',
            'description' => 'Complete wedding planning and execution: decoration, catering, photography, music, and coordination.',
            'icon' => 'MaterialIcons/favorite',
            'group' => 'events',
            'services' => [
                ['slug' => 'event-planning-coordination', 'step_order' => 1, 'notes' => 'Full wedding planning', 'is_optional' => false],
                ['slug' => 'event-decoration', 'step_order' => 2, 'notes' => 'Venue decoration', 'is_optional' => false],
                ['slug' => 'catering-services', 'step_order' => 3, 'notes' => 'Main meal service', 'is_optional' => false],
                ['slug' => 'meal-prep-service', 'step_order' => 4, 'notes' => 'Pre‑cook festive meals (jollof rice, fried rice, stew)', 'is_optional' => false],
                ['slug' => 'cake-baking', 'step_order' => 5, 'notes' => 'Wedding cake', 'is_optional' => false],
                ['slug' => 'dj-services', 'step_order' => 6, 'notes' => 'Reception DJ', 'is_optional' => false],
                ['slug' => 'event-photography', 'step_order' => 7, 'notes' => 'Wedding photography', 'is_optional' => false],
                ['slug' => 'event-videography', 'step_order' => 8, 'notes' => 'Wedding video coverage', 'is_optional' => true],
                ['slug' => 'post-event-cleanup', 'step_order' => 9, 'notes' => 'Venue cleanup', 'is_optional' => false],
            ],
            'tiers' => [
                [
                    'name' => 'Classic Wedding (50-100 guests)',
                    'description' => 'Standard decoration, meal, cake, DJ, photography, and coordination.',
                    'price' => 800000,
                    'estimated_hours' => 14,
                ],
                [
                    'name' => 'Premium Wedding (100-200 guests)',
                    'description' => 'Luxury decoration, gourmet meal, premium cake, cocktail service, DJ, photography, videography, full coordination.',
                    'price' => 2000000,
                    'estimated_hours' => 20,
                ],
            ],
        ];

        // ================================================================
        // 🕊️ 20. MEMORIAL SERVICE PACKAGE (FUNERAL / CELEBRATION)
        // ================================================================
        $this->collections['memorial-service-package'] = [
            'name' => 'Memorial Service Package (Funeral, Celebration)',
            'description' => 'Dignified support for funeral and memorial services: catering, decoration, photography, sound, and cleanup.',
            'icon' => 'MaterialIcons/eco',
            'group' => 'events',
            'services' => [
                ['slug' => 'event-decoration', 'step_order' => 1, 'notes' => 'Solemn venue decoration with wreaths, backdrop, and seating', 'is_optional' => false],
                ['slug' => 'catering-services', 'step_order' => 2, 'notes' => 'Meal service for guests (rice, soup, protein)', 'is_optional' => false],
                ['slug' => 'small-chops-catering', 'step_order' => 3, 'notes' => 'Finger foods and small chops', 'is_optional' => true],
                ['slug' => 'event-photography', 'step_order' => 4, 'notes' => 'Document the memorial service', 'is_optional' => true],
                ['slug' => 'dj-services', 'step_order' => 5, 'notes' => 'Background music or live hymns', 'is_optional' => true],
                ['slug' => 'canopy-tent-chair-rental', 'step_order' => 6, 'notes' => 'Tent, chairs, and tables for guests', 'is_optional' => true],
                ['slug' => 'post-event-cleanup', 'step_order' => 7, 'notes' => 'Clean up venue after the service', 'is_optional' => false],
            ],
            'tiers' => [
                [
                    'name' => 'Private Service (up to 50 guests)',
                    'description' => 'Simple decoration, meal for 50, small chops optional, background music, photography.',
                    'price' => 250000,
                    'estimated_hours' => 8,
                ],
                [
                    'name' => 'Public Memorial (50-200 guests)',
                    'description' => 'Full venue setup with canopy, chairs, decoration, meal, small chops, DJ/band, photography, and cleanup.',
                    'price' => 600000,
                    'estimated_hours' => 14,
                ],
            ],
        ];

        // ================================================================
        // 🚗 21. FULL CAR SERVICING PACKAGE
        // ================================================================
        $this->collections['car-servicing-package'] = [
            'name' => 'Full Car Servicing Package',
            'description' => 'Complete vehicle maintenance in one booking: oil change, diagnosis, wash, tyre check, and battery.',
            'icon' => 'MaterialIcons/directions-car',
            'group' => 'automotive',
            'services' => [
                ['slug' => 'oil-change-service', 'step_order' => 1, 'notes' => 'Change engine oil and oil filter', 'is_optional' => false],
                ['slug' => 'basic-car-diagnosis', 'step_order' => 2, 'notes' => 'OBD scan and vehicle health report', 'is_optional' => false],
                ['slug' => 'car-wash', 'step_order' => 3, 'notes' => 'Full car wash (exterior and interior)', 'is_optional' => false],
                ['slug' => 'car-detailing', 'step_order' => 4, 'notes' => 'Premium car detailing (optional but recommended)', 'is_optional' => true],
                ['slug' => 'battery-jumpstart', 'step_order' => 5, 'notes' => 'Battery check and replacement if needed', 'is_optional' => true],
                ['slug' => 'vulcanizer-tyre-repair-inflation', 'step_order' => 6, 'notes' => 'Check all tyres, repair or inflate as needed', 'is_optional' => true],
            ],
            'tiers' => [
                [
                    'name' => 'Basic Service',
                    'description' => 'Oil change, diagnosis, exterior car wash, and tyre check.',
                    'price' => 15000,
                    'estimated_hours' => 3,
                ],
                [
                    'name' => 'Premium Service',
                    'description' => 'Full synthetic oil change, deep interior/exterior detailing, battery check, and tyre repair.',
                    'price' => 35000,
                    'estimated_hours' => 5,
                ],
            ],
        ];

        // ================================================================
        // 🏡 22. PRE‑SALE / POST‑SALE HOME MAKEOVER
        // ================================================================
        $this->collections['pre-sale-post-sale-home-makeover'] = [
            'name' => 'Pre‑Sale / Post‑Sale Home Makeover',
            'description' => 'Maximise your property value before selling or renting: deep cleaning, painting, repairs, and fumigation.',
            'icon' => 'MaterialIcons/house',
            'group' => 'home_property',
            'services' => [
                ['slug' => 'deep-cleaning', 'step_order' => 1, 'notes' => 'Whole house deep cleaning', 'is_optional' => false],
                ['slug' => 'interior-painting', 'step_order' => 2, 'notes' => 'Touch‑up or full interior repaint', 'is_optional' => false],
                ['slug' => 'furniture-repair', 'step_order' => 3, 'notes' => 'Fix built‑in wardrobes, cabinets, and fixtures', 'is_optional' => true],
                ['slug' => 'door-installation', 'step_order' => 4, 'notes' => 'Repair or replace damaged doors', 'is_optional' => true],
                ['slug' => 'fumigation', 'step_order' => 5, 'notes' => 'Pest control treatment', 'is_optional' => true],
                ['slug' => 'curtain-blind-installation', 'step_order' => 6, 'notes' => 'Remove old or install new curtains/blinds', 'is_optional' => true],
                ['slug' => 'plumbing-water', 'step_order' => 7, 'notes' => 'Check and fix leaking taps or pipes', 'is_optional' => true],
                ['slug' => 'socket-switch-installation', 'step_order' => 8, 'notes' => 'Replace broken switches and sockets', 'is_optional' => true],
                ['slug' => 'site-cleanup', 'step_order' => 9, 'notes' => 'Remove all debris, leave the property spotless', 'is_optional' => false],
            ],
            'tiers' => [
                [
                    'name' => 'Studio / 1 Bedroom',
                    'price' => 65000,
                    'estimated_hours' => 10,
                ],
                [
                    'name' => '2-3 Bedroom Flat',
                    'price' => 140000,
                    'estimated_hours' => 20,
                ],
                [
                    'name' => '4+ Bedroom / Duplex',
                    'price' => 280000,
                    'estimated_hours' => 35,
                ],
            ],
        ];
    }

    private function seedCollections(): void
    {
        foreach ($this->collections as $slug => $collectionData) {
            $collection = ServiceCollection::updateOrCreate(
                ['slug' => $slug],
                [
                    'name'        => $collectionData['name'],
                    'description' => $collectionData['description'],
                    'icon'        => $collectionData['icon'] ?? '📦',
                    'group'       => $collectionData['group'] ?? 'general',
                    'is_active'   => true,
                    'sort_order'  => array_search($slug, array_keys($this->collections)) + 1,
                ]
            );

            DB::table('service_collection_items')->where('service_collection_id', $collection->id)->delete();

            foreach ($collectionData['services'] as $item) {
                $service = Service::where('slug', $item['slug'])->first();
                if (!$service) continue;

                DB::table('service_collection_items')->insert([
                    'service_collection_id' => $collection->id,
                    'service_id'           => $service->id,
                    'step_order'           => $item['step_order'],
                    'notes'                => $item['notes'] ?? null,
                    'is_optional'          => $item['is_optional'] ?? false,
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ]);
            }

            // Seed tiers for this collection (if any)
            if (isset($collectionData['tiers'])) {
                DB::table('collection_tiers')->where('service_collection_id', $collection->id)->delete();
                foreach ($collectionData['tiers'] as $order => $tier) {
                    CollectionTier::create([
                        'service_collection_id' => $collection->id,
                        'name'                 => $tier['name'],
                        'description'          => $tier['description'] ?? null,
                        'price'                => $tier['price'],
                        'estimated_hours'      => $tier['estimated_hours'],
                        'requires_materials'   => $tier['requires_materials'] ?? false,
                        'sort_order'           => $order,
                    ]);
                }
            }
        }
    }
}