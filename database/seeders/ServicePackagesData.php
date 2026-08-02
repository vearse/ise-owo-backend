<?php

namespace Database\Seeders;

trait ServicePackagesData
{
    protected array $tierMap = [];

    public function buildTierMap(): void
    {
    // -------------------------------------------------------------
    // CLEANING SERVICES
    // -------------------------------------------------------------
    $this->tierMap['general-house-cleaning'] = [
        [
            'name' => 'Studio / 1 Bedroom',
            'description' => 'Sweep, mop, dust all surfaces, wipe down kitchen and bathroom, and tidy the space. Expected to be completed in about 2 and a half hours.',
            'price' => 4500,
            'estimated_hours' => 2.5,
            'requires_materials' => false,
        ],
        [
            'name' => '2-3 Bedroom Flat',
            'description' => 'Full clean of all rooms including bedrooms, living area, kitchen, and bathrooms. Covers sweeping, mopping, dusting, and surface wipe-downs. Expected completion is around 4 hours.',
            'price' => 8000,
            'estimated_hours' => 4,
            'requires_materials' => false,
        ],
        [
            'name' => '4+ Bedroom / Duplex',
            'description' => 'Thorough clean of a large home covering all floors, rooms, bathrooms, and common areas. This is a full day job expected to take around 6 hours.',
            'price' => 13500,
            'estimated_hours' => 6,
            'requires_materials' => false,
        ],
        [
            'name' => 'Office Space (small)',
            'description' => 'Clean up to 10 workstations including desks, floors, windows, and restrooms. Expected to be done in about 3 hours.',
            'price' => 10000,
            'estimated_hours' => 3,
            'requires_materials' => false,
        ],
        [
            'name' => 'Office Space (large)',
            'description' => 'Full clean of a large open-floor office with 10 or more workstations. Covers all surfaces, floors, restrooms, and common areas. Expected completion is around 6 hours.',
            'price' => 20000,
            'estimated_hours' => 6,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['deep-cleaning'] = [
        [
            'name' => 'Studio / 1 Bedroom',
            'description' => 'Deep clean of a studio or 1-bedroom apartment including inside cabinets, appliances, bathroom scrub, and all surfaces. Expected to take about 5 hours.',
            'price' => 10000,
            'estimated_hours' => 5,
            'requires_materials' => false,
        ],
        [
            'name' => '2-3 Bedroom Flat',
            'description' => 'Complete deep clean of a 2 to 3-bedroom flat covering all rooms, inside cabinets, appliances, tiles, and bathrooms. This is a full day job expected to take around 8 hours.',
            'price' => 18500,
            'estimated_hours' => 8,
            'requires_materials' => false,
        ],
        [
            'name' => '4+ Bedroom / Duplex',
            'description' => 'Whole-house deep clean for a large home or duplex. Covers every room, bathroom, kitchen, cabinets, and appliances. This is a large job that spans more than a day.',
            'price' => 30000,
            'estimated_hours' => 12,
            'requires_materials' => false,
        ],
        [
            'name' => 'Restroom Deep Cleaning',
            'description' => 'Thorough scrub, disinfection, and deodorizing of toilets, sinks, tiles, and all restroom surfaces. Expected to take about 2 hours.',
            'price' => 7000,
            'estimated_hours' => 2,
            'requires_materials' => false,
        ],
        [
            'name' => 'Kitchen Deep Clean',
            'description' => 'Deep clean of the kitchen including oven interior, tile degreasing, grease trap, cabinet wipe-down, and sink scrub. Expected to take about 3 hours.',
            'price' => 10000,
            'estimated_hours' => 3,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['post-construction-cleaning'] = [
        [
            'name' => 'Small site (1-2 rooms)',
            'description' => 'Remove construction dust, debris, and residue from 1 to 2 rooms. Covers floors, walls, windows, and fixtures. Expected to take about 6 hours.',
            'price' => 17500,
            'estimated_hours' => 6,
            'requires_materials' => false,
        ],
        [
            'name' => 'Medium (3-4 rooms)',
            'description' => 'Full post-construction cleanup of 3 to 4 rooms including debris removal, dust cleaning, floor scrubbing, and fixture polishing. This is a full day job expected to take around 10 hours.',
            'price' => 35000,
            'estimated_hours' => 10,
            'requires_materials' => false,
        ],
        [
            'name' => 'Large (whole house)',
            'description' => 'Complete post-construction cleanup of an entire house. Covers all rooms, staircases, bathrooms, kitchen, and outdoor areas. This is a large job that spans more than a day.',
            'price' => 60000,
            'estimated_hours' => 16,
            'requires_materials' => false,
        ],
        [
            'name' => 'Commercial / Office Space',
            'description' => 'Post-renovation cleanup of a commercial or office space. Covers all floors, walls, fixtures, windows, and workstations. This is a large job that spans more than a day.',
            'price' => 80000,
            'estimated_hours' => 20,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['laundry-ironing'] = [
        [
            'name' => 'Small load (1-2 baskets)',
            'description' => 'Wash, dry, and iron 1 to 2 baskets of clothes. All items should be sorted, washed, and neatly folded or hung. Expected to take about 2 hours.',
            'price' => 2500,
            'estimated_hours' => 2,
            'requires_materials' => false,
        ],
        [
            'name' => 'Medium load (3-4 baskets)',
            'description' => 'Wash, dry, and iron 3 to 4 baskets of clothes. All items neatly sorted, washed, and folded. Expected completion is around 3 hours.',
            'price' => 4250,
            'estimated_hours' => 3,
            'requires_materials' => false,
        ],
        [
            'name' => 'Large load (5+ baskets)',
            'description' => 'Wash, dry, and iron 5 or more baskets of clothes. All items neatly sorted, washed, and folded. This is a full job expected to take about 4 hours.',
            'price' => 6500,
            'estimated_hours' => 4,
            'requires_materials' => false,
        ],
        [
            'name' => 'Ironing only (per basket)',
            'description' => 'Iron one basket of already-washed clothes. All items should be neatly pressed and hung or folded. Expected to take about 1 hour.',
            'price' => 1500,
            'estimated_hours' => 1,
            'requires_materials' => false,
        ],
        [
            'name' => 'Beddings & Curtains',
            'description' => 'Wash, dry, and iron duvets, bedsheets, pillowcases, and curtains. Items should be returned clean, pressed, and ready to use. Expected to take about 3 hours.',
            'price' => 5000,
            'estimated_hours' => 3,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['dish-washing'] = [
        [
            'name' => 'Daily dishes (small family)',
            'description' => 'Wash, rinse, and rack all daily dishes, pots, and utensils for a small family. Kitchen sink and surrounding area should be left clean. Expected to take about 1 hour.',
            'price' => 1750,
            'estimated_hours' => 1,
            'requires_materials' => false,
        ],
        [
            'name' => 'Post-party cleanup',
            'description' => 'Wash all dishes, pots, trays, and utensils from an event or party. Includes wiping down counters and clearing the kitchen area. Expected to take about 2 and a half hours.',
            'price' => 4250,
            'estimated_hours' => 2.5,
            'requires_materials' => false,
        ],
        [
            'name' => 'Weekly kitchen reset',
            'description' => 'Full weekly kitchen clean including dishes, pots, surface wipe-down, and sink scrub. Kitchen should be left spotless and organised. Expected to take about 3 hours.',
            'price' => 6000,
            'estimated_hours' => 3,
            'requires_materials' => false,
        ],
    ];

    // -------------------------------------------------------------
    // CATERING, COOKING & BAKING
    // -------------------------------------------------------------
    $food_packages = [
        [
            'name' => 'Small (1-2 people, 3 days)',
            'description' => 'Prepare 9 portioned meals for 1 to 2 people covering 3 days. Meals should be cooked, packaged, and labelled clearly. Expected to take about 4 hours.',
            'price' => 10000,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
        [
            'name' => 'Medium (3-4 people, 5 days)',
            'description' => 'Prepare 20 portioned meals for 3 to 4 people covering 5 days. All meals cooked, packaged, and ready to refrigerate. Expected to take about 8 hours — a full day of cooking.',
            'price' => 21500,
            'estimated_hours' => 8,
            'requires_materials' => true,
        ],
        [
            'name' => 'Large (family of 5+, 7 days)',
            'description' => 'Prepare 35 or more portioned meals for a family of 5 or more covering a full week. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 42500,
            'estimated_hours' => 14,
            'requires_materials' => true,
        ],
        [
            'name' => 'Fitness / Diet Meal Prep (weekly)',
            'description' => 'Prepare a week of low-carb, high-protein portioned meals tailored to a fitness or diet plan. Meals should be labelled with contents. Expected to take about 6 hours.',
            'price' => 25000,
            'estimated_hours' => 6,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['meal-prep-service'] = $food_packages;
    $this->tierMap['private-chef-service'] = $food_packages;

    $this->tierMap['nigerian-soups-swallows'] = [
        [
            'name' => 'Single soup + swallow (for 4 persons)',
            'description' => 'Cook one pot of soup with a swallow option to serve 4 people. Soup should be well seasoned and portioned. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 8000,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
        [
            'name' => 'Two soups + assorted swallows (for 6-8)',
            'description' => 'Cook two different soups with assorted swallows to serve 6 to 8 people. Each soup should be well seasoned and portioned separately. Expected to take about 5 hours. This service will likely require extra materials from the market.',
            'price' => 16000,
            'estimated_hours' => 5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Large party pot (serves 20+)',
            'description' => 'Cook a large pot of soup with swallow to serve 20 or more people. Suitable for events and gatherings. Expected to take about 8 hours — a full day of cooking. This service will likely require extra materials from the market.',
            'price' => 37500,
            'estimated_hours' => 8,
            'requires_materials' => true,
        ],
        [
            'name' => 'Weekly soup subscription (2 soups)',
            'description' => 'Cook two fresh soups per week on an agreed schedule. Each session covers two pots, freshly made and portioned. Expected to take about 6 hours per session. This service will likely require extra materials from the market.',
            'price' => 28000,
            'estimated_hours' => 6,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['catering-services'] = [
        [
            'name' => 'Small event (20 guests)',
            'description' => 'Prepare and serve a full meal for up to 20 guests. Covers cooking, plating, and serving. Expected to take about 8 hours — a full day of work. This service will likely require extra materials from the market.',
            'price' => 50000,
            'estimated_hours' => 8,
            'requires_materials' => true,
        ],
        [
            'name' => 'Medium (50 guests)',
            'description' => 'Prepare and serve a full meal for up to 50 guests. Covers all cooking, setup, serving, and light clearing. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 125000,
            'estimated_hours' => 16,
            'requires_materials' => true,
        ],
        [
            'name' => 'Large (100+ guests)',
            'description' => 'Full catering service for 100 or more guests. Covers all cooking, presentation, serving, and post-event clearing. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 300000,
            'estimated_hours' => 30,
            'requires_materials' => true,
        ],
        [
            'name' => 'Corporate lunch (10-15 staff)',
            'description' => 'Prepare and deliver a plated or buffet-style lunch for 10 to 15 office staff. Food should be ready and presented on time. Expected to take about 5 hours. This service will likely require extra materials from the market.',
            'price' => 35000,
            'estimated_hours' => 5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['small-chops-finger-foods'] = [
        [
            'name' => 'Partner Combo (for 2)',
            'description' => 'A cosy selection for two. Puff‑puff, samosa, spring rolls, and peppered chicken wings. Nicely arranged in a small gift tray. Ideal for a romantic evening or anniversary.',
            'price' => 6000,
            'estimated_hours' => 1.5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Mini Starter Pack',
            'description' => 'Perfect for small home gatherings. Includes puff‑puff, samosa, spring rolls, and gizdodo. Serves 5‑8 guests. Freshly fried and packed in disposable trays.',
            'price' => 12000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
        [
            'name' => 'Classic Party Mix',
            'description' => 'Balanced selection for birthdays and casual celebrations. Puff‑puff, samosa, spring rolls, mosa, and peppered chicken. Serves 10‑20 guests. Neatly presented in foil containers.',
            'price' => 25000,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
        [
            'name' => 'Premium Cocktail Package',
            'description' => 'Elevated finger foods for weddings, receptions, and corporate events. Gizdodo, chicken wings, mini meat pies, samosa, spring rolls, and puff‑puff. Serves 30‑50 guests. Arranged in chafing dishes or premium party packs.',
            'price' => 50000,
            'estimated_hours' => 7,
            'requires_materials' => true,
        ],
        [
            'name' => 'Large Event Catering Pack',
            'description' => 'High‑volume small chops for large parties and ceremonies. Assorted premium items including peppered snail, chicken strips, mosa, spring rolls, samosa, and more. Serves 100+ guests. Includes bulk preparation and serving support.',
            'price' => 95000,
            'estimated_hours' => 14,
            'requires_materials' => true,
        ],
        [
            'name' => 'Custom Request (tell us your preference)',
            'description' => 'You specify the items and guest count. The artisan will contact you to confirm availability and pricing. Ideal for specific dietary needs or cultural favourites.',
            'price' => 10000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['shawarma-party-pack'] = [
        [
            'name' => 'Date Night Combo (2 rolls)',
            'description' => 'Two freshly made chicken or beef shawarma rolls with a side of spicy dip and a cold drink. Perfect for a movie night or cosy evening at home. Serves 2.',
            'price' => 5000,
            'estimated_hours' => 1,
            'requires_materials' => true,
        ],
        [
            'name' => 'Family Shawarma Pack',
            'description' => 'Freshly prepared chicken or beef shawarma rolls for a small family. Serves 4‑6 people. Wrapped in foil with classic cabbage, carrot, ketchup and mayo.',
            'price' => 10000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
        [
            'name' => 'Hangout Combo',
            'description' => 'Great for birthdays, movie nights, or casual gatherings. A mix of chicken and beef shawarma, some with sausage or cheese upgrade. Serves 10‑15 guests.',
            'price' => 23000,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
        [
            'name' => 'Office Lunch Package',
            'description' => 'Bulk shawarma preparation for office teams, meetings, and group lunches. Generously filled rolls with beef/chicken, neatly packed. Serves 20‑30 people.',
            'price' => 43500,
            'estimated_hours' => 5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Party Shawarma Tray',
            'description' => 'Large‑scale shawarma catering for weddings and big events. Jumbo‑sized rolls with mozzarella, beef/chicken, and assorted toppings. Serves 50‑80 guests. Branded wrapper optional.',
            'price' => 80000,
            'estimated_hours' => 8,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['cake-baking'] = [
        [
            'name' => 'Small (6-8 inch)',
            'description' => 'Bake and decorate a small 6 to 8 inch cake. Should be fully iced and ready for collection or delivery. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price' => 17500,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
        [
            'name' => 'Medium (10-12 inch)',
            'description' => 'Bake and decorate a medium 10 to 12 inch cake. Should be fully iced with agreed design and ready for collection or delivery. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price' => 37500,
            'estimated_hours' => 6,
            'requires_materials' => true,
        ],
        [
            'name' => 'Tiered wedding cake',
            'description' => 'Bake and fully decorate a multi-tiered wedding cake to agreed design and specifications. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 125000,
            'estimated_hours' => 20,
            'requires_materials' => true,
        ],
        [
            'name' => 'Cupcakes (per dozen)',
            'description' => 'Bake and decorate one dozen cupcakes with agreed flavour and topping style. Should be boxed and ready for collection. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 8000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
        [
            'name' => 'Birthday cake with decoration',
            'description' => 'Bake and fully decorate a custom themed birthday cake. Design should be agreed before baking begins. Expected to take about 5 hours. This service will likely require extra materials from the market.',
            'price' => 25000,
            'estimated_hours' => 5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['bread-pastry-baking'] = [
        [
            'name' => 'Fresh bread (6 loaves)',
            'description' => 'Bake 6 fresh loaves of bread from scratch. All loaves should be fully baked, cooled, and bagged. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 5000,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
        [
            'name' => 'Pastry assorted (2 dozen)',
            'description' => 'Bake 2 dozen assorted pastries including puff puff, chin-chin, or agreed items. Should be freshly baked and packaged. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price' => 7500,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
        [
            'name' => 'Bulk bread (20 loaves)',
            'description' => 'Bake 20 loaves of fresh bread in bulk. All loaves should be fully baked, cooled, and bagged for delivery or collection. Expected to take about 7 hours — a near full day of baking. This service will likely require extra materials from the market.',
            'price' => 15000,
            'estimated_hours' => 7,
            'requires_materials' => true,
        ],
        [
            'name' => 'Chin-chin / Snacks (bulk)',
            'description' => 'Prepare a 5kg pack of freshly made assorted snacks. All items should be fried, cooled, and packaged. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price' => 10000,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['drinks-cocktail-service'] = [
        [
            'name' => 'Small event (20 guests)',
            'description' => 'Prepare and serve drinks for up to 20 guests. Covers mixing, serving, and station setup. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 17500,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
        [
            'name' => 'Medium event (50 guests)',
            'description' => 'Prepare and serve drinks for up to 50 guests throughout the event. Covers all mixing, serving, and bar management. Expected to take about 5 hours. This service will likely require extra materials from the market.',
            'price' => 37500,
            'estimated_hours' => 5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Large event (100+ guests)',
            'description' => 'Full drinks and cocktail service for 100 or more guests. Covers setup, mixing, serving, and bar management for the duration of the event. Expected to take about 8 hours. This service will likely require extra materials from the market.',
            'price' => 72500,
            'estimated_hours' => 8,
            'requires_materials' => true,
        ],
        [
            'name' => 'Non-alcoholic mocktail bar (per event)',
            'description' => 'Set up and serve a non-alcoholic mocktail bar featuring fruit punches, zobo, chapman, and agreed drinks. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 20000,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
    ];

    // -------------------------------------------------------------
    // TUTORING & TRAINING
    // -------------------------------------------------------------
    $this->tierMap['home-tutoring'] = [
        [
            'name' => 'Per session (2 hrs)',
            'description' => 'A 2-hour tutoring session at the student\'s home covering agreed subjects. The tutor should arrive prepared with materials and a clear session plan.',
            'price' => 4500,
            'estimated_hours' => 2,
            'requires_materials' => false,
        ],
        [
            'name' => 'Weekly (5 sessions)',
            'description' => 'Five 2-hour tutoring sessions per week at the student\'s home. Each session should follow a consistent plan and track the student\'s progress.',
            'price' => 20000,
            'estimated_hours' => 10,
            'requires_materials' => false,
        ],
        [
            'name' => 'Monthly (20 sessions)',
            'description' => 'Twenty 2-hour tutoring sessions over a month. The tutor should maintain a progress record and communicate updates with the parent or guardian. This spans the full month.',
            'price' => 75000,
            'estimated_hours' => 40,
            'requires_materials' => false,
        ],
        [
            'name' => 'Group tutoring (up to 5 kids)',
            'description' => 'A 2-hour group tutoring session for up to 5 students at an agreed location. The tutor should manage the group effectively and ensure all students are engaged.',
            'price' => 8000,
            'estimated_hours' => 2,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['exam-prep'] = [
        [
            'name' => 'Intensive week (5 days)',
            'description' => 'Five days of intensive exam preparation sessions covering key topics and past questions. Each day should have a clear focus and revision target. Expected total of about 10 hours across the week.',
            'price' => 22500,
            'estimated_hours' => 10,
            'requires_materials' => false,
        ],
        [
            'name' => '2-week crash course',
            'description' => 'Two weeks of focused exam coaching covering all major topics with practice tests and feedback. Sessions should be structured and consistent. Expected total of about 20 hours across 2 weeks.',
            'price' => 41500,
            'estimated_hours' => 20,
            'requires_materials' => false,
        ],
        [
            'name' => 'Monthly coaching',
            'description' => 'A full month of exam coaching with regular sessions, progress tracking, and mock tests. The tutor should provide structured notes and feedback throughout. Expected total of about 40 hours across the month.',
            'price' => 75000,
            'estimated_hours' => 40,
            'requires_materials' => false,
        ],
        [
            'name' => 'IELTS / TOEFL prep (monthly)',
            'description' => 'Monthly preparation for IELTS or TOEFL exams covering all four skills — reading, writing, listening, and speaking. Sessions should include practice tests and feedback. Expected total of about 16 hours across the month.',
            'price' => 60000,
            'estimated_hours' => 16,
            'requires_materials' => false,
        ],
        [
            'name' => 'JAMB / WAEC intensive (2 weeks)',
            'description' => 'Two weeks of intensive JAMB or WAEC preparation covering core subjects with past questions and mock tests. Expected total of about 20 hours across 2 weeks.',
            'price' => 30000,
            'estimated_hours' => 20,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['music-lessons'] = [
        [
            'name' => 'Per session (1 hr)',
            'description' => 'A 1-hour music lesson at the student\'s home or agreed location. The instructor should come prepared with a lesson plan suited to the student\'s level.',
            'price' => 3500,
            'estimated_hours' => 1,
            'requires_materials' => false,
        ],
        [
            'name' => '4 sessions/month',
            'description' => 'Four 1-hour music lessons per month. Each session should build on the previous one and track the student\'s progress consistently.',
            'price' => 12500,
            'estimated_hours' => 4,
            'requires_materials' => false,
        ],
        [
            'name' => '8 sessions/month',
            'description' => 'Eight 1-hour music lessons per month — roughly two sessions per week. Sessions should follow a structured progression plan with regular feedback.',
            'price' => 22500,
            'estimated_hours' => 8,
            'requires_materials' => false,
        ],
        [
            'name' => 'Kids starter (4 sessions)',
            'description' => 'Four introductory music lessons for children covering basic notes, rhythm, and instrument handling. Sessions should be fun, patient, and age-appropriate.',
            'price' => 10000,
            'estimated_hours' => 4,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['language-lessons'] = [
        [
            'name' => 'Per session (1.5 hrs)',
            'description' => 'A 1.5-hour language lesson covering conversation, grammar, or agreed topics. The instructor should arrive with a clear session plan.',
            'price' => 3500,
            'estimated_hours' => 1.5,
            'requires_materials' => false,
        ],
        [
            'name' => 'Weekly (4 sessions)',
            'description' => 'Four 1.5-hour language lessons per week. Each session should build on vocabulary, grammar, and conversation skills progressively.',
            'price' => 13000,
            'estimated_hours' => 6,
            'requires_materials' => false,
        ],
        [
            'name' => 'Monthly (16 sessions)',
            'description' => 'Sixteen 1.5-hour language lessons over a month. The instructor should maintain a progress tracker and adjust sessions based on the learner\'s development.',
            'price' => 50000,
            'estimated_hours' => 24,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['computer-training'] = [
        [
            'name' => 'Per session (2 hrs)',
            'description' => 'A 2-hour computer training session at the learner\'s location covering agreed topics. The trainer should bring a structured lesson plan.',
            'price' => 4000,
            'estimated_hours' => 2,
            'requires_materials' => false,
        ],
        [
            'name' => 'Weekly (3 sessions)',
            'description' => 'Three 2-hour computer training sessions per week. Each session should build on the previous and cover practical hands-on tasks.',
            'price' => 11000,
            'estimated_hours' => 6,
            'requires_materials' => false,
        ],
        [
            'name' => 'Monthly (12 sessions)',
            'description' => 'Twelve 2-hour computer training sessions over a month. The trainer should track progress and adjust content to match the learner\'s pace.',
            'price' => 40000,
            'estimated_hours' => 24,
            'requires_materials' => false,
        ],
        [
            'name' => 'Microsoft Office training (4 sessions)',
            'description' => 'Four focused sessions covering Microsoft Word, Excel, and PowerPoint. Each session should include practical exercises the learner can apply immediately.',
            'price' => 15000,
            'estimated_hours' => 8,
            'requires_materials' => false,
        ],
        [
            'name' => 'Graphic design intro (monthly)',
            'description' => 'Monthly introductory graphic design training covering tools like Canva or Adobe. Sessions should be hands-on with real design tasks and feedback. Expected total of about 20 hours across the month.',
            'price' => 35000,
            'estimated_hours' => 20,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['web-design'] = [
        [
            'name' => 'Per session (2 hrs)',
            'description' => 'One‑on‑one training in web basics, HTML, or WordPress. You choose the topic.',
            'price' => 4000,
            'estimated_hours' => 2,
            'requires_materials' => false,
        ],
        [
            'name' => 'Weekly (3 sessions)',
            'description' => 'Three sessions covering foundational web skills or WordPress setup.',
            'price' => 11000,
            'estimated_hours' => 6,
            'requires_materials' => false,
        ],
        [
            'name' => 'Beginner Starter (4 sessions)',
            'description' => 'Learn how to create a simple website using WordPress or a drag‑and‑drop builder. Covers domain setup, choosing a template, adding pages, and publishing. Ideal for artisans and small business owners who want an online presence without coding.',
            'price' => 16000,
            'estimated_hours' => 8,
            'requires_materials' => false,
        ],
        [
            'name' => 'Business Builder (8 sessions)',
            'description' => 'Build a full multi‑page website with contact forms, image galleries, SEO basics, and social media integration. Suitable for entrepreneurs launching a professional brand online. Includes one month of post‑training support via WhatsApp.',
            'price' => 35000,
            'estimated_hours' => 16,
            'requires_materials' => false,
        ],
        [
            'name' => 'Online Shop Masterclass (12 sessions)',
            'description' => 'Complete e‑commerce training: set up an online store with product listings, payment gateway integration (Paystack/Flutterwave), order management, and basic digital marketing. Graduate with a working online shop ready to sell.',
            'price' => 60000,
            'estimated_hours' => 24,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['fitness-training'] = [
        [
            'name' => 'Per session (1 hr)',
            'description' => 'A 1-hour personal training session at the client\'s home or agreed outdoor space. The trainer should arrive with a session plan suited to the client\'s fitness level.',
            'price' => 3250,
            'estimated_hours' => 1,
            'requires_materials' => false,
        ],
        [
            'name' => 'Weekly (3 sessions)',
            'description' => 'Three 1-hour training sessions per week. Each session should follow a progressive workout plan and track the client\'s physical improvements.',
            'price' => 8500,
            'estimated_hours' => 3,
            'requires_materials' => false,
        ],
        [
            'name' => 'Monthly (12 sessions)',
            'description' => 'Twelve 1-hour personal training sessions over a month. The trainer should maintain a fitness progress log and adjust intensity regularly.',
            'price' => 30000,
            'estimated_hours' => 12,
            'requires_materials' => false,
        ],
        [
            'name' => 'Yoga / Pilates per session',
            'description' => 'A 1-hour yoga or pilates session at the client\'s home or agreed space. The instructor should guide the client through a structured flow suited to their level.',
            'price' => 4000,
            'estimated_hours' => 1,
            'requires_materials' => false,
        ],
        [
            'name' => 'Weight loss programme (monthly)',
            'description' => 'A monthly weight loss programme combining regular training sessions with meal and lifestyle guidance. Sessions should be progressive and results-focused. Expected total of about 16 hours across the month.',
            'price' => 45000,
            'estimated_hours' => 16,
            'requires_materials' => false,
        ],
    ];

    // -------------------------------------------------------------
    // CAREGIVING
    // -------------------------------------------------------------
    $this->tierMap['babysitting'] = [
        [
            'name' => 'Half day (4 hrs)',
            'description' => 'Care for a child or children for 4 hours. Covers feeding, play, safety supervision, and light tidying. The sitter should be attentive and responsible throughout.',
            'price' => 5500,
            'estimated_hours' => 4,
            'requires_materials' => false,
        ],
        [
            'name' => 'Full day (8 hrs)',
            'description' => 'Full day care for a child or children covering feeding, activities, nap time, and safety supervision for 8 hours. The sitter should follow any instructions left by the parent.',
            'price' => 10500,
            'estimated_hours' => 8,
            'requires_materials' => false,
        ],
        [
            'name' => 'Overnight (12 hrs)',
            'description' => 'Overnight care for a child or children for up to 12 hours. Covers bedtime routines, safety supervision through the night, and morning care. The sitter should be reliable and calm.',
            'price' => 15000,
            'estimated_hours' => 12,
            'requires_materials' => false,
        ],
        [
            'name' => 'Weekend (2 days, daytime only)',
            'description' => 'Daytime care for a child or children across a full weekend — two days of about 8 hours each. Covers feeding, play, and supervision. This spans more than a day.',
            'price' => 18000,
            'estimated_hours' => 16,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['nanny-service'] = [
        [
            'name' => 'Daily (8 hrs)',
            'description' => 'A full 8-hour nanny shift covering feeding, play, learning activities, and child supervision. The nanny should follow the household\'s routine and report to the parent at end of day.',
            'price' => 11000,
            'estimated_hours' => 8,
            'requires_materials' => false,
        ],
        [
            'name' => 'Weekly (5 days)',
            'description' => 'Five days of nanny service per week — Monday to Friday. Covers daily feeding, activities, supervision, and light childcare tasks. This spans the full working week.',
            'price' => 47500,
            'estimated_hours' => 40,
            'requires_materials' => false,
        ],
        [
            'name' => 'Monthly (live-out)',
            'description' => 'Full-time live-out nanny service for a month. The nanny arrives daily, manages the child\'s routine, and leaves after the agreed shift. Covers all childcare duties throughout the month.',
            'price' => 165000,
            'estimated_hours' => 160,
            'requires_materials' => false,
        ],
        [
            'name' => 'Monthly (live-in)',
            'description' => 'Full-time live-in nanny for a month. The nanny resides in the home and provides round-the-clock childcare support as agreed. Accommodation should be provided by the household.',
            'price' => 120000,
            'estimated_hours' => 200,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['elderly-care'] = [
        [
            'name' => 'Half day (4 hrs)',
            'description' => 'Care for an elderly person for 4 hours. Covers companionship, meal assistance, medication reminders, and mobility support as needed.',
            'price' => 7000,
            'estimated_hours' => 4,
            'requires_materials' => false,
        ],
        [
            'name' => 'Full day (8 hrs)',
            'description' => 'Full day elderly care for 8 hours. Covers meals, medication monitoring, personal hygiene assistance, and companionship. The caregiver should be patient and attentive throughout.',
            'price' => 13000,
            'estimated_hours' => 8,
            'requires_materials' => false,
        ],
        [
            'name' => 'Overnight (12 hrs)',
            'description' => 'Overnight care for an elderly person for up to 12 hours. Covers evening routines, safety monitoring through the night, and morning assistance. The caregiver should be calm and reliable.',
            'price' => 19000,
            'estimated_hours' => 12,
            'requires_materials' => false,
        ],
        [
            'name' => 'Monthly live-in care',
            'description' => 'Full-time live-in elderly care for a month. The caregiver resides in the home and provides daily assistance with meals, medication, hygiene, and companionship. Accommodation should be provided by the household.',
            'price' => 150000,
            'estimated_hours' => 200,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['home-assistance-casual'] = [
        [
            'name' => 'Half day (4 hrs)',
            'description' => 'General home assistance for 4 hours. Covers light cleaning, errands, and any agreed household tasks. The assistant should be proactive and follow instructions clearly.',
            'price' => 5000,
            'estimated_hours' => 4,
            'requires_materials' => false,
        ],
        [
            'name' => 'Full day (8 hrs)',
            'description' => 'Full day of general home assistance for 8 hours. Covers a range of household tasks as agreed including cleaning, organising, and running errands.',
            'price' => 8500,
            'estimated_hours' => 8,
            'requires_materials' => false,
        ],
    ];

    // -------------------------------------------------------------
    // PLUMBING & WATER
    // -------------------------------------------------------------
    $this->tierMap['leak-repair'] = [
        [
            'name' => 'Simple leak (accessible)',
            'description' => 'Identify and fix a simple, accessible pipe or fitting leak. The plumber should inspect, repair, and test the fix before leaving. Expected to take about 1 and a half hours. This service will likely require extra materials from the market.',
            'price' => 4500,
            'estimated_hours' => 1.5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Complex leak (wall/floor)',
            'description' => 'Trace and repair a leak concealed within a wall or floor. Involves opening up the affected area, fixing the pipe, and patching back. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 12500,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['burst-pipe-repair'] = [
        [
            'name' => 'Minor burst (PVC)',
            'description' => 'Cut out and replace a burst PVC pipe section. The plumber should test water flow after repair to confirm the fix is complete. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 9000,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
        [
            'name' => 'Major burst (galvanised/copper)',
            'description' => 'Repair or replace a major burst in a galvanised or copper pipe. Involves cutting, fitting, and sealing. Expected to take about 5 hours. This service will likely require extra materials from the market.',
            'price' => 21500,
            'estimated_hours' => 5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['toilet-repair-installation'] = [
        [
            'name' => 'Repair (flush / fill valve)',
            'description' => 'Diagnose and repair a faulty flush or fill valve in the toilet cistern. The toilet should flush correctly before the job is considered complete. Expected to take about 1 and a half hours. This service will likely require extra materials from the market.',
            'price' => 5500,
            'estimated_hours' => 1.5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Installation (new WC)',
            'description' => 'Install a new water closet including fitting, sealing, and connecting to the water supply. The toilet should be fully functional and leak-free before leaving. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 13500,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
        [
            'name' => 'Cistern replacement',
            'description' => 'Remove the old cistern and install a new one including all internal fittings and connections. Should be tested and confirmed leak-free. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 9000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['sink-tap-installation'] = [
        [
            'name' => 'Tap replacement',
            'description' => 'Remove the old tap and fit a new one with proper sealing. Water flow should be tested and confirmed before leaving. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price' => 3000,
            'estimated_hours' => 1,
            'requires_materials' => true,
        ],
        [
            'name' => 'New sink + tap installation',
            'description' => 'Install a new sink and tap including plumbing connections, sealing, and waste fitting. Everything should be fully functional and watertight before leaving. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 10000,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
        [
            'name' => 'Kitchen mixer tap installation',
            'description' => 'Install a kitchen mixer tap including connecting hot and cold supply lines and sealing. Should be tested for leaks before leaving. Expected to take about 1 and a half hours. This service will likely require extra materials from the market.',
            'price' => 7000,
            'estimated_hours' => 1.5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['shower-installation'] = [
        [
            'name' => 'Shower head replacement',
            'description' => 'Remove the old shower head and fit a new one. Water pressure should be checked and confirmed before leaving. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price' => 3000,
            'estimated_hours' => 1,
            'requires_materials' => true,
        ],
        [
            'name' => 'Full shower system',
            'description' => 'Install a complete shower system including valves, shower head, piping, and fittings. Should be fully functional and tested before leaving. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price' => 15000,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
        [
            'name' => 'Shower enclosure installation',
            'description' => 'Install a full shower enclosure including glass panels, tray, frame, and door fittings. Should be watertight and properly sealed. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price' => 25000,
            'estimated_hours' => 6,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['water-heater-installation'] = [
        [
            'name' => 'Instant heater (single point)',
            'description' => 'Install a single-point instant water heater including electrical and plumbing connections. Should be tested and confirmed safe before leaving. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 16500,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
        [
            'name' => 'Storage heater (multi-point)',
            'description' => 'Install a multi-point storage water heater with full plumbing and electrical connections. Should supply hot water to all intended outlets before job is complete. Expected to take about 5 hours. This service will likely require extra materials from the market.',
            'price' => 27500,
            'estimated_hours' => 5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['borehole-repair'] = [
        [
            'name' => 'Minor repair (switch / capacitor)',
            'description' => 'Diagnose and replace a faulty switch, capacitor, or minor borehole component. Water supply should be restored and tested before leaving. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 17500,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
        [
            'name' => 'Major repair (pump replacement)',
            'description' => 'Pull out and replace the submersible pump in a borehole. Includes reinstallation, wiring, and water flow testing. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price' => 70000,
            'estimated_hours' => 6,
            'requires_materials' => true,
        ],
        [
            'name' => 'Control panel / pressure switch repair',
            'description' => 'Diagnose and repair the borehole control panel or pressure switch. System should be tested and running correctly before leaving. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 12000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['water-tank-installation'] = [
        [
            'name' => 'Small tank (500L)',
            'description' => 'Install a 500-litre water tank on a stand including connecting inlet, outlet, and overflow pipes. Should be secure and watertight before leaving. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price' => 22500,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
        [
            'name' => 'Large tank (1500L+)',
            'description' => 'Install a 1,500-litre or larger water tank on a stand with full pipe connections. Should be securely positioned and tested before leaving. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price' => 45000,
            'estimated_hours' => 6,
            'requires_materials' => true,
        ],
        [
            'name' => 'Underground tank installation',
            'description' => 'Excavate and install an underground water storage tank including inlet, outlet, and overflow connections. This is a large job expected to take about 10 hours. This service will likely require extra materials from the market.',
            'price' => 80000,
            'estimated_hours' => 10,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['pipe-replacement'] = [
        [
            'name' => 'Single pipe run',
            'description' => 'Replace a single pipe run from one point to another. New pipe should be fitted, secured, and tested for leaks before leaving. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 9000,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
        [
            'name' => 'Whole house repipe',
            'description' => 'Replace all water supply pipes throughout the entire house. This is a large job that spans more than a day. All new pipes should be tested and confirmed leak-free before completion. This service will likely require extra materials from the market.',
            'price' => 90000,
            'estimated_hours' => 16,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['water-pump-booster-installation'] = [
        [
            'name' => 'Basic booster pump install',
            'description' => 'Install a water pressure booster pump including piping connections and electrical wiring. Water pressure should be tested and confirmed before leaving. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 17500,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
        [
            'name' => 'Solar pump system setup',
            'description' => 'Install a solar-powered water pump system including panels, controller, and piping. System should be fully operational and tested before leaving. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price' => 60000,
            'estimated_hours' => 6,
            'requires_materials' => true,
        ],
    ];

    // -------------------------------------------------------------
    // ELECTRICAL
    // -------------------------------------------------------------
    $this->tierMap['house-wiring'] = [
        [
            'name' => '1-2 Bedroom flat',
            'description' => 'Complete electrical wiring of a 1 to 2-bedroom flat including all outlets, switches, and distribution board connections. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 175000,
            'estimated_hours' => 40,
            'requires_materials' => true,
        ],
        [
            'name' => '3-4 Bedroom flat',
            'description' => 'Complete electrical wiring of a 3 to 4-bedroom flat including all circuits, outlets, and DB connections. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 300000,
            'estimated_hours' => 60,
            'requires_materials' => true,
        ],
        [
            'name' => 'Duplex / full house',
            'description' => 'Full electrical wiring of a duplex or complete house covering all floors, rooms, circuits, and DB installation. This is a very large job that spans several days. This service will likely require extra materials from the market.',
            'price' => 525000,
            'estimated_hours' => 100,
            'requires_materials' => true,
        ],
        [
            'name' => 'Shop / office rewiring',
            'description' => 'Rewire a shop or office space including all power points, lighting circuits, and distribution board. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 120000,
            'estimated_hours' => 24,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['fault-detection-repair'] = [
        [
            'name' => 'Diagnosis only',
            'description' => 'Inspect and identify the source of an electrical fault in the home or office. A clear report of findings should be provided to the customer before leaving. Expected to take about 1 hour.',
            'price' => 5000,
            'estimated_hours' => 1,
            'requires_materials' => false,
        ],
        [
            'name' => 'Diagnosis + minor repair',
            'description' => 'Identify and fix a minor electrical fault such as a tripped breaker, faulty socket, or loose connection. The fault should be fully resolved and tested before leaving. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 11000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
        [
            'name' => 'Tripping breaker diagnosis + fix',
            'description' => 'Diagnose why a circuit breaker keeps tripping and carry out the necessary fix. The circuit should be stable and fully tested before the job is complete. Expected to take about 1 and a half hours. This service will likely require extra materials from the market.',
            'price' => 8000,
            'estimated_hours' => 1.5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['socket-switch-installation'] = [
        [
            'name' => '1-2 points',
            'description' => 'Install 1 to 2 new socket or switch points including wiring and wall mounting. All points should be tested and confirmed working before leaving. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price' => 4000,
            'estimated_hours' => 1,
            'requires_materials' => true,
        ],
        [
            'name' => '5 points',
            'description' => 'Install 5 new socket or switch points with full wiring and wall mounting. All points should be tested before leaving. Expected to take about 2 and a half hours. This service will likely require extra materials from the market.',
            'price' => 10000,
            'estimated_hours' => 2.5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Extension / surge protector wiring',
            'description' => 'Wire and install a dedicated extension outlet or surge protector point. Should be properly earthed and tested before leaving. Expected to take about 1 and a half hours. This service will likely require extra materials from the market.',
            'price' => 6000,
            'estimated_hours' => 1.5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['lighting-installation'] = [
        [
            'name' => 'Single fixture',
            'description' => 'Install a single light fixture including wiring and fitting. The light should be working correctly before leaving. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price' => 4000,
            'estimated_hours' => 1,
            'requires_materials' => true,
        ],
        [
            'name' => 'Multiple (5+ lights)',
            'description' => 'Install 5 or more light fixtures throughout a space. All lights should be wired, fitted, and confirmed working before leaving. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price' => 15000,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
        [
            'name' => 'LED strip / ambient lighting setup',
            'description' => 'Install LED strip or ambient lighting across agreed areas including wiring and controller setup. Lights should be tested and adjusted to the customer\'s preference before leaving. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 12000,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
        [
            'name' => 'Floodlight / security light installation',
            'description' => 'Install a floodlight or security light with proper wiring and positioning. Light should be tested and angled correctly before leaving. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 8000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['generator-servicing-installation'] = [
        [
            'name' => 'Servicing (small gen)',
            'description' => 'Service a small generator including oil change, air filter check, spark plug inspection, and general tune-up. Generator should be running smoothly before leaving. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 9000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
        [
            'name' => 'Installation (new gen)',
            'description' => 'Install a new generator including positioning, earthing, outlet connections, and startup test. Generator should be fully operational before leaving. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price' => 27500,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
        [
            'name' => 'AVR / voltage regulator installation',
            'description' => 'Install an automatic voltage regulator for a generator including wiring and output testing. Voltage should be stable and within range before leaving. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 12000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['generator-repair-overhaul'] = [
        [
            'name' => 'Minor repair (coil/carburetor)',
            'description' => 'Diagnose and repair a minor generator fault such as a faulty coil, carburetor, or ignition issue. Generator should start and run correctly before leaving. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 12500,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
        [
            'name' => 'Major overhaul (engine/alternator)',
            'description' => 'Carry out a full generator overhaul covering engine, alternator, and all major components. Generator should be fully restored and tested before leaving. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price' => 37500,
            'estimated_hours' => 6,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['inverter-installation'] = [
        [
            'name' => '1-2 kVA system',
            'description' => 'Install a 1 to 2 kVA inverter system including battery connections, wiring, and output testing. System should be powering agreed appliances correctly before leaving. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price' => 35000,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
        [
            'name' => '3.5-5 kVA system',
            'description' => 'Install a 3.5 to 5 kVA inverter system with full battery bank, wiring, and distribution connections. System should be fully operational and tested before leaving. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price' => 60000,
            'estimated_hours' => 6,
            'requires_materials' => true,
        ],
        [
            'name' => 'Battery bank addition / expansion',
            'description' => 'Add or expand the battery bank connected to an existing inverter system. New batteries should be correctly wired, balanced, and tested before leaving. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 20000,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['solar-panel-installation'] = [
        [
            'name' => 'Small (1-2 panels)',
            'description' => 'Install 1 to 2 solar panels including mounting, wiring, and charge controller connection. System should be generating and confirmed working before leaving. Expected to take about 8 hours — a full day of work. This service will likely require extra materials from the market.',
            'price' => 70000,
            'estimated_hours' => 8,
            'requires_materials' => true,
        ],
        [
            'name' => 'Medium (4-6 panels)',
            'description' => 'Install 4 to 6 solar panels with full mounting, cabling, charge controller, and inverter connection. System should be fully tested before leaving. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 175000,
            'estimated_hours' => 16,
            'requires_materials' => true,
        ],
        [
            'name' => 'Large (10+ panels)',
            'description' => 'Install 10 or more solar panels with complete mounting, cabling, and system integration. This is a very large job that spans several days. This service will likely require extra materials from the market.',
            'price' => 400000,
            'estimated_hours' => 32,
            'requires_materials' => true,
        ],
        [
            'name' => 'Hybrid solar + inverter system setup',
            'description' => 'Install a complete hybrid solar and inverter system including panels, batteries, inverter, and full wiring. System should be operational and powering the home before the job is complete. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 250000,
            'estimated_hours' => 24,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['electrical-maintenance'] = [
        [
            'name' => 'Routine check',
            'description' => 'Inspect all visible wiring, sockets, switches, and the distribution board for faults or safety issues. A summary of findings should be shared with the customer. Expected to take about 2 hours.',
            'price' => 9000,
            'estimated_hours' => 2,
            'requires_materials' => false,
        ],
        [
            'name' => 'Full inspection & minor fixes',
            'description' => 'Comprehensive electrical inspection of the entire property with minor repairs carried out on the spot. All issues found should be clearly communicated to the customer. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price' => 22500,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
    ];

    // -------------------------------------------------------------
    // HOME & KITCHEN APPLIANCES
    // -------------------------------------------------------------
    $this->tierMap['ac-installation'] = [
        [
            'name' => 'Split unit (1 HP)',
            'description' => 'Install a 1 HP split air conditioner including mounting indoor and outdoor units, piping, and electrical connection. AC should be cooling correctly before leaving. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price' => 22500,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
        [
            'name' => 'Split unit (2 HP)',
            'description' => 'Install a 2 HP split air conditioner including full unit mounting, copper piping, and electrical wiring. AC should be tested and cooling before leaving. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price' => 27500,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
        [
            'name' => 'Multiple units (3+)',
            'description' => 'Install 3 or more split AC units throughout a building including all piping, mounting, and electrical connections. All units should be tested before leaving. Expected to take about 8 hours — a full day of work. This service will likely require extra materials from the market.',
            'price' => 67500,
            'estimated_hours' => 8,
            'requires_materials' => true,
        ],
        [
            'name' => 'Cassette / ceiling AC installation',
            'description' => 'Install a cassette or ceiling-type air conditioner including ceiling fitting, piping, drainage, and electrical connection. Unit should be cooling and draining correctly before leaving. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price' => 40000,
            'estimated_hours' => 6,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['ac-servicing-gas-refill'] = [
        [
            'name' => 'Servicing only',
            'description' => 'Clean the AC filters, wash the indoor and outdoor units, and check system performance. AC should be running efficiently before leaving. Expected to take about 2 hours.',
            'price' => 9000,
            'estimated_hours' => 2,
            'requires_materials' => false,
        ],
        [
            'name' => 'Servicing + gas refill',
            'description' => 'Full AC service including cleaning, washing both units, and topping up refrigerant gas. Cooling performance should be confirmed before leaving. Expected to take about 2 and a half hours. This service will likely require extra materials from the market.',
            'price' => 17500,
            'estimated_hours' => 2.5,
            'requires_materials' => true,
        ],
        [
            'name' => 'AC deep wash (indoor + outdoor units)',
            'description' => 'Deep wash of both the indoor and outdoor AC units using appropriate cleaning agents. Units should be clean and running well before leaving. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 15000,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['fridge-freezer-repair'] = [
        [
            'name' => 'Diagnosis + minor fix',
            'description' => 'Inspect the fridge or freezer, identify the fault, and carry out a minor repair. The unit should be running and cooling correctly before leaving. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 9000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
        [
            'name' => 'Compressor / gas refill',
            'description' => 'Replace or repair the compressor or refill the refrigerant gas. The unit should be cooling to the correct temperature before leaving. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 22500,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
        [
            'name' => 'Complete overhaul',
            'description' => 'Full overhaul of a fridge or freezer covering all major components. The unit should be fully restored and running correctly before leaving. Expected to take about 5 hours. This service will likely require extra materials from the market.',
            'price' => 40000,
            'estimated_hours' => 5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['washing-machine-repair'] = [
        [
            'name' => 'Diagnosis + minor fix',
            'description' => 'Inspect the washing machine, identify the fault, and carry out a minor repair. Machine should complete a full cycle correctly before leaving. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 9000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
        [
            'name' => 'Motor / major repair',
            'description' => 'Replace or repair the motor or another major component of the washing machine. Machine should be running and completing cycles correctly before leaving. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 22500,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
        [
            'name' => 'Drum bearing replacement',
            'description' => 'Disassemble the washing machine and replace the drum bearing. Machine should be quiet and running smoothly through a full cycle before leaving. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 18000,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['microwave-repair'] = [
        [
            'name' => 'Diagnosis + minor fix',
            'description' => 'Inspect the microwave, identify the fault, and carry out a minor repair. Microwave should be heating correctly before leaving. Expected to take about 1 and a half hours. This service will likely require extra materials from the market.',
            'price' => 5000,
            'estimated_hours' => 1.5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Magnetron replacement',
            'description' => 'Replace the magnetron in the microwave. Unit should be heating food evenly and correctly before leaving. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 12000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['fan-repair'] = [
        [
            'name' => 'Ceiling fan repair',
            'description' => 'Diagnose and repair a faulty ceiling fan including motor, blade, or wiring issues. Fan should be spinning correctly and quietly before leaving. Expected to take about 1 and a half hours. This service will likely require extra materials from the market.',
            'price' => 4000,
            'estimated_hours' => 1.5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Standing / table fan',
            'description' => 'Diagnose and repair a standing or table fan. Fan should be running on all speeds correctly before leaving. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price' => 3000,
            'estimated_hours' => 1,
            'requires_materials' => true,
        ],
        [
            'name' => 'Ceiling fan installation (new)',
            'description' => 'Install a new ceiling fan including wiring, bracket fitting, and blade attachment. Fan should be running and balanced correctly before leaving. Expected to take about 1 and a half hours. This service will likely require extra materials from the market.',
            'price' => 6000,
            'estimated_hours' => 1.5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['tv-repair'] = [
        [
            'name' => 'Diagnosis + minor fix',
            'description' => 'Inspect the TV, identify the fault, and carry out a minor repair. TV should be displaying correctly before leaving. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 9000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
        [
            'name' => 'Screen / mainboard repair',
            'description' => 'Repair or replace the TV screen or mainboard. TV should be displaying a clear picture before leaving. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price' => 27500,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
        [
            'name' => 'HDMI / port repair',
            'description' => 'Repair or replace a faulty HDMI or input port on the TV. Port should be functioning correctly and tested with a device before leaving. Expected to take about 1 and a half hours. This service will likely require extra materials from the market.',
            'price' => 8000,
            'estimated_hours' => 1.5,
            'requires_materials' => true,
        ],
    ];

    // -------------------------------------------------------------
    // CARPENTRY & FURNITURE
    // -------------------------------------------------------------
    $this->tierMap['furniture-making'] = [
        [
            'name' => 'Simple chair / stool',
            'description' => 'Design, cut, and assemble a simple wooden chair or stool to agreed specifications. Should be sanded, finished, and sturdy before delivery. Expected to take about 8 hours — a full day of work. This service will likely require extra materials from the market.',
            'price' => 17500,
            'estimated_hours' => 8,
            'requires_materials' => true,
        ],
        [
            'name' => 'Bed frame (standard)',
            'description' => 'Build a standard wooden bed frame to agreed size and design. Should be fully assembled, sanded, and finished before delivery. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 70000,
            'estimated_hours' => 24,
            'requires_materials' => true,
        ],
        [
            'name' => 'Wardrobe (custom)',
            'description' => 'Build a custom wardrobe to agreed dimensions and finish. Includes all compartments, rails, and doors. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 140000,
            'estimated_hours' => 48,
            'requires_materials' => true,
        ],
        [
            'name' => 'TV console / entertainment unit',
            'description' => 'Build a custom TV console or entertainment unit to agreed design. Should be fully assembled and finished before delivery. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 55000,
            'estimated_hours' => 16,
            'requires_materials' => true,
        ],
        [
            'name' => 'Study desk',
            'description' => 'Build a study or work desk to agreed size and finish. Should be sturdy, sanded, and ready to use before delivery. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 35000,
            'estimated_hours' => 12,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['furniture-repair'] = [
        [
            'name' => 'Minor fix (loose joint)',
            'description' => 'Tighten, reinforce, or reglue a loose furniture joint. The piece should be sturdy and stable before the job is complete. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 5000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
        [
            'name' => 'Major repair (broken leg)',
            'description' => 'Replace or repair a broken leg or major structural part of a furniture piece. Should be stable and match the existing finish as closely as possible. Expected to take about 5 hours. This service will likely require extra materials from the market.',
            'price' => 16500,
            'estimated_hours' => 5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['sofa-upholstery-repair'] = [
        [
            'name' => 'Re-stuff cushion',
            'description' => 'Remove old foam from sofa cushions and replace with new foam filling. Cushions should be firm, even, and properly covered before leaving. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 9000,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
        [
            'name' => 'Full re-upholstery (standard sofa)',
            'description' => 'Strip and fully re-upholster a standard sofa with agreed fabric or leather. Should be neatly finished with no loose edges before leaving. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 40000,
            'estimated_hours' => 12,
            'requires_materials' => true,
        ],
        [
            'name' => 'Leather / fabric repair',
            'description' => 'Repair a torn or damaged section of leather or fabric on a sofa or chair. The repair should be as seamless as possible and blend with the existing finish. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price' => 13500,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
        [
            'name' => 'Ottoman / chair re-upholstery',
            'description' => 'Strip and re-upholster an ottoman or accent chair with agreed fabric. Should be neatly finished and firm before leaving. Expected to take about 5 hours. This service will likely require extra materials from the market.',
            'price' => 15000,
            'estimated_hours' => 5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['wardrobe-installation'] = [
        [
            'name' => 'Standard (flat pack)',
            'description' => 'Assemble and install a flat-pack wardrobe from the box. Should be fully built, level, and stable before leaving. Expected to take about 4 hours.',
            'price' => 16500,
            'estimated_hours' => 4,
            'requires_materials' => false,
        ],
        [
            'name' => 'Custom built-in',
            'description' => 'Build and install a custom built-in wardrobe fitted to the room\'s walls. Should be fully finished, doors aligned, and shelves secured before leaving. Expected to take about 8 hours — a full day of work. This service will likely require extra materials from the market.',
            'price' => 45000,
            'estimated_hours' => 8,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['kitchen-cabinet-installation'] = [
        [
            'name' => 'Small kitchen',
            'description' => 'Install kitchen cabinets in a small kitchen including wall and base units. All cabinets should be level, secure, and doors properly aligned before leaving. Expected to take about 12 hours — this is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 47500,
            'estimated_hours' => 12,
            'requires_materials' => true,
        ],
        [
            'name' => 'Full kitchen',
            'description' => 'Install a full set of kitchen cabinets covering all wall and base units in the kitchen. Should be level, secure, and fully aligned before leaving. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 95000,
            'estimated_hours' => 24,
            'requires_materials' => true,
        ],
        [
            'name' => 'Kitchen countertop fitting only',
            'description' => 'Cut and fit a kitchen countertop onto existing base cabinets. Should be level, sealed at edges, and secure before leaving. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price' => 25000,
            'estimated_hours' => 6,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['bed-frame-making'] = [
        [
            'name' => 'Single size',
            'description' => 'Build a single-size wooden bed frame to agreed design. Should be fully assembled, sanded, and ready for a mattress before delivery. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 35000,
            'estimated_hours' => 12,
            'requires_materials' => true,
        ],
        [
            'name' => 'Double / Queen',
            'description' => 'Build a double or queen-size wooden bed frame to agreed design and finish. Should be fully assembled and sturdy before delivery. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 57500,
            'estimated_hours' => 18,
            'requires_materials' => true,
        ],
        [
            'name' => 'King size',
            'description' => 'Build a king-size wooden bed frame to agreed design and finish. Should be fully assembled, sanded, and sturdy before delivery. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 80000,
            'estimated_hours' => 24,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['door-installation'] = [
        [
            'name' => 'Single door',
            'description' => 'Hang and fit a single door including hinges, frame adjustment, and handle. Door should open, close, and lock correctly before leaving. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 13500,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
        [
            'name' => 'Double doors',
            'description' => 'Hang and fit a pair of double doors including hinges, frame adjustment, and handles. Both doors should open, close, and align correctly before leaving. Expected to take about 5 hours. This service will likely require extra materials from the market.',
            'price' => 22500,
            'estimated_hours' => 5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Sliding door installation',
            'description' => 'Install a sliding door system including track, rollers, and door panel. Door should slide smoothly and lock correctly before leaving. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price' => 30000,
            'estimated_hours' => 6,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['lock-installation'] = [
        [
            'name' => 'Standard lock',
            'description' => 'Install a standard door lock including fitting and key testing. Lock should engage and disengage smoothly before leaving. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price' => 3000,
            'estimated_hours' => 1,
            'requires_materials' => true,
        ],
        [
            'name' => 'Mortise / security lock',
            'description' => 'Install a mortise or high-security lock including chiselling the recess and fitting all components. Lock should be fully functional and tested before leaving. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 7000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
        [
            'name' => 'Digital / smart lock installation',
            'description' => 'Install a digital or smart lock including fitting, pairing, and code setup. Lock should be fully programmed and working correctly before leaving. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 15000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['curtain-blind-installation'] = [
        [
            'name' => '1-2 windows',
            'description' => 'Fit curtain rods or blind brackets and hang curtains or blinds on 1 to 2 windows. Should be level, secure, and hanging correctly before leaving. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 5500,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
        [
            'name' => 'Whole flat (5+ windows)',
            'description' => 'Fit curtain rods or blind brackets and hang curtains or blinds across 5 or more windows in a flat. All should be level, secure, and hanging evenly before leaving. Expected to take about 5 hours. This service will likely require extra materials from the market.',
            'price' => 16500,
            'estimated_hours' => 5,
            'requires_materials' => true,
        ],
    ];

    // -------------------------------------------------------------
    // WELDING & FABRICATION
    // -------------------------------------------------------------
    $this->tierMap['gate-fabrication'] = [
        [
            'name' => 'Single swing gate',
            'description' => 'Fabricate and install a single swing gate to agreed design and size. Gate should open, close, and lock smoothly before leaving. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 100000,
            'estimated_hours' => 20,
            'requires_materials' => true,
        ],
        [
            'name' => 'Double gate / sliding',
            'description' => 'Fabricate and install a double or sliding gate to agreed design. Gate should operate smoothly and be properly anchored before leaving. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 185000,
            'estimated_hours' => 40,
            'requires_materials' => true,
        ],
        [
            'name' => 'Pedestrian wicket gate',
            'description' => 'Fabricate and install a small pedestrian wicket gate with hinges and lock. Gate should open, close, and lock correctly before leaving. Expected to take about 8 hours — a full day of work. This service will likely require extra materials from the market.',
            'price' => 45000,
            'estimated_hours' => 8,
            'requires_materials' => true,
        ],
        [
            'name' => 'Automated gate conversion',
            'description' => 'Convert an existing manual gate to automated operation including motor, sensors, and remote control setup. Gate should open and close automatically before leaving. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 150000,
            'estimated_hours' => 12,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['window-burglar-proof'] = [
        [
            'name' => 'Per window',
            'description' => 'Fabricate and install burglar-proof steel bars on a single window. Should be securely welded, even, and firmly anchored before leaving. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price' => 17500,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
        [
            'name' => 'Whole house',
            'description' => 'Fabricate and install burglar-proof bars on all windows in the house. All bars should be securely welded and anchored. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 140000,
            'estimated_hours' => 30,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['staircase-railing'] = [
        [
            'name' => 'Per metre',
            'description' => 'Fabricate and install one metre of staircase railing to agreed design. Should be securely welded and anchored before leaving. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price' => 30000,
            'estimated_hours' => 6,
            'requires_materials' => true,
        ],
        [
            'name' => 'Full staircase',
            'description' => 'Fabricate and install railing for a full staircase from bottom to top. Should be securely fixed, smooth, and properly finished. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 175000,
            'estimated_hours' => 30,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['metal-door-repair'] = [
        [
            'name' => 'Minor welding',
            'description' => 'Weld a minor crack or break on a metal door or frame. The repaired area should be grinded smooth and confirmed secure before leaving. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 8000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
        [
            'name' => 'Major repair / panel replacement',
            'description' => 'Carry out a major metal door repair or replace a damaged panel. Door should close, lock, and look presentable before leaving. Expected to take about 5 hours. This service will likely require extra materials from the market.',
            'price' => 20000,
            'estimated_hours' => 5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['general-welding'] = [
        [
            'name' => 'Small job (1 hr)',
            'description' => 'Carry out a small welding task to agreed specification. Weld should be clean, strong, and ground smooth before leaving. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price' => 4000,
            'estimated_hours' => 1,
            'requires_materials' => true,
        ],
        [
            'name' => 'Half day',
            'description' => 'Carry out welding tasks for half a day covering agreed scope of work. All welds should be clean and strong before leaving. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price' => 12500,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
        [
            'name' => 'Full day',
            'description' => 'Full day of welding work covering agreed scope. All tasks should be completed to specification by end of day. Expected to take about 8 hours — a full day of work. This service will likely require extra materials from the market.',
            'price' => 24000,
            'estimated_hours' => 8,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['tank-stand-fabrication'] = [
        [
            'name' => 'Small (500L tank)',
            'description' => 'Fabricate and install a steel stand to support a 500-litre water tank. Stand should be level, welded firmly, and load-tested before leaving. Expected to take about 8 hours — a full day of work. This service will likely require extra materials from the market.',
            'price' => 37500,
            'estimated_hours' => 8,
            'requires_materials' => true,
        ],
        [
            'name' => 'Large (1500L+ tank)',
            'description' => 'Fabricate and install a heavy-duty steel stand for a 1,500-litre or larger water tank. Stand should be reinforced, level, and securely anchored. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 75000,
            'estimated_hours' => 16,
            'requires_materials' => true,
        ],
    ];

    // -------------------------------------------------------------
    // LEATHER WORKS
    // -------------------------------------------------------------
    $this->tierMap['shoe-sandal-making'] = [
        [
            'name' => 'Basic leather sandal',
            'description' => 'Hand-craft a pair of basic leather sandals to agreed style and size. Should be neatly finished, stitched, and comfortable before delivery. Expected to take about 8 hours — a full day of work. This service will likely require extra materials from the market.',
            'price' => 15000,
            'estimated_hours' => 8,
            'requires_materials' => true,
        ],
        [
            'name' => 'Custom shoe',
            'description' => 'Hand-craft a pair of custom leather shoes to agreed design, style, and size. Should be fully finished, stitched, and polished before delivery. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 35000,
            'estimated_hours' => 16,
            'requires_materials' => true,
        ],
        [
            'name' => 'Children leather sandal',
            'description' => 'Hand-craft a pair of leather sandals for a child to agreed style and size. Should be soft, neatly finished, and comfortable before delivery. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price' => 10000,
            'estimated_hours' => 6,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['shoe-repair-restoration'] = [
        [
            'name' => 'Sole replacement',
            'description' => 'Remove the old sole and attach a new one. Shoe should be firmly bonded, even, and ready to wear before leaving. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 5000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
        [
            'name' => 'Full restoration',
            'description' => 'Fully restore a worn or damaged pair of shoes including sole repair, leather conditioning, stitching fixes, and polishing. Shoes should look and feel renewed before leaving. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price' => 12000,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
        [
            'name' => 'Heel replacement',
            'description' => 'Remove the worn heel and fit a new one. Heel should be firmly attached and even before the job is complete. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price' => 3000,
            'estimated_hours' => 1,
            'requires_materials' => true,
        ],
        [
            'name' => 'Shoe cleaning & conditioning',
            'description' => 'Clean, condition, and polish a pair of leather shoes. Shoes should be clean, supple, and shining before leaving. Expected to take about 1 hour.',
            'price' => 4000,
            'estimated_hours' => 1,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['bag-accessory-making'] = [
        [
            'name' => 'Small wallet / purse',
            'description' => 'Hand-craft a small leather wallet or purse to agreed design. Should be neatly stitched and finished before delivery. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price' => 9000,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
        [
            'name' => 'Leather handbag',
            'description' => 'Hand-craft a full leather handbag to agreed design and size. Should be neatly stitched, lined, and fitted with hardware before delivery. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 30000,
            'estimated_hours' => 12,
            'requires_materials' => true,
        ],
        [
            'name' => 'Belt',
            'description' => 'Hand-craft a leather belt to agreed size, finish, and buckle style. Should be neatly edged and punched before delivery. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 5500,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
        [
            'name' => 'Laptop / document bag',
            'description' => 'Hand-craft a leather laptop or document bag to agreed design and size. Should be fully lined, stitched, and fitted with all hardware before delivery. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 40000,
            'estimated_hours' => 14,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['bag-accessory-repair'] = [
        [
            'name' => 'Stitching / zipper',
            'description' => 'Repair broken stitching or replace a faulty zipper on a bag or leather accessory. Repair should be neat and strong before leaving. Expected to take about 1 and a half hours. This service will likely require extra materials from the market.',
            'price' => 4000,
            'estimated_hours' => 1.5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Handle / strap replacement',
            'description' => 'Remove the old handle or strap and attach a new one. Should match the bag\'s style as closely as possible and be firmly secured before leaving. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 8000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['traditional-footwear'] = [
        [
            'name' => 'Akala / local slippers',
            'description' => 'Hand-craft a pair of traditional Akala or local slippers to agreed size and style. Should be neatly finished and comfortable before delivery. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price' => 8000,
            'estimated_hours' => 6,
            'requires_materials' => true,
        ],
        [
            'name' => 'Custom traditional sandals',
            'description' => 'Hand-craft a pair of custom traditional sandals to agreed design and size. Should be fully finished and comfortable before delivery. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 18000,
            'estimated_hours' => 12,
            'requires_materials' => true,
        ],
    ];

    // -------------------------------------------------------------
    // PAINTING & FINISHING
    // -------------------------------------------------------------
    $this->tierMap['decorative-finishing'] = [
        [
            'name' => 'Feature wall',
            'description' => 'Apply a decorative finish to a single feature wall using agreed technique or pattern. Wall should be fully dried and clean before leaving. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price' => 17500,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
        [
            'name' => 'Whole room',
            'description' => 'Apply a decorative finish to all walls in a room using agreed technique. All surfaces should be evenly finished and dried before leaving. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 47500,
            'estimated_hours' => 12,
            'requires_materials' => true,
        ],
        [
            'name' => 'Stencil pattern wall (per wall)',
            'description' => 'Apply a stencil or pattern design to a single wall to agreed design. Pattern should be clean, evenly spaced, and dried before leaving. Expected to take about 5 hours. This service will likely require extra materials from the market.',
            'price' => 20000,
            'estimated_hours' => 5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['interior-painting'] = [
        [
            'name' => 'Single room',
            'description' => 'Paint all walls and ceiling of a single room with agreed colour and finish. Should be evenly coated with no drips or patches before leaving. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price' => 22500,
            'estimated_hours' => 6,
            'requires_materials' => true,
        ],
        [
            'name' => '2-3 bedroom flat',
            'description' => 'Paint the entire interior of a 2 to 3-bedroom flat including all rooms, hallways, and ceilings. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 90000,
            'estimated_hours' => 24,
            'requires_materials' => true,
        ],
        [
            'name' => 'Duplex',
            'description' => 'Paint the full interior of a duplex covering all floors, rooms, staircases, and ceilings. This is a very large job that spans several days. This service will likely require extra materials from the market.',
            'price' => 225000,
            'estimated_hours' => 60,
            'requires_materials' => true,
        ],
        [
            'name' => 'Office space painting (open floor)',
            'description' => 'Paint the full interior of an open-plan office space including all walls and ceiling. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 80000,
            'estimated_hours' => 20,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['exterior-painting'] = [
        [
            'name' => 'Bungalow',
            'description' => 'Paint the full exterior of a bungalow including all outer walls, window frames, and fascia. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 175000,
            'estimated_hours' => 40,
            'requires_materials' => true,
        ],
        [
            'name' => 'Storey building',
            'description' => 'Paint the full exterior of a storey building covering all floors and outer walls. This is a very large job that spans several days. This service will likely require extra materials from the market.',
            'price' => 400000,
            'estimated_hours' => 80,
            'requires_materials' => true,
        ],
        [
            'name' => 'Fence / perimeter wall painting',
            'description' => 'Paint the full exterior fence or perimeter wall with agreed colour. Should be evenly coated and dried before leaving. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 60000,
            'estimated_hours' => 16,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['pop-ceiling-installation'] = [
        [
            'name' => 'Per square metre',
            'description' => 'Install POP (Plaster of Paris) ceiling per square metre. Should be smooth, level, and fully set before leaving. This service will likely require extra materials from the market.',
            'price' => 4000,
            'estimated_hours' => 0.5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Standard room',
            'description' => 'Install a full POP ceiling in a standard room. Should be smooth, level, and fully set before leaving. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 70000,
            'estimated_hours' => 16,
            'requires_materials' => true,
        ],
        [
            'name' => 'POP design / rose installation',
            'description' => 'Install a decorative POP rose or ceiling design feature. Should be neatly finished and fully set before leaving. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price' => 15000,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['screeding'] = [
        [
            'name' => 'Per square metre',
            'description' => 'Apply cement screed per square metre to level a floor surface. Should be smooth, level, and left to cure properly. This service will likely require extra materials from the market.',
            'price' => 1750,
            'estimated_hours' => 0.25,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['wall-finishing'] = [
        [
            'name' => 'Per wall',
            'description' => 'Apply smooth cement or skim finish to a single wall. Surface should be even, smooth, and ready for painting before leaving. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 5500,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
        [
            'name' => 'Whole room',
            'description' => 'Apply smooth wall finish to all surfaces in a room. All walls should be even, smooth, and ready for painting before leaving. Expected to take about 8 hours — a full day of work. This service will likely require extra materials from the market.',
            'price' => 22500,
            'estimated_hours' => 8,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['wallpaper-installation'] = [
        [
            'name' => 'Per roll',
            'description' => 'Hang one roll of wallpaper on a wall with proper trimming and alignment. Should be bubble-free and neatly trimmed before leaving. This service will likely require extra materials from the market.',
            'price' => 3500,
            'estimated_hours' => 1,
            'requires_materials' => true,
        ],
        [
            'name' => 'Whole room',
            'description' => 'Hang wallpaper across all walls in a room with consistent pattern alignment. Should be fully applied, trimmed, and smooth before leaving. Expected to take about 8 hours — a full day of work. This service will likely require extra materials from the market.',
            'price' => 27500,
            'estimated_hours' => 8,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['tiling'] = [
        [
            'name' => 'Per square metre',
            'description' => 'Lay tiles per square metre with correct adhesive and grouting. Should be level, evenly spaced, and fully grouted before leaving. This service will likely require extra materials from the market.',
            'price' => 2500,
            'estimated_hours' => 0.5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Bathroom (small)',
            'description' => 'Tile the floor and walls of a small bathroom. All tiles should be level, evenly grouted, and fully set before leaving. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 35000,
            'estimated_hours' => 12,
            'requires_materials' => true,
        ],
        [
            'name' => 'Living room (large)',
            'description' => 'Tile the floor of a large living room. All tiles should be level, evenly spaced, and fully grouted before leaving. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 90000,
            'estimated_hours' => 30,
            'requires_materials' => true,
        ],
        [
            'name' => 'Kitchen backsplash tiling',
            'description' => 'Tile the kitchen backsplash area behind the counter. Tiles should be level, neatly cut around edges, and fully grouted before leaving. Expected to take about 8 hours — a full day of work. This service will likely require extra materials from the market.',
            'price' => 25000,
            'estimated_hours' => 8,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['carpet-rug-fitting'] = [
        [
            'name' => 'Small rug (2x3 ft)',
            'description' => 'Lay and position a small rug on the floor. Should be flat, centred, and in the agreed position before leaving. Expected to take about 1 hour.',
            'price' => 3000,
            'estimated_hours' => 1,
            'requires_materials' => false,
        ],
        [
            'name' => 'Medium carpet (room)',
            'description' => 'Fit a medium carpet in a room including trimming edges and securing. Carpet should be flat, even, and fully fitted before leaving. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 12000,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
        [
            'name' => 'Wall-to-wall carpet (full flat)',
            'description' => 'Fit wall-to-wall carpet across all rooms in a flat. All edges should be neatly trimmed, stretched, and secured before leaving. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price' => 35000,
            'estimated_hours' => 6,
            'requires_materials' => true,
        ],
    ];

    // -------------------------------------------------------------
    // MASONRY & BRICKLAYING
    // -------------------------------------------------------------
    $this->tierMap['block-laying'] = [
        [
            'name' => 'Per 100 blocks',
            'description' => 'Lay 100 blocks with mortar to agreed alignment and level. All blocks should be plumb, level, and joints neatly finished before leaving. This service will likely require extra materials from the market.',
            'price' => 10000,
            'estimated_hours' => 8,
            'requires_materials' => true,
        ],
        [
            'name' => 'Per 500 blocks',
            'description' => 'Lay 500 blocks with mortar to agreed alignment and level. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 45000,
            'estimated_hours' => 35,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['plastering'] = [
        [
            'name' => 'Per square metre',
            'description' => 'Apply plaster per square metre to a wall or ceiling surface. Should be smooth, even, and ready for painting before leaving. This service will likely require extra materials from the market.',
            'price' => 1500,
            'estimated_hours' => 0.25,
            'requires_materials' => true,
        ],
        [
            'name' => 'Single room (walls only)',
            'description' => 'Plaster all walls in a single room to a smooth finish. Should be even, fully set, and ready for painting before leaving. Expected to take about 8 hours — a full day of work. This service will likely require extra materials from the market.',
            'price' => 30000,
            'estimated_hours' => 8,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['concrete-work'] = [
        [
            'name' => 'Small slab (2x2m)',
            'description' => 'Cast a small concrete slab of about 2 by 2 metres including formwork, mixing, and finishing. Should be level and left to cure properly. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price' => 35000,
            'estimated_hours' => 6,
            'requires_materials' => true,
        ],
        [
            'name' => 'Large foundation',
            'description' => 'Excavate and cast a large concrete foundation to agreed specifications. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 175000,
            'estimated_hours' => 24,
            'requires_materials' => true,
        ],
        [
            'name' => 'Column / pillar casting',
            'description' => 'Set up formwork and cast a concrete column or pillar to agreed height and size. Should be plumb, reinforced, and left to cure before leaving. Expected to take about 5 hours. This service will likely require extra materials from the market.',
            'price' => 25000,
            'estimated_hours' => 5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['foundation-repair'] = [
        [
            'name' => 'Minor crack',
            'description' => 'Seal and repair a minor crack in a foundation wall or floor. Repair should be flush, sealed, and cured properly before leaving. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price' => 22500,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
        [
            'name' => 'Major structural',
            'description' => 'Carry out major structural foundation repair including underpinning or crack injection. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 125000,
            'estimated_hours' => 16,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['fence-construction'] = [
        [
            'name' => 'Per metre (block)',
            'description' => 'Construct one metre of block fence with mortar and plastering. Should be plumb, level, and neatly finished before leaving. This service will likely require extra materials from the market.',
            'price' => 30000,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
        [
            'name' => 'Per metre (wire mesh)',
            'description' => 'Install one metre of wire mesh fence on steel or concrete posts. Should be tightly stretched and securely fixed before leaving. This service will likely require extra materials from the market.',
            'price' => 15000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['interlock-paving'] = [
        [
            'name' => 'Per square metre',
            'description' => 'Lay interlock paving stones per square metre with sand base and edge restraints. Should be level, compacted, and swept with sand before leaving. This service will likely require extra materials from the market.',
            'price' => 4250,
            'estimated_hours' => 1,
            'requires_materials' => true,
        ],
        [
            'name' => 'Driveway paving (small)',
            'description' => 'Lay interlock paving for a small driveway including base preparation and edge restraints. Should be level, compacted, and fully finished before leaving. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 80000,
            'estimated_hours' => 16,
            'requires_materials' => true,
        ],
        [
            'name' => 'Driveway paving (large)',
            'description' => 'Lay interlock paving for a large driveway with full base preparation, edge restraints, and finishing. This is a very large job that spans several days. This service will likely require extra materials from the market.',
            'price' => 180000,
            'estimated_hours' => 32,
            'requires_materials' => true,
        ],
    ];

    // -------------------------------------------------------------
    // GARDEN & OUTDOOR
    // -------------------------------------------------------------
    $this->tierMap['grass-cutting'] = [
        [
            'name' => 'Small compound',
            'description' => 'Cut and trim grass in a small compound to an even height. Clippings should be cleared and the compound left tidy before leaving. Expected to take about 1 and a half hours.',
            'price' => 3500,
            'estimated_hours' => 1.5,
            'requires_materials' => false,
        ],
        [
            'name' => 'Large compound',
            'description' => 'Cut and trim grass across a large compound to an even height. Clippings should be cleared and compound left tidy before leaving. Expected to take about 3 hours.',
            'price' => 8000,
            'estimated_hours' => 3,
            'requires_materials' => false,
        ],
        [
            'name' => 'Monthly maintenance (4 visits)',
            'description' => 'Four scheduled grass-cutting visits per month. Each visit covers full cutting, trimming, and clearing of clippings. Compound should be consistently neat throughout the month.',
            'price' => 25000,
            'estimated_hours' => 6,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['gardening'] = [
        [
            'name' => 'Basic weeding / trimming',
            'description' => 'Weed flower beds, trim overgrown plants, and tidy the garden area. Garden should be neat and cleared before leaving. Expected to take about 2 hours.',
            'price' => 5000,
            'estimated_hours' => 2,
            'requires_materials' => false,
        ],
        [
            'name' => 'Full garden makeover',
            'description' => 'Overhaul the full garden including weeding, trimming, edging, and general reshaping. Garden should be fully transformed and tidy before leaving. Expected to take about 8 hours — a full day of work. This service will likely require extra materials from the market.',
            'price' => 20000,
            'estimated_hours' => 8,
            'requires_materials' => true,
        ],
        [
            'name' => 'Planting & landscaping (small)',
            'description' => 'Plant new plants, shrubs, or flowers and arrange a small garden area to agreed layout. Garden should be planted, watered, and tidy before leaving. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 35000,
            'estimated_hours' => 12,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['weed-control'] = [
        [
            'name' => 'Small area',
            'description' => 'Remove weeds from a small garden or outdoor area by hand or with a tool. Area should be clear of weeds before leaving. Expected to take about 1 hour.',
            'price' => 3000,
            'estimated_hours' => 1,
            'requires_materials' => false,
        ],
        [
            'name' => 'Large field',
            'description' => 'Clear weeds from a large field or outdoor space using manual or chemical treatment. Area should be fully cleared before leaving. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price' => 10000,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['pool-cleaning'] = [
        [
            'name' => 'Per visit',
            'description' => 'Clean the pool including skimming, vacuuming, brushing walls, and chemical balancing. Pool should be clean and safe to use before leaving. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 12500,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
        [
            'name' => 'Monthly (4 visits)',
            'description' => 'Four scheduled pool cleaning visits per month. Each visit covers full cleaning and chemical balancing. Pool should be consistently clean and maintained throughout the month. This service will likely require extra materials from the market.',
            'price' => 42500,
            'estimated_hours' => 8,
            'requires_materials' => true,
        ],
        [
            'name' => 'Pool chemical balancing only',
            'description' => 'Test pool water and add the correct chemicals to balance pH and chlorine levels. Water should be safe and within range before leaving. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price' => 8000,
            'estimated_hours' => 1,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['gutter-cleaning'] = [
        [
            'name' => 'Small house',
            'description' => 'Clear debris, leaves, and blockages from gutters of a small house. Gutters should be flowing freely before leaving. Expected to take about 2 hours.',
            'price' => 5000,
            'estimated_hours' => 2,
            'requires_materials' => false,
        ],
        [
            'name' => 'Large house / duplex',
            'description' => 'Clear gutters of a large house or duplex including all levels and downpipes. Gutters should be fully clear and draining before leaving. Expected to take about 4 hours.',
            'price' => 12000,
            'estimated_hours' => 4,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['fumigation'] = [
        [
            'name' => '1-2 bedroom flat',
            'description' => 'Fumigate a 1 to 2-bedroom flat with appropriate insecticide spray. All rooms should be treated and the customer advised on re-entry time. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 17500,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
        [
            'name' => '3-4 bedroom',
            'description' => 'Fumigate a 3 to 4-bedroom property covering all rooms, kitchen, and bathrooms. Customer should be advised on safe re-entry time. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 30000,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
        [
            'name' => 'Duplex / whole building',
            'description' => 'Fumigate an entire duplex or building covering all floors and rooms. Should be thorough and the customer advised on re-entry. Expected to take about 5 hours. This service will likely require extra materials from the market.',
            'price' => 57500,
            'estimated_hours' => 5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Termite treatment (per room)',
            'description' => 'Apply targeted termite treatment to a single room including wall injection or spray. Customer should be advised on re-entry and follow-up visits if needed. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 15000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
        [
            'name' => 'Cockroach / rodent control',
            'description' => 'Apply targeted treatment for cockroach or rodent infestation using gel, bait, or spray. Customer should be advised on safety and follow-up. Expected to take about 1 and a half hours. This service will likely require extra materials from the market.',
            'price' => 12000,
            'estimated_hours' => 1.5,
            'requires_materials' => true,
        ],
    ];

    // -------------------------------------------------------------
    // DRIVING SERVICES
    // -------------------------------------------------------------
    $this->tierMap['personal-driver'] = [
        [
            'name' => 'Per hour',
            'description' => 'Personal driving service for 1 hour. The driver should be punctual, professional, and familiar with the city. Customer sets the destination.',
            'price' => 2500,
            'estimated_hours' => 1,
            'requires_materials' => false,
        ],
        [
            'name' => 'Half day (4 hrs)',
            'description' => 'Personal driving service for 4 hours. The driver should be available, punctual, and ready for multiple stops as directed by the customer.',
            'price' => 8500,
            'estimated_hours' => 4,
            'requires_materials' => false,
        ],
        [
            'name' => 'Full day (8 hrs)',
            'description' => 'Full day personal driving service for 8 hours. The driver should be available throughout the day, manage multiple trips, and remain professional at all times.',
            'price' => 15000,
            'estimated_hours' => 8,
            'requires_materials' => false,
        ],
        [
            'name' => 'Weekly (5 days, daily driving)',
            'description' => 'Five days of dedicated personal driving per week. The driver should maintain punctuality, take agreed routes, and be available for daily trips throughout the week.',
            'price' => 65000,
            'estimated_hours' => 40,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['errand-driver'] = [
        [
            'name' => 'Single errand',
            'description' => 'Drive to one location to complete a single errand and return. The driver should be prompt and confirm completion with the customer. Expected to take about 1 and a half hours.',
            'price' => 3500,
            'estimated_hours' => 1.5,
            'requires_materials' => false,
        ],
        [
            'name' => 'Multiple stops (half day)',
            'description' => 'Drive to multiple locations over half a day to complete a series of errands. The driver should manage the route efficiently and confirm each errand on completion. Expected to take about 3 hours.',
            'price' => 7000,
            'estimated_hours' => 3,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['airport-pickup-dropoff'] = [
        [
            'name' => 'Local airport (Lagos/Abuja)',
            'description' => 'Pick up or drop off at a local airport within the city. The driver should be on time, track the flight, and assist with luggage. Expected to take about 2 hours.',
            'price' => 10000,
            'estimated_hours' => 2,
            'requires_materials' => false,
        ],
        [
            'name' => 'Interstate',
            'description' => 'Long-distance airport pickup or dropoff to another state. The driver should plan the route, ensure the vehicle is road-ready, and be punctual throughout. Expected to take about 4 hours.',
            'price' => 37500,
            'estimated_hours' => 4,
            'requires_materials' => false,
        ],
        [
            'name' => 'Night / early morning airport run',
            'description' => 'Airport pickup or dropoff during late night or early morning hours. The driver should be punctual, track the flight, and assist with luggage. Expected to take about 2 hours.',
            'price' => 15000,
            'estimated_hours' => 2,
            'requires_materials' => false,
        ],
    ];

    // -------------------------------------------------------------
    // AUTOMOTIVE CARE
    // -------------------------------------------------------------
    $this->tierMap['car-wash'] = [
        [
            'name' => 'Exterior only',
            'description' => 'Wash and rinse the exterior of the vehicle including body, tyres, and windows. Car should be clean and dry before leaving. Expected to take about 30 minutes.',
            'price' => 1750,
            'estimated_hours' => 0.5,
            'requires_materials' => false,
        ],
        [
            'name' => 'Full wash (in & out)',
            'description' => 'Full exterior wash plus interior vacuum, wipe-down of dashboard and seats, and window cleaning. Car should be clean inside and out before leaving. Expected to take about 1 hour.',
            'price' => 3500,
            'estimated_hours' => 1,
            'requires_materials' => false,
        ],
        [
            'name' => 'Engine bay wash',
            'description' => 'Clean the engine bay using appropriate degreasers and water. Engine bay should be clean and dry before leaving. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price' => 5000,
            'estimated_hours' => 1,
            'requires_materials' => true,
        ],
        [
            'name' => 'Underbody wash',
            'description' => 'Pressure wash the underside of the vehicle to remove mud, rust particles, and dirt. Should be thoroughly cleaned before leaving. Expected to take about 30 minutes.',
            'price' => 3000,
            'estimated_hours' => 0.5,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['car-detailing'] = [
        [
            'name' => 'Basic detailing',
            'description' => 'Full exterior wash, clay bar treatment, and interior deep clean including seats, carpet, and dashboard. Car should look noticeably cleaner than when dropped off. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 17500,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
        [
            'name' => 'Premium detailing',
            'description' => 'Comprehensive detailing covering clay bar, machine polish, wax, full interior steam clean, and tyre dressing. Car should be in showroom condition before leaving. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price' => 37500,
            'estimated_hours' => 6,
            'requires_materials' => true,
        ],
        [
            'name' => 'Paint correction + polish',
            'description' => 'Multi-stage paint correction including compounding, polishing, and sealing to remove scratches and swirl marks. Car paintwork should be significantly improved before leaving. Expected to take about 8 hours — a full day of work. This service will likely require extra materials from the market.',
            'price' => 55000,
            'estimated_hours' => 8,
            'requires_materials' => true,
        ],
        [
            'name' => 'Interior deep clean only',
            'description' => 'Deep clean of the full car interior including seats, carpet, boot, and dashboard. Interior should be spotless and odour-free before leaving. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 15000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['battery-jumpstart'] = [
        [
            'name' => 'On-site jumpstart',
            'description' => 'Jumpstart a flat car battery on-site using jumper cables or a jump starter. Engine should be running before leaving. Expected to take about 30 minutes.',
            'price' => 3000,
            'estimated_hours' => 0.5,
            'requires_materials' => false,
        ],
        [
            'name' => 'Battery replacement (supply & fit)',
            'description' => 'Supply and fit a new car battery matching the vehicle\'s specifications. Battery should be correctly installed and engine confirmed running before leaving. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price' => 25000,
            'estimated_hours' => 1,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['tyre-change'] = [
        [
            'name' => 'Single tyre',
            'description' => 'Remove a single tyre and fit a replacement. Tyre should be correctly mounted and torqued before leaving. Expected to take about 30 minutes.',
            'price' => 2000,
            'estimated_hours' => 0.5,
            'requires_materials' => false,
        ],
        [
            'name' => 'All 4 tyres',
            'description' => 'Remove and replace all 4 tyres. All tyres should be correctly mounted, balanced, and torqued before leaving. Expected to take about 1 and a half hours.',
            'price' => 6000,
            'estimated_hours' => 1.5,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['vulcanizer-tyre-repair-inflation'] = [
        [
            'name' => 'Puncture repair',
            'description' => 'Locate and patch a puncture on a car tyre. Tyre should be inflated to correct pressure and confirmed holding air before leaving. Expected to take about 30 minutes. This service will likely require extra materials from the market.',
            'price' => 1250,
            'estimated_hours' => 0.5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Tyre inflation (all 4)',
            'description' => 'Check and inflate all 4 tyres to the correct pressure. Pressure should be confirmed on all tyres before leaving. Expected to take about 30 minutes.',
            'price' => 350,
            'estimated_hours' => 0.5,
            'requires_materials' => false,
        ],
        [
            'name' => 'Tyre rotation (all 4)',
            'description' => 'Rotate all 4 tyres to agreed pattern to ensure even wear. All tyres should be correctly repositioned and torqued before leaving. Expected to take about 1 hour.',
            'price' => 3000,
            'estimated_hours' => 1,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['basic-car-diagnosis'] = [
        [
            'name' => 'OBD scan + report',
            'description' => 'Connect an OBD scanner to the vehicle, read all fault codes, and provide a clear report of findings. Customer should understand what the codes mean before the artisan leaves. Expected to take about 1 hour.',
            'price' => 5500,
            'estimated_hours' => 1,
            'requires_materials' => false,
        ],
        [
            'name' => 'Full mechanical inspection',
            'description' => 'Carry out a full mechanical inspection of the vehicle covering engine, brakes, suspension, fluids, and electrical. A clear written or verbal report of all findings should be provided. Expected to take about 2 hours.',
            'price' => 10000,
            'estimated_hours' => 2,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['oil-change-service'] = [
        [
            'name' => 'Oil + filter change',
            'description' => 'Drain old engine oil, replace the oil filter, and refill with fresh oil to the correct level. Oil level and pressure should be confirmed before leaving. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price' => 6000,
            'estimated_hours' => 1,
            'requires_materials' => true,
        ],
        [
            'name' => 'Full service (oil, filter, plugs, fluids)',
            'description' => 'Complete vehicle service including oil change, filter replacement, spark plug check, and top-up of all fluids. Vehicle should be running smoothly and all fluid levels confirmed before leaving. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 15000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
    ];

    // -------------------------------------------------------------
    // BEAUTY & GROOMING
    // -------------------------------------------------------------
    $this->tierMap['barbing'] = [
        [
            'name' => 'Standard haircut',
            'description' => 'Cut and style the hair to the customer\'s preferred shape and length. Should be clean, even, and lined up before leaving. Expected to take about 30 minutes.',
            'price' => 1750,
            'estimated_hours' => 0.5,
            'requires_materials' => false,
        ],
        [
            'name' => 'Haircut + beard trim',
            'description' => 'Cut and style the hair plus shape and trim the beard neatly. Both should be clean, even, and well-defined before leaving. Expected to take about 1 hour.',
            'price' => 3000,
            'estimated_hours' => 1,
            'requires_materials' => false,
        ],
        [
            'name' => 'Kids cut',
            'description' => 'Cut a child\'s hair to the parent\'s preferred style. The barber should be patient and ensure the child is comfortable throughout. Expected to take about 30 minutes.',
            'price' => 1250,
            'estimated_hours' => 0.5,
            'requires_materials' => false,
        ],
        [
            'name' => 'Hot towel shave',
            'description' => 'Apply a hot towel treatment and carry out a clean wet shave. Skin should be smooth, clean, and moisturised before leaving. Expected to take about 30 minutes. This service will likely require extra materials from the market.',
            'price' => 2500,
            'estimated_hours' => 0.5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Full grooming package (cut + beard + shave)',
            'description' => 'Full grooming session covering haircut, beard shaping, and hot towel shave. Customer should leave looking polished and well-groomed. Expected to take about 1 and a half hours. This service will likely require extra materials from the market.',
            'price' => 5000,
            'estimated_hours' => 1.5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['makeup'] = [
        [
            'name' => 'Everyday / natural',
            'description' => 'Apply a clean, natural makeup look suited for daily wear or work. Should be blended, polished, and long-lasting before leaving. Expected to take about 1 hour.',
            'price' => 6500,
            'estimated_hours' => 1,
            'requires_materials' => false,
        ],
        [
            'name' => 'Glam / party',
            'description' => 'Apply a full glam makeup look for a party or special occasion. Should be bold, well-blended, and event-ready before leaving. Expected to take about 2 hours.',
            'price' => 12500,
            'estimated_hours' => 2,
            'requires_materials' => false,
        ],
        [
            'name' => 'Aso-ebi / owambe makeup',
            'description' => 'Apply a full event makeup look suited for an aso-ebi or owambe party. Should be vibrant, well-blended, and long-lasting before leaving. Expected to take about 1 and a half hours.',
            'price' => 10000,
            'estimated_hours' => 1.5,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['bridal-makeup'] = [
        [
            'name' => 'Bridal only',
            'description' => 'Apply a full bridal makeup look for the bride on her wedding day. Should be flawless, long-lasting, and agreed with the bride beforehand. Expected to take about 2 and a half hours.',
            'price' => 30000,
            'estimated_hours' => 2.5,
            'requires_materials' => false,
        ],
        [
            'name' => 'Bridal + bridesmaids',
            'description' => 'Apply bridal makeup for the bride plus makeup for all bridesmaids. All looks should be coordinated, polished, and event-ready. Expected to take about 5 hours.',
            'price' => 60000,
            'estimated_hours' => 5,
            'requires_materials' => false,
        ],
        [
            'name' => 'Traditional / engagement makeup',
            'description' => 'Apply a full makeup look suited for a traditional wedding or engagement ceremony. Should reflect the cultural theme and be long-lasting. Expected to take about 2 hours.',
            'price' => 20000,
            'estimated_hours' => 2,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['hair-styling'] = [
        [
            'name' => 'Basic styling',
            'description' => 'Style the customer\'s hair to their preferred look using heat or non-heat methods. Hair should be neat, set, and ready before leaving. Expected to take about 1 hour.',
            'price' => 3500,
            'estimated_hours' => 1,
            'requires_materials' => false,
        ],
        [
            'name' => 'Braids / cornrows',
            'description' => 'Braid or cornrow the customer\'s hair to agreed pattern and size. All sections should be neat, even, and securely done before leaving. Expected to take about 4 hours.',
            'price' => 10000,
            'estimated_hours' => 4,
            'requires_materials' => false,
        ],
        [
            'name' => 'Weave / wig install',
            'description' => 'Install a weave or wig on the customer\'s hair using agreed method. Should be secure, blended, and natural-looking before leaving. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 12500,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
        [
            'name' => 'Knotless braids (medium)',
            'description' => 'Install medium-size knotless braids from root to tip. All braids should be uniform, neat, and securely done before leaving. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price' => 18000,
            'estimated_hours' => 6,
            'requires_materials' => true,
        ],
        [
            'name' => 'Faux locs installation',
            'description' => 'Install faux locs to agreed length and thickness. All locs should be neatly wrapped, secure, and uniform before leaving. Expected to take about 8 hours — a full day of work. This service will likely require extra materials from the market.',
            'price' => 25000,
            'estimated_hours' => 8,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['hair-treatment'] = [
        [
            'name' => 'Deep conditioning',
            'description' => 'Apply a deep conditioning treatment to the hair, leave to penetrate, and rinse out. Hair should be soft, moisturised, and manageable before leaving. Expected to take about 1 and a half hours. This service will likely require extra materials from the market.',
            'price' => 5500,
            'estimated_hours' => 1.5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Protein treatment',
            'description' => 'Apply a protein treatment to strengthen and restore the hair. Treatment should be rinsed and hair left strong and healthy before leaving. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 9000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
        [
            'name' => 'Scalp treatment / dandruff care',
            'description' => 'Apply a targeted scalp treatment to address dryness, dandruff, or irritation. Scalp should be treated and customer advised on aftercare before leaving. Expected to take about 1 and a half hours. This service will likely require extra materials from the market.',
            'price' => 7000,
            'estimated_hours' => 1.5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['manicure-pedicure'] = [
        [
            'name' => 'Manicure only',
            'description' => 'Clean, shape, and polish the fingernails. Nails should be filed, buffed, and neatly painted or finished before leaving. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price' => 3500,
            'estimated_hours' => 1,
            'requires_materials' => true,
        ],
        [
            'name' => 'Pedicure only',
            'description' => 'Soak, scrub, shape, and polish the toenails and feet. Feet should be smooth and nails neatly finished before leaving. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price' => 4500,
            'estimated_hours' => 1,
            'requires_materials' => true,
        ],
        [
            'name' => 'Both',
            'description' => 'Full manicure and pedicure covering both hands and feet. All nails should be cleaned, shaped, and neatly finished before leaving. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 7000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
        [
            'name' => 'Gel manicure',
            'description' => 'Apply gel polish to the fingernails including base coat, colour, and top coat cured under UV light. Nails should be shiny, chip-resistant, and neatly finished before leaving. Expected to take about 1 and a half hours. This service will likely require extra materials from the market.',
            'price' => 6000,
            'estimated_hours' => 1.5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Spa pedicure (with scrub & massage)',
            'description' => 'Full spa pedicure including foot soak, exfoliation scrub, massage, and nail polish. Feet should feel refreshed and nails neatly finished before leaving. Expected to take about 1 and a half hours. This service will likely require extra materials from the market.',
            'price' => 8000,
            'estimated_hours' => 1.5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['nail-extensions-fixing'] = [
        [
            'name' => 'Acrylic full set',
            'description' => 'Apply a full set of acrylic nail extensions to agreed length and shape. All nails should be even, filed, and neatly finished before leaving. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 8000,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
        [
            'name' => 'Gel extensions',
            'description' => 'Apply a full set of gel nail extensions to agreed length and shape. All nails should be smooth, cured, and neatly finished before leaving. Expected to take about 2 and a half hours. This service will likely require extra materials from the market.',
            'price' => 11500,
            'estimated_hours' => 2.5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Repair (single nail)',
            'description' => 'Repair one broken or lifted nail extension. The nail should match the others and be firmly attached before leaving. Expected to take about 30 minutes. This service will likely require extra materials from the market.',
            'price' => 1750,
            'estimated_hours' => 0.5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Nail art (per set)',
            'description' => 'Apply nail art design to a full set of nails to agreed pattern or theme. Should be clean, detailed, and sealed before leaving. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price' => 5000,
            'estimated_hours' => 1,
            'requires_materials' => true,
        ],
        [
            'name' => 'Infill / fill-in',
            'description' => 'Fill in the regrowth gap on existing nail extensions and reshape. Nails should look fresh and even before leaving. Expected to take about 1 and a half hours. This service will likely require extra materials from the market.',
            'price' => 6000,
            'estimated_hours' => 1.5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['gele-tying'] = [
        [
            'name' => 'Standard gele',
            'description' => 'Tie a standard gele to a neat and presentable shape suited for the event. Should be secure, even, and event-ready before leaving. Expected to take about 30 minutes.',
            'price' => 4000,
            'estimated_hours' => 0.5,
            'requires_materials' => false,
        ],
        [
            'name' => 'Premium / Avant-garde',
            'description' => 'Tie a premium or avant-garde gele to an elaborate and stylish shape. Should be creative, secure, and stunning before leaving. Expected to take about 1 hour.',
            'price' => 8500,
            'estimated_hours' => 1,
            'requires_materials' => false,
        ],
        [
            'name' => 'Group gele (3 persons)',
            'description' => 'Tie gele for 3 people to a coordinated style. All should be neatly done, matching in appearance, and event-ready. Expected to take about 1 and a half hours.',
            'price' => 10000,
            'estimated_hours' => 1.5,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['eyelash-extensions'] = [
        [
            'name' => 'Classic set',
            'description' => 'Apply a classic eyelash extension set with one extension per natural lash. Lashes should be clean, even, and naturally full before leaving. Expected to take about 1 and a half hours. This service will likely require extra materials from the market.',
            'price' => 6500,
            'estimated_hours' => 1.5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Volume set',
            'description' => 'Apply a volume eyelash extension set with multiple extensions per natural lash for a fuller look. Should be dramatic, even, and securely bonded before leaving. Expected to take about 2 and a half hours. This service will likely require extra materials from the market.',
            'price' => 12500,
            'estimated_hours' => 2.5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Lash lift & tint',
            'description' => 'Lift, curl, and tint the natural lashes without extensions. Lashes should be darkened, curled upward, and defined before leaving. Expected to take about 1 and a half hours. This service will likely require extra materials from the market.',
            'price' => 10000,
            'estimated_hours' => 1.5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Lash removal',
            'description' => 'Safely remove existing lash extensions without damaging natural lashes. Natural lashes should be intact and clean before leaving. Expected to take about 30 minutes. This service will likely require extra materials from the market.',
            'price' => 3000,
            'estimated_hours' => 0.5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['waxing'] = [
        [
            'name' => 'Eyebrows',
            'description' => 'Wax and shape the eyebrows to the customer\'s preferred arch and thickness. Should be clean, even, and symmetrical before leaving. Expected to take about 30 minutes. This service will likely require extra materials from the market.',
            'price' => 1750,
            'estimated_hours' => 0.5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Full face',
            'description' => 'Wax the full face including upper lip, chin, cheeks, and eyebrows. Skin should be smooth and free of hair before leaving. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price' => 3500,
            'estimated_hours' => 1,
            'requires_materials' => true,
        ],
        [
            'name' => 'Full body',
            'description' => 'Wax the full body including legs, arms, underarms, and bikini area as agreed. All areas should be smooth and clean before leaving. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 17500,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
        [
            'name' => 'Underarm wax',
            'description' => 'Wax both underarms to remove hair cleanly. Skin should be smooth and soothed before leaving. Expected to take about 30 minutes. This service will likely require extra materials from the market.',
            'price' => 2500,
            'estimated_hours' => 0.5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Half leg wax',
            'description' => 'Wax either the upper or lower half of both legs. Skin should be smooth and clean before leaving. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price' => 6000,
            'estimated_hours' => 1,
            'requires_materials' => true,
        ],
    ];

    // -------------------------------------------------------------
    // TAILORING & FASHION
    // -------------------------------------------------------------
    $this->tierMap['quick-clothes-fixing'] = [
        [
            'name' => 'Hem / button',
            'description' => 'Fix a fallen hem or replace a missing button on a garment. The fix should be clean, secure, and match the existing finish before returning. Expected to take about 30 minutes. This service will likely require extra materials from the market.',
            'price' => 2000,
            'estimated_hours' => 0.5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Multiple alterations',
            'description' => 'Carry out multiple small alterations on a garment such as taking in seams, adjusting length, or fixing hems. All fixes should be neat and match the garment before returning. Expected to take about 1 and a half hours. This service will likely require extra materials from the market.',
            'price' => 5000,
            'estimated_hours' => 1.5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Zipper replacement',
            'description' => 'Remove the old zipper and sew in a new one that matches the garment. Zipper should run smoothly and be neatly finished before returning. Expected to take about 30 minutes. This service will likely require extra materials from the market.',
            'price' => 2500,
            'estimated_hours' => 0.5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['general-tailoring'] = [
        [
            'name' => 'Simple top / skirt',
            'description' => 'Cut and sew a simple top or skirt to agreed design and measurements. Should be neatly finished with clean seams and pressed before delivery. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 6000,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
        [
            'name' => 'Trouser / shirt',
            'description' => 'Cut and sew a trouser or shirt to agreed design and measurements. Should be neatly finished, pressed, and ready to wear before delivery. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price' => 8500,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
        [
            'name' => 'Co-ord set (top + bottom)',
            'description' => 'Cut and sew a matching co-ord set including a top and bottom to agreed design. Both pieces should be neatly finished and pressed before delivery. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price' => 12000,
            'estimated_hours' => 6,
            'requires_materials' => true,
        ],
        [
            'name' => 'Jumpsuit',
            'description' => 'Cut and sew a jumpsuit to agreed design and measurements. Should be neatly finished with clean seams, zip or button closure, and pressed before delivery. Expected to take about 5 hours. This service will likely require extra materials from the market.',
            'price' => 10000,
            'estimated_hours' => 5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['native-wear-ankara'] = [
        [
            'name' => 'Ankara top & wrapper',
            'description' => 'Cut and sew an Ankara top and wrapper set to agreed design and measurements. Both pieces should be neatly finished and pressed before delivery. Expected to take about 5 hours. This service will likely require extra materials from the market.',
            'price' => 10000,
            'estimated_hours' => 5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Ankara gown',
            'description' => 'Cut and sew a full Ankara gown to agreed design and measurements. Should be neatly finished, lined if required, and pressed before delivery. Expected to take about 8 hours — a full day of work. This service will likely require extra materials from the market.',
            'price' => 15000,
            'estimated_hours' => 8,
            'requires_materials' => true,
        ],
        [
            'name' => 'Ankara palazzo + top',
            'description' => 'Cut and sew an Ankara palazzo trouser and matching top. Both pieces should be neatly finished and pressed before delivery. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price' => 12000,
            'estimated_hours' => 6,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['african-wear-agbada-kaftan'] = [
        [
            'name' => 'Kaftan (simple)',
            'description' => 'Cut and sew a simple kaftan to agreed design and measurements. Should be neatly finished with embroidery or plain finish as agreed, and pressed before delivery. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price' => 17500,
            'estimated_hours' => 6,
            'requires_materials' => true,
        ],
        [
            'name' => 'Agbada (full set)',
            'description' => 'Cut and sew a full Agbada set including the outer robe, inner shirt, and trousers. Each piece should be neatly embroidered and finished to agreed design. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 42500,
            'estimated_hours' => 16,
            'requires_materials' => true,
        ],
        [
            'name' => 'Babban riga (Northern kaftan)',
            'description' => 'Cut and sew a full Babban riga kaftan to agreed design with appropriate embroidery. Should be neatly finished and pressed before delivery. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 25000,
            'estimated_hours' => 10,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['bridal-wear'] = [
        [
            'name' => 'Bridal gown (simple)',
            'description' => 'Design and sew a simple bridal gown to agreed measurements and style. Should be neatly finished, fitted, and pressed before delivery. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 60000,
            'estimated_hours' => 20,
            'requires_materials' => true,
        ],
        [
            'name' => 'Bridal gown (luxury)',
            'description' => 'Design and sew a luxury bridal gown with intricate detailing, beading, or embellishments. Should be fully fitted, finished, and pressed before delivery. This is a very large job that spans several days. This service will likely require extra materials from the market.',
            'price' => 175000,
            'estimated_hours' => 40,
            'requires_materials' => true,
        ],
        [
            'name' => 'Aso-ebi (per person)',
            'description' => 'Cut and sew one aso-ebi outfit to agreed design and measurements. Should be neatly finished and pressed before delivery. Expected to take about 5 hours. This service will likely require extra materials from the market.',
            'price' => 13500,
            'estimated_hours' => 5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Traditional bridal outfit (full)',
            'description' => 'Cut and sew a full traditional bridal outfit including all pieces to agreed cultural style and measurements. Should be neatly finished and pressed before delivery. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 45000,
            'estimated_hours' => 16,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['uniform-sewing'] = [
        [
            'name' => 'Per piece (simple)',
            'description' => 'Cut and sew one uniform piece to agreed design and measurements. Should be neatly finished and ready to wear before delivery. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price' => 4500,
            'estimated_hours' => 2,
            'requires_materials' => true,
        ],
        [
            'name' => 'Bulk (10+ pieces)',
            'description' => 'Cut and sew 10 or more uniform pieces to consistent design and measurements. All pieces should be neatly finished and uniform in appearance. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 40000,
            'estimated_hours' => 16,
            'requires_materials' => true,
        ],
        [
            'name' => 'School uniform set (shirt + trouser/skirt)',
            'description' => 'Cut and sew a full school uniform set including a shirt and trouser or skirt to agreed design. Should be neatly finished and ready to wear before delivery. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price' => 8000,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['hat-making-fascinators'] = [
        ['name' => 'Simple fila / fascinator', 'price' => 5000, 'estimated_hours' => 2],
        ['name' => 'Premium fascinator (embellished)', 'price' => 12000, 'estimated_hours' => 4],
        ['name' => 'Custom bridal hat', 'price' => 20000, 'estimated_hours' => 6],
    ];

    // -------------------------------------------------------------
    // EVENT SERVICES
    // -------------------------------------------------------------
    $this->tierMap['dj-services'] = [
        [
            'name' => 'Small event (4 hrs)',
            'description' => 'Provide DJ music and sound management for a small event lasting 4 hours. The DJ should arrive early to set up, play agreed genres, and keep the energy going throughout.',
            'price' => 60000,
            'estimated_hours' => 4,
            'requires_materials' => false,
        ],
        [
            'name' => 'Wedding / large event',
            'description' => 'Provide full DJ service for a wedding or large event lasting up to 8 hours. The DJ should coordinate with the event team, follow the programme, and manage the crowd energy throughout.',
            'price' => 175000,
            'estimated_hours' => 8,
            'requires_materials' => false,
        ],
        [
            'name' => 'House party (2-3 hrs)',
            'description' => 'Provide DJ music and sound for a house party lasting 2 to 3 hours. The DJ should play agreed vibes and keep the energy consistent throughout.',
            'price' => 35000,
            'estimated_hours' => 3,
            'requires_materials' => false,
        ],
        [
            'name' => 'Corporate event (half day)',
            'description' => 'Provide DJ service for a corporate event lasting about 5 hours. Music should suit the professional setting and the DJ should follow the event schedule closely.',
            'price' => 80000,
            'estimated_hours' => 5,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['mc-services'] = [
        [
            'name' => 'Small event',
            'description' => 'Host and anchor a small event for about 3 hours. The MC should manage the programme, engage the crowd, and keep transitions smooth throughout.',
            'price' => 40000,
            'estimated_hours' => 3,
            'requires_materials' => false,
        ],
        [
            'name' => 'Wedding / corporate',
            'description' => 'Host a full wedding or corporate event for about 6 hours. The MC should coordinate with the couple or event team, follow the programme, and deliver a memorable experience.',
            'price' => 125000,
            'estimated_hours' => 6,
            'requires_materials' => false,
        ],
        [
            'name' => 'Birthday / house party',
            'description' => 'Host a birthday or house party for about 2 hours. The MC should energise the crowd, manage the programme, and ensure a fun and flowing event.',
            'price' => 25000,
            'estimated_hours' => 2,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['event-decoration'] = [
        [
            'name' => 'Small party',
            'description' => 'Decorate a small event space with agreed theme, colours, and decor. Setup should be complete and the space looking festive before guests arrive. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price' => 50000,
            'estimated_hours' => 6,
            'requires_materials' => true,
        ],
        [
            'name' => 'Wedding decoration',
            'description' => 'Fully decorate a wedding venue to agreed theme and design including draping, floral arrangements, centrepieces, and aisle setup. This is a large job that spans more than a day. This service will likely require extra materials from the market.',
            'price' => 250000,
            'estimated_hours' => 16,
            'requires_materials' => true,
        ],
        [
            'name' => 'Birthday balloon & backdrop setup',
            'description' => 'Set up a balloon arrangement and themed backdrop for a birthday event. Should be fully installed and photo-ready before guests arrive. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price' => 25000,
            'estimated_hours' => 3,
            'requires_materials' => true,
        ],
        [
            'name' => 'Outdoor canopy + chair arrangement',
            'description' => 'Set up an outdoor canopy and arrange chairs to agreed layout for an event. Should be fully installed and tidy before guests arrive. Expected to take about 5 hours. This service will likely require extra materials from the market.',
            'price' => 40000,
            'estimated_hours' => 5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['event-planning-coordination'] =  [
        [
            'name'               => 'Event consultation session',
            'description'        => 'A focused one-on-one planning session to map out your event timeline, vendor checklist, and budget plan. Suitable for birthdays, owambe, and small gatherings. Planner delivers a written run-of-show and vendor recommendation list. Expected to take about 2 hours. No materials required.',
            'price'              => 8000,
            'estimated_hours'    => 2,
            'requires_materials' => false,
        ],
        [
            'name'               => 'Small event coordination',
            'description'        => 'Full on-the-day coordination for intimate events of up to 50 guests. Covers vendor follow-up, setup supervision, timeline management, and guest flow. Planner arrives 2 hours before the event starts and stays until wrap-up. Expected to take about 8 hours. No materials required.',
            'price'              => 25000,
            'estimated_hours'    => 8,
            'requires_materials' => false,
        ],
        [
            'name'               => 'Mid-size event coordination',
            'description'        => 'Full coordination for birthday parties, introduction ceremonies, and corporate events between 50 and 150 guests. Includes one pre-event planning meeting, vendor coordination, décor supervision, and complete on-the-day management from setup to closeout. Expected to take about 10 hours across pre-event meeting and event day. This service will likely require stationery and coordination materials.',
            'price'              => 50000,
            'estimated_hours'    => 10,
            'requires_materials' => true,
        ],
        [
            'name'               => 'Full wedding coordination',
            'description'        => 'Comprehensive coordination package covering traditional introduction and white wedding ceremonies. Includes bridal party management, vendor supervision, timeline execution, and post-event wrap-up. Planner works across rehearsal day and both ceremony days. Expected to take about 24 hours total across all days. This service will require printed signage, stationery, and coordination materials.',
            'price'              => 120000,
            'estimated_hours'    => 24,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['live-band-performance'] = [

        [
            'name'               => 'Mini live band',
            'description'        => 'A small live band of 2 to 3 musicians performing for 2 hours. Suitable for intimate dinners, house parties, and small birthday gatherings. Band provides their own instruments. Customer is responsible for providing a clear performance space. Expected to take about 2 hours. No materials required from customer.',
            'price'              => 25000,
            'estimated_hours'    => 2,
            'requires_materials' => false,
        ],
        [
            'name'               => 'Standard live band',
            'description'        => 'A full live band of 4 to 6 musicians performing for up to 4 hours. Covers highlife, afrobeats, fuji, and contemporary Nigerian music. Suitable for birthday parties, owambe, and naming ceremonies. Band brings instruments and a basic sound system. Expected to take about 5 hours including setup. No materials required from customer.',
            'price'              => 40000,
            'estimated_hours'    => 5,
            'requires_materials' => false,
        ],
        [
            'name'               => 'Full event live band',
            'description'        => 'A complete live band performance for weddings, large owambe parties, and corporate events. Band of 6 or more musicians with full sound setup, backup equipment, and a dedicated sound engineer. Performs across multiple sets throughout the day with short breaks. Expected to take about 8 hours including setup and breakdown. Band will require a dedicated power source on site.',
            'price'              => 80000,
            'estimated_hours'    => 8,
            'requires_materials' => true,
        ],
        [
            'name'               => 'Fuji or juju specialist band',
            'description'        => 'Specialist traditional Nigerian music performance featuring fuji or juju genre musicians for cultural celebrations, traditional weddings, and owambe parties. Includes full band with talking drum, sekere, and lead vocalist. Performs across the full event duration. Expected to take about 8 hours. This service will require a dedicated power source and open performance area.',
            'price'              => 100000,
            'estimated_hours'    => 8,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['sound-system-setup'] = [
        [
            'name'             => 'Small system',
            'description'      => 'Set up a small sound system for an event including speakers, mixer, and microphone. Artisan is expected to test all equipment and ensure clear sound before the event begins. Expected to take about 2 hours.',
            'price'            => 22500,
            'estimated_hours'  => 2,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Full PA system',
            'description'      => 'Set up a full PA sound system for a large event including main speakers, subwoofers, monitors, and mixing desk. Artisan is expected to carry out a full sound check and deliver clear, balanced audio throughout. Expected to take about 4 hours.',
            'price'            => 60000,
            'estimated_hours'  => 4,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Microphone + speaker (basic event)',
            'description'      => 'Set up a basic microphone and speaker for a small gathering or presentation. Artisan is expected to test sound levels and confirm clear audio before the event starts. Expected to take about 1.5 hours.',
            'price'            => 15000,
            'estimated_hours'  => 1.5,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['singing-ushering-services'] = [
        [
            'name'             => 'Ushering (per person/day)',
            'description'      => 'Provide professional ushering at an event for a full day of about 6 hours. Artisan is expected to be neatly dressed, guide guests to their seats, manage queues, and remain attentive and helpful throughout.',
            'price'            => 6000,
            'estimated_hours'  => 6,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Live singing (per performance)',
            'description'      => 'Deliver a live singing performance for one set at an event. Artisan is expected to arrive rehearsed, perform confidently, and engage the audience. Expected duration is about 1 hour.',
            'price'            => 40000,
            'estimated_hours'  => 1,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Choir / group performance (5 persons)',
            'description'      => 'Deliver a live choir or group musical performance. Artisan is expected to coordinate all 5 performers, arrive fully rehearsed, and deliver a polished group performance. Expected to take about 2 hours.',
            'price'            => 80000,
            'estimated_hours'  => 2,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Protocol / event coordination',
            'description'      => 'Manage event protocol and coordination including guest management, programme flow, and vendor liaison for about 6 hours. Artisan is expected to stay on top of the programme and ensure the event runs smoothly throughout.',
            'price'            => 30000,
            'estimated_hours'  => 6,
            'requires_materials' => false,
        ],
    ];

    // -------------------------------------------------------------
    // PHOTOGRAPHY & VIDEO
    // -------------------------------------------------------------
    $this->tierMap['portrait-photography'] = [
        [
            'name'             => 'Studio session (1 hr)',
            'description'      => 'Photograph the customer in a studio setting for 1 hour. Artisan is expected to direct poses, shoot a variety of angles, edit, and deliver the agreed number of images.',
            'price'            => 12500,
            'estimated_hours'  => 1,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Outdoor session',
            'description'      => 'Photograph the customer at an outdoor location for up to 2 hours. Artisan is expected to scout the best angles, direct the customer, and deliver edited images within the agreed timeframe.',
            'price'            => 25000,
            'estimated_hours'  => 2,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Product photography (10 items)',
            'description'      => 'Photograph 10 products for commercial use. Artisan is expected to shoot each item cleanly with consistent lighting and deliver edited images ready for use. Expected to take about 2 hours.',
            'price'            => 20000,
            'estimated_hours'  => 2,
            'requires_materials' => false,
        ],
        [
            'name'             => 'LinkedIn / CV headshot session',
            'description'      => 'Photograph the customer for a professional headshot suitable for LinkedIn or a CV. Artisan is expected to guide posture and expression and deliver a clean, professional edited image. Expected to take about 1 hour.',
            'price'            => 10000,
            'estimated_hours'  => 1,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['event-photography'] = [
        [
            'name'             => 'Small event (2 hrs)',
            'description'      => 'Cover a small event for 2 hours. Artisan is expected to capture all key moments, guests, and highlights and deliver a set of edited images within the agreed timeframe.',
            'price'            => 35000,
            'estimated_hours'  => 2,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Full day wedding',
            'description'      => 'Cover a full wedding day for up to 8 hours from preparation to reception. Artisan is expected to capture all events, deliver a full set of edited images, and represent the day completely. This is a full day of work.',
            'price'            => 175000,
            'estimated_hours'  => 8,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Birthday party (3 hrs)',
            'description'      => 'Cover a birthday party for 3 hours. Artisan is expected to capture all key moments, guests, and decor and deliver edited images promptly.',
            'price'            => 45000,
            'estimated_hours'  => 3,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Corporate event (half day)',
            'description'      => 'Cover a corporate event for up to 4 hours. Artisan is expected to photograph speakers, activities, and attendees professionally and deliver edited images.',
            'price'            => 70000,
            'estimated_hours'  => 4,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['passport-photograph'] = [
        [
            'name'             => 'Digital + 4 prints',
            'description'      => 'Take a passport photograph, edit to the required specification, and deliver a digital copy plus 4 printed copies. Artisan is expected to ensure the photo meets official ID or passport standards. Expected to take about 30 minutes. This service will likely require extra materials from the market.',
            'price'            => 1750,
            'estimated_hours'  => 0.5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['event-videography'] = [
        [
            'name'             => 'Small event (2 hrs)',
            'description'      => 'Film a small event for 2 hours. Artisan is expected to capture all key moments and deliver an edited video within the agreed timeframe.',
            'price'            => 45000,
            'estimated_hours'  => 2,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Full day wedding',
            'description'      => 'Film a full wedding day for up to 8 hours from preparation to reception. Artisan is expected to cover all events and deliver a full edited wedding film. This is a full day of work.',
            'price'            => 225000,
            'estimated_hours'  => 8,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Drone aerial coverage (per session)',
            'description'      => 'Provide drone aerial footage of an event or location during one session. Artisan is expected to fly legally, capture quality aerial shots, and deliver edited footage. Expected to take about 2 hours.',
            'price'            => 50000,
            'estimated_hours'  => 2,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Short promo / social media video',
            'description'      => 'Film and produce a short promotional or social media video. Artisan is expected to direct, film, and deliver an edited video ready to post. Expected to take about 3 hours on the day.',
            'price'            => 35000,
            'estimated_hours'  => 3,
            'requires_materials' => false,
        ],
    ];
    // -------------------------------------------------------------
    // PRINTING & FRAMING
    // -------------------------------------------------------------
    $this->tierMap['digital-document-printing'] = [
        [
            'name'             => 'Small (1-50 copies)',
            'description'      => 'Print 1 to 50 copies of a document. Artisan is expected to confirm print quality before delivery and ensure all pages are clear and correctly ordered. Expected to take about 30 minutes. This service will likely require extra materials from the market.',
            'price'            => 2000,
            'estimated_hours'  => 0.5,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Medium (50-200 copies)',
            'description'      => 'Print 50 to 200 copies of a document. Artisan is expected to confirm quality on the first run and ensure all prints are clear and properly collated. Expected to take about 1.5 hours. This service will likely require extra materials from the market.',
            'price'            => 5000,
            'estimated_hours'  => 1.5,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Large (200-500 copies)',
            'description'      => 'Print 200 to 500 copies of a document. Artisan is expected to manage print quality throughout and deliver all copies neatly collated. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price'            => 12000,
            'estimated_hours'  => 3,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Bulk (500+ copies)',
            'description'      => 'Print 500 or more copies in bulk. Artisan is expected to maintain consistent quality throughout the full run and deliver all copies in order. Expected to take about 5 hours. This service will likely require extra materials from the market.',
            'price'            => 25000,
            'estimated_hours'  => 5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['large-format-printing'] = [
        [
            'name'             => 'Small banner (3x4 ft)',
            'description'      => 'Print a 3 by 4 foot banner. Artisan is expected to confirm file quality before printing and deliver a clean, vibrant print ready for display. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price'            => 4500,
            'estimated_hours'  => 1,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Medium banner (4x8 ft)',
            'description'      => 'Print a 4 by 8 foot banner. Artisan is expected to confirm the design is print-ready and deliver a sharp, well-finished print. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price'            => 9000,
            'estimated_hours'  => 2,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Large banner (6x12 ft)',
            'description'      => 'Print a 6 by 12 foot large format banner. Artisan is expected to deliver a sharp full-colour print suitable for outdoor or indoor display. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price'            => 16500,
            'estimated_hours'  => 3,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Multiple banners (3+)',
            'description'      => 'Print 3 or more banners of agreed sizes. Artisan is expected to maintain consistent quality across all prints and deliver all banners ready for use. Expected to take about 5 hours. This service will likely require extra materials from the market.',
            'price'            => 27500,
            'estimated_hours'  => 5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['screen-printing'] = [
        [
            'name'             => 'Small run (10-20 pieces)',
            'description'      => 'Screen print 10 to 20 garments or fabric pieces with an agreed design. Artisan is expected to set up screens, print consistently, and allow pieces to cure fully before delivery. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price'            => 17500,
            'estimated_hours'  => 4,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Medium run (50 pieces)',
            'description'      => 'Screen print 50 pieces with an agreed design. Artisan is expected to maintain consistent print quality and colour across all items. Expected to take about 8 hours — a full day. This service will likely require extra materials from the market.',
            'price'            => 40000,
            'estimated_hours'  => 8,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Large run (100+ pieces)',
            'description'      => 'Screen print 100 or more pieces with an agreed design. Artisan is expected to deliver consistent quality prints across the full run. This is a large job that will be completed across multiple days. This service will likely require extra materials from the market.',
            'price'            => 70000,
            'estimated_hours'  => 14,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['photocopy-lamination-id-card'] = [
        [
            'name'             => 'Small (1-20 copies)',
            'description'      => 'Photocopy, laminate, or produce ID cards for 1 to 20 items. Artisan is expected to confirm quality and deliver all items clean and ready. Expected to take about 30 minutes. This service will likely require extra materials from the market.',
            'price'            => 1500,
            'estimated_hours'  => 0.5,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Medium (20-100 copies)',
            'description'      => 'Photocopy, laminate, or produce 20 to 100 ID cards or copies. Artisan is expected to maintain consistent quality throughout. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price'            => 3000,
            'estimated_hours'  => 1,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Bulk (100+ copies)',
            'description'      => 'Photocopy, laminate, or produce 100 or more ID cards or copies. Artisan is expected to maintain quality across the full batch and deliver all items in order. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price'            => 6000,
            'estimated_hours'  => 2,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['binding-finishing'] = [
        [
            'name'             => 'Single document (spiral)',
            'description'      => 'Bind a single document with spiral or comb binding. Artisan is expected to punch, align, and bind neatly with a clean cover and back. Expected to take about 30 minutes. This service will likely require extra materials from the market.',
            'price'            => 2000,
            'estimated_hours'  => 0.5,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Bulk (5-10 documents)',
            'description'      => 'Bind 5 to 10 documents. Artisan is expected to bind each one neatly and consistently with covers properly aligned. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price'            => 6000,
            'estimated_hours'  => 2,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Project / thesis (multiple copies)',
            'description'      => 'Bind multiple copies of a project or thesis. Artisan is expected to ensure all copies are neatly bound with correct covers, spines, and page order. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price'            => 12000,
            'estimated_hours'  => 4,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['vinyl-wall-decal-printing'] = [
        [
            'name'             => 'Small decal (1-2 sq ft)',
            'description'      => 'Print and apply a small vinyl decal of 1 to 2 square feet. Artisan is expected to apply bubble-free with clean edges. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price'            => 3500,
            'estimated_hours'  => 1,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Medium wall (10 sq ft)',
            'description'      => 'Print and apply a vinyl wall graphic of up to 10 square feet. Artisan is expected to apply evenly without bubbles or misalignment and leave clean trimmed edges. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price'            => 13500,
            'estimated_hours'  => 3,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Full wall / shop branding',
            'description'      => 'Print and apply full wall or shop branding vinyl across a large surface. Artisan is expected to install all panels aligned, bubble-free, and neatly trimmed throughout. Expected to take about 8 hours — a full day. This service will likely require extra materials from the market.',
            'price'            => 40000,
            'estimated_hours'  => 8,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['picture-canvas-photo-framing'] = [
        [
            'name'             => 'Small (A4/A3)',
            'description'      => 'Frame a small A4 or A3 picture or photo. Artisan is expected to fit the image correctly, secure the backing neatly, and deliver ready to hang or display. Expected to take about 1.5 hours. This service will likely require extra materials from the market.',
            'price'            => 3000,
            'estimated_hours'  => 1.5,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Medium (20x24 inch)',
            'description'      => 'Frame a medium 20 by 24 inch picture or canvas. Artisan is expected to fit, secure, and deliver or hang the completed frame. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price'            => 6000,
            'estimated_hours'  => 3,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Large (30x40 inch and above)',
            'description'      => 'Frame a large print or canvas of 30 by 40 inches or bigger. Artisan is expected to handle the frame carefully, fit the image securely, and deliver or hang as agreed. Expected to take about 5 hours. This service will likely require extra materials from the market.',
            'price'            => 12000,
            'estimated_hours'  => 5,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Canvas stretching only',
            'description'      => 'Stretch a canvas print over a wooden frame. Artisan is expected to pull the canvas evenly on all sides, staple securely at the back, and leave the front surface taut and crease-free. Expected to take about 2 hours.',
            'price'            => 4000,
            'estimated_hours'  => 2,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['certificate-document-framing'] = [
        [
            'name'             => 'Single certificate (A4)',
            'description'      => 'Frame a single A4 certificate or document. Artisan is expected to fit neatly, secure the backing, and deliver or mount ready to display. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price'            => 3000,
            'estimated_hours'  => 1,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Multiple (3-5 certificates)',
            'description'      => 'Frame 3 to 5 certificates or documents. Artisan is expected to frame each one consistently and deliver or hang all as agreed. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price'            => 8000,
            'estimated_hours'  => 3,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Bulk (10+ certificates)',
            'description'      => 'Frame 10 or more certificates or documents. Artisan is expected to maintain consistent quality across all frames and deliver within the agreed timeline. Expected to take about 5 hours. This service will likely require extra materials from the market.',
            'price'            => 18000,
            'estimated_hours'  => 5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['mirror-framing-installation'] = [
        [
            'name'             => 'Small mirror (up to 2 ft)',
            'description'      => 'Frame and install a small mirror of up to 2 feet. Artisan is expected to fit the frame securely around the mirror and mount it safely and level on the wall. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price'            => 6000,
            'estimated_hours'  => 3,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Medium mirror (3-5 ft)',
            'description'      => 'Frame and install a medium mirror of 3 to 5 feet. Artisan is expected to secure the frame, mount safely, and confirm the mirror is level and stable. Expected to take about 5 hours. This service will likely require extra materials from the market.',
            'price'            => 12000,
            'estimated_hours'  => 5,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Large / wall mirror',
            'description'      => 'Frame and install a large or wall-length mirror. Artisan is expected to handle with care, mount securely to the wall, and confirm it is level and safe before leaving. Expected to take about 8 hours — a full day. This service will likely require extra materials from the market.',
            'price'            => 25000,
            'estimated_hours'  => 8,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['event-signage-framing'] = [
        [
            'name'             => 'Single welcome board',
            'description'      => 'Produce and set up a single welcome board for an event. Artisan is expected to deliver and position the board correctly before guests arrive. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price'            => 8000,
            'estimated_hours'  => 3,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Set (welcome board + table plan + easel)',
            'description'      => 'Produce and set up a welcome board, table plan, and easel stand for an event. Artisan is expected to deliver all items and position them correctly before the event begins. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price'            => 20000,
            'estimated_hours'  => 6,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Full event package',
            'description'      => 'Produce and install a full set of event signage covering welcome boards, table numbers, menus, and all other agreed items. This is a large job that will be completed across multiple days. This service will likely require extra materials from the market.',
            'price'            => 50000,
            'estimated_hours'  => 12,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['frame-repair-glass-replacement'] = [
        [
            'name'             => 'Glass replacement (small)',
            'description'      => 'Remove broken glass from a small frame and replace with new glass. Artisan is expected to fit the new glass cleanly, secure the backing, and return the frame intact. Expected to take about 30 minutes. This service will likely require extra materials from the market.',
            'price'            => 2000,
            'estimated_hours'  => 0.5,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Glass replacement (large)',
            'description'      => 'Replace the glass in a large frame. Artisan is expected to handle the glass safely, fit it correctly, and return the frame in good condition. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price'            => 4000,
            'estimated_hours'  => 1,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Full frame repair + glass',
            'description'      => 'Repair a damaged frame and replace the glass. Artisan is expected to fix any structural damage, fit the new glass, and return the frame looking as good as possible. Expected to take about 1.5 hours. This service will likely require extra materials from the market.',
            'price'            => 5000,
            'estimated_hours'  => 1.5,
            'requires_materials' => true,
        ],
    ];

    // ==================== CREATIVE ARTS & MEDIA ====================
    $this->tierMap['custom-illustration-portrait'] = [
        [
            'name' => 'Digital portrait (headshot)',
            'description' => 'Detailed digital illustration from a photo, delivered as a high‑res file.',
            'price' => 8000,
            'estimated_hours' => 3,
            'requires_materials' => false,
        ],
        [
            'name' => 'Hand‑drawn portrait (A4)',
            'description' => 'Pencil or charcoal portrait on A4 paper. Can be framed later.',
            'price' => 12000,
            'estimated_hours' => 5,
            'requires_materials' => false,
        ],
        [
            'name' => 'Full‑body / family illustration',
            'description' => 'Digital or hand‑drawn full‑body illustration of up to 4 people.',
            'price' => 25000,
            'estimated_hours' => 8,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['graphic-design'] = [
        [
            'name' => 'Single design (flyer/social media)',
            'description' => 'Design one flyer or social media post. You provide the content; we deliver a print‑ready file or PNG.',
            'price' => 5000,
            'estimated_hours' => 2,
            'requires_materials' => false,
        ],
        [
            'name' => 'Flyer + matching banner',
            'description' => 'A coordinated flyer and banner design for an event or promotion. Print‑ready files delivered.',
            'price' => 12000,
            'estimated_hours' => 4,
            'requires_materials' => false,
        ],
        [
            'name' => 'Full branding package',
            'description' => 'Logo, business card, letterhead, and social media cover. Perfect for a new business launch.',
            'price' => 30000,
            'estimated_hours' => 10,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['voice-over-recording'] = [
        [
            'name' => 'Short script (30 secs)',
            'description' => 'Professional recording of up to 30 seconds, cleaned and delivered as MP3/WAV.',
            'price' => 5000,
            'estimated_hours' => 1,
            'requires_materials' => false,
        ],
        [
            'name' => 'Medium script (1‑2 mins)',
            'description' => 'Voice‑over for adverts, church announcements, or radio. Noise‑reduced, ready to use.',
            'price' => 12000,
            'estimated_hours' => 2,
            'requires_materials' => false,
        ],
        [
            'name' => 'Long script (5 mins) with basic editing',
            'description' => 'Up to 5 minutes of narration with light background music and basic editing.',
            'price' => 25000,
            'estimated_hours' => 4,
            'requires_materials' => false,
        ],
    ];
   
    $this->tierMap['video-editing'] = [
        [
            'name'             => 'Basic edit (social media)',
            'description'      => 'Edit raw footage into a short clean social media video. Artisan is expected to cut, add music or captions if agreed, and deliver a ready-to-post video. Expected to take about 2 hours.',
            'price'            => 12500,
            'estimated_hours'  => 2,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Full wedding film',
            'description'      => 'Edit a full wedding day\'s footage into a polished wedding film. Artisan is expected to tell the story of the day with music, highlights, and full ceremony coverage. This is a large job that will be completed across multiple days.',
            'price'            => 90000,
            'estimated_hours'  => 16,
            'requires_materials' => false,
        ],
        [
            'name'             => 'YouTube / content video edit',
            'description'      => 'Edit a YouTube or content creator video with cuts, transitions, graphics, and music as agreed. Artisan is expected to deliver a polished, engaging video ready to upload. Expected to take about 4 hours.',
            'price'            => 20000,
            'estimated_hours'  => 4,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Corporate promo edit',
            'description'      => 'Edit raw footage into a professional corporate promotional video with titles, music, and smooth transitions. Artisan is expected to deliver a clean branded video within the agreed timeframe. Expected to take about 8 hours — a full day.',
            'price'            => 40000,
            'estimated_hours'  => 8,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['calligraphy-hand-lettering'] = [
        [
            'name' => 'Single name / quote',
            'description' => 'One name or short quote (up to 10 words) in elegant calligraphy.',
            'price' => 3000,
            'estimated_hours' => 1,
            'requires_materials' => false,
        ],
        [
            'name' => 'Wedding invitation set (10 pieces)',
            'description' => 'Hand‑lettered envelopes or invitation cards for a special touch.',
            'price' => 15000,
            'estimated_hours' => 4,
            'requires_materials' => false,
        ],
        [
            'name' => 'Event signage / full design',
            'description' => 'Large calligraphy board for welcome signs, menus, or seating charts.',
            'price' => 25000,
            'estimated_hours' => 6,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['tie-dye-design'] = [
        [
            'name' => 'Small fabric (2 yards)',
            'description' => 'Hand‑dyed adire on 2 yards of cotton fabric. Unique pattern.',
            'price' => 8000,
            'estimated_hours' => 4,
            'requires_materials' => true,
        ],
        [
            'name' => 'Medium (5 yards)',
            'description' => '5 yards of adire fabric, suitable for a top and wrapper.',
            'price' => 15000,
            'estimated_hours' => 7,
            'requires_materials' => true,
        ],
        [
            'name' => 'Large (10 yards)',
            'description' => '10 yards for a full outfit or multiple pieces. Complex pattern.',
            'price' => 25000,
            'estimated_hours' => 12,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['beadwork-jewellery-making'] = [
        [
            'name' => 'Single waist bead / bracelet',
            'description' => 'Hand‑strung waist bead or simple bracelet with your choice of colours.',
            'price' => 3000,
            'estimated_hours' => 1.5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Coral bead set (necklace + earrings)',
            'description' => 'Traditional coral bead set suitable for weddings and chieftaincy.',
            'price' => 12000,
            'estimated_hours' => 5,
            'requires_materials' => true,
        ],
        [
            'name' => 'Bridal bead set (full)',
            'description' => 'Complete bridal bead set: necklace, earrings, bracelet, and waist beads.',
            'price' => 25000,
            'estimated_hours' => 10,
            'requires_materials' => true,
        ],
    ];


    // -------------------------------------------------------------
    // TECH & SUPPORT
    // -------------------------------------------------------------
    $this->tierMap['phone-repair'] = [
        [
            'name'             => 'Screen replacement (budget)',
            'description'      => 'Replace a cracked or damaged phone screen. Artisan is expected to disassemble carefully, fit the replacement screen, and test touch and display fully before returning the device. Expected to take about 1.5 hours. This service will likely require extra materials from the market.',
            'price'            => 17500,
            'estimated_hours'  => 1.5,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Battery replacement',
            'description'      => 'Replace a degraded or swollen phone battery. Artisan is expected to open the device safely, fit the new battery, and confirm the phone charges and holds power correctly. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price'            => 9000,
            'estimated_hours'  => 1,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Charging port fix',
            'description'      => 'Repair or replace a faulty charging port. Artisan is expected to test charging firmly after repair and confirm a secure connection. Expected to take about 1.5 hours. This service will likely require extra materials from the market.',
            'price'            => 11000,
            'estimated_hours'  => 1.5,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Speaker / microphone repair',
            'description'      => 'Diagnose and repair a faulty phone speaker or microphone. Artisan is expected to replace the defective component and test audio quality fully before returning the device. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price'            => 8000,
            'estimated_hours'  => 1,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Water damage repair',
            'description'      => 'Disassemble a water-damaged phone, clean and dry all components, replace any damaged parts, and reassemble. Artisan is expected to test the device fully before returning it. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price'            => 20000,
            'estimated_hours'  => 3,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['internet-wifi-setup'] = [
        [
            'name'             => 'Router configuration',
            'description'      => 'Configure a router for home or office internet access. Artisan is expected to set up the network name and password, test speeds, and ensure all connected devices can browse. Expected to take about 1 hour.',
            'price'            => 5500,
            'estimated_hours'  => 1,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Whole home WiFi setup',
            'description'      => 'Set up WiFi coverage throughout an entire home including router placement, configuration, and signal testing. Artisan is expected to confirm strong signal in all rooms before leaving. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price'            => 17500,
            'estimated_hours'  => 3,
            'requires_materials' => true,
        ],
        [
            'name'             => 'WiFi extender / mesh setup',
            'description'      => 'Install and configure a WiFi extender or mesh node to improve coverage in weak signal areas. Artisan is expected to position for best performance and test before leaving. Expected to take about 1.5 hours. This service will likely require extra materials from the market.',
            'price'            => 10000,
            'estimated_hours'  => 1.5,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Office LAN / network cabling',
            'description'      => 'Install network cabling and configure a local area network for an office. Artisan is expected to run cables neatly, terminate all ports, and test connectivity on every workstation. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price'            => 35000,
            'estimated_hours'  => 6,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['smart-tv-installation'] = [
        [
            'name'             => 'Wall mount + setup',
            'description'      => 'Mount a TV on the wall and set it up including connecting all cables and configuring inputs. Artisan is expected to ensure the mount is level, cables are managed neatly, and the TV is fully working. Expected to take about 1.5 hours. This service will likely require extra materials from the market.',
            'price'            => 9000,
            'estimated_hours'  => 1.5,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Soundbar + TV setup',
            'description'      => 'Set up a TV and soundbar together including connecting all cables, configuring audio output, and testing sound. Artisan is expected to leave both devices working correctly together. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price'            => 12000,
            'estimated_hours'  => 2,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Home theatre system setup',
            'description'      => 'Set up a full home theatre system including TV, receiver, surround speakers, and subwoofer. Artisan is expected to connect all components, configure audio channels, and test full surround sound. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price'            => 20000,
            'estimated_hours'  => 3,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['software-os-installation'] = [
        [
            'name'             => 'Windows / macOS install',
            'description'      => 'Install or reinstall a Windows or macOS operating system on a laptop or desktop. Artisan is expected to set up the OS, install all necessary drivers, and confirm all hardware works correctly. Expected to take about 1.5 hours. This service will likely require extra materials from the market.',
            'price'            => 5000,
            'estimated_hours'  => 1.5,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Software suite (Office, etc.)',
            'description'      => 'Install an agreed software suite such as Microsoft Office or similar productivity tools. Artisan is expected to install, activate, and confirm all applications open and run correctly. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price'            => 3000,
            'estimated_hours'  => 1,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Antivirus setup + system cleanup',
            'description'      => 'Install antivirus software, run a full system scan, remove threats and junk files, and leave the device running faster and protected. Artisan is expected to confirm the system is clean and protected before leaving. Expected to take about 1.5 hours. This service will likely require extra materials from the market.',
            'price'            => 5000,
            'estimated_hours'  => 1.5,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['phone-flashing-data-recovery'] = [
        [
            'name'             => 'Flashing / unlock',
            'description'      => 'Flash or unlock a phone to resolve software issues or remove carrier restrictions. Artisan is expected to back up available data, flash the correct firmware, and test the device before returning it. Expected to take about 1.5 hours. This service will likely require extra materials from the market.',
            'price'            => 6000,
            'estimated_hours'  => 1.5,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Data recovery (basic)',
            'description'      => 'Attempt to recover lost data from a phone using recovery tools. Artisan is expected to use appropriate software, recover as much data as possible, and transfer it to the customer. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price'            => 12500,
            'estimated_hours'  => 2,
            'requires_materials' => true,
        ],
        [
            'name'             => 'iCloud / Google account unlock',
            'description'      => 'Bypass or remove a locked iCloud or Google account from a device. Artisan is expected to restore the device to a fully usable state and confirm all functions work. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price'            => 8000,
            'estimated_hours'  => 1,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['laptop-repair'] = [
        [
            'name'             => 'Diagnosis + minor fix',
            'description'      => 'Diagnose a laptop fault and carry out a minor repair on the spot. Artisan is expected to identify the issue, fix it, and test the laptop fully before returning it. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price'            => 9000,
            'estimated_hours'  => 2,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Screen / keyboard replacement',
            'description'      => 'Replace a damaged laptop screen or keyboard. Artisan is expected to disassemble carefully, fit the replacement correctly, and test all functions before returning the laptop. Expected to take about 3 hours. This service will likely require extra materials from the market.',
            'price'            => 25000,
            'estimated_hours'  => 3,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Motherboard repair',
            'description'      => 'Diagnose and repair a fault on the laptop motherboard. Artisan is expected to identify the faulty component, resolder or replace it, and test the laptop fully before returning it. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price'            => 37500,
            'estimated_hours'  => 4,
            'requires_materials' => true,
        ],
        [
            'name'             => 'RAM / SSD upgrade',
            'description'      => 'Upgrade the RAM or SSD storage on a laptop. Artisan is expected to fit the new component, boot the system, and confirm it is correctly recognised and working. Expected to take about 1 hour. This service will likely require extra materials from the market.',
            'price'            => 10000,
            'estimated_hours'  => 1,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Overheating / fan repair',
            'description'      => 'Open the laptop, clean out dust, replace thermal paste, and repair or replace the cooling fan. Artisan is expected to test temperatures after repair and confirm the laptop runs cool before returning it. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price'            => 12000,
            'estimated_hours'  => 2,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['cctv-installation'] = [
        [
            'name'             => '2 cameras',
            'description'      => 'Install 2 CCTV cameras including mounting, cable runs, DVR connection, and monitor setup. Artisan is expected to position cameras for maximum coverage and confirm all live feeds are recording before leaving. Expected to take about 6 hours. This service will likely require extra materials from the market.',
            'price'            => 55000,
            'estimated_hours'  => 6,
            'requires_materials' => true,
        ],
        [
            'name'             => '4 cameras',
            'description'      => 'Install 4 CCTV cameras including all mounting, cable runs, DVR, and monitor setup. Artisan is expected to confirm all 4 camera feeds are live and recording before leaving. Expected to take about 10 hours. This service will likely require extra materials from the market.',
            'price'            => 100000,
            'estimated_hours'  => 10,
            'requires_materials' => true,
        ],
        [
            'name'             => '8 cameras',
            'description'      => 'Install 8 CCTV cameras across a property including all mounting, cabling, DVR setup, and monitor configuration. Artisan is expected to confirm all feeds are live and recording. This is a large job that will be completed across multiple days. This service will likely require extra materials from the market.',
            'price'            => 195000,
            'estimated_hours'  => 16,
            'requires_materials' => true,
        ],
        [
            'name'             => 'IP / wireless camera setup (2 cams)',
            'description'      => 'Install 2 IP or wireless cameras and connect to the home network for remote viewing. Artisan is expected to mount, configure, and test cameras on the customer\'s phone app before leaving. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price'            => 45000,
            'estimated_hours'  => 4,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['satellite-dstv-installation'] = [
        [
            'name'             => 'New installation',
            'description'      => 'Install a new satellite or DStv dish including mounting, cable run to the decoder, and full setup. Artisan is expected to align the dish for a strong signal and confirm all channels are loading before leaving. Expected to take about 2 hours. This service will likely require extra materials from the market.',
            'price'            => 11000,
            'estimated_hours'  => 2,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Relocation / repair',
            'description'      => 'Relocate or repair an existing satellite dish and decoder. Artisan is expected to realign the dish, fix any cable issues, and confirm all channels load correctly before leaving. Expected to take about 1.5 hours. This service will likely require extra materials from the market.',
            'price'            => 5500,
            'estimated_hours'  => 1.5,
            'requires_materials' => true,
        ],
        [
            'name'             => 'Decoder pairing / smart card activation',
            'description'      => 'Pair a decoder with a smart card or activate a DStv subscription. Artisan is expected to confirm channels are loading correctly on all bouquets before leaving. Expected to take about 30 minutes.',
            'price'            => 3000,
            'estimated_hours'  => 0.5,
            'requires_materials' => false,
        ],
    ];

    // -------------------------------------------------------------
    // MOVING & LABOUR
    // -------------------------------------------------------------
    $this->tierMap['house-moving'] = [
        [
            'name'             => 'Studio / 1 bedroom',
            'description'      => 'Move all belongings from a studio or 1-bedroom home to a new location. Artisan is expected to pack carefully, load, transport, and unload all items. Expected to take about 4 hours.',
            'price'            => 35000,
            'estimated_hours'  => 4,
            'requires_materials' => false,
        ],
        [
            'name'             => '2-3 bedroom',
            'description'      => 'Move all belongings from a 2 to 3 bedroom home. Artisan is expected to handle all furniture and boxes with care, load, transport, and unload at the new location. Expected to take about 8 hours — a full day.',
            'price'            => 70000,
            'estimated_hours'  => 8,
            'requires_materials' => false,
        ],
        [
            'name'             => '4+ bedroom',
            'description'      => 'Move all belongings from a large 4 or more bedroom home. Artisan is expected to handle all items carefully and complete the full move. This is a large job that will be completed across multiple days.',
            'price'            => 135000,
            'estimated_hours'  => 16,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Office relocation (small)',
            'description'      => 'Relocate a small office including all desks, chairs, equipment, and files. Artisan is expected to handle all items carefully and set everything up at the new location as directed. This is a large job that will be completed across multiple days.',
            'price'            => 80000,
            'estimated_hours'  => 10,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['furniture-moving'] = [
        [
            'name'             => 'Single item',
            'description'      => 'Move a single piece of furniture from one location to another. Artisan is expected to handle the item carefully and position it correctly at the destination. Expected to take about 1 hour.',
            'price'            => 5500,
            'estimated_hours'  => 1,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Multiple items',
            'description'      => 'Move multiple pieces of furniture. Artisan is expected to handle all items with care, transport, and position each piece correctly at the destination. Expected to take about 4 hours.',
            'price'            => 22500,
            'estimated_hours'  => 4,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['loading-unloading'] = [
        [
            'name'             => 'Per hour (1 labourer)',
            'description'      => 'One labourer available for loading or unloading tasks for one hour. Artisan is expected to work continuously and handle all items with care throughout.',
            'price'            => 1750,
            'estimated_hours'  => 1,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Full truck',
            'description'      => 'Load or unload a full truck of goods or belongings. Artisan is expected to work efficiently, handle items with care, and complete the full task within about 3 hours.',
            'price'            => 11000,
            'estimated_hours'  => 3,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Container stuffing / destuffing',
            'description'      => 'Load goods into or remove goods from a shipping container. Artisan is expected to handle all items carefully, stack efficiently, and complete the job within about 5 hours.',
            'price'            => 25000,
            'estimated_hours'  => 5,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['general-labour'] = [
        [
            'name'             => 'Per hour',
            'description'      => 'One general labourer for any agreed physical task for one hour. Artisan is expected to work consistently and follow all instructions from the customer throughout.',
            'price'            => 1750,
            'estimated_hours'  => 1,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Half day (4 hrs)',
            'description'      => 'One general labourer for a half day of 4 hours. Artisan is expected to carry out all agreed physical tasks without extended breaks under the customer\'s direction.',
            'price'            => 6000,
            'estimated_hours'  => 4,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Full day (8 hrs)',
            'description'      => 'One general labourer for a full day of 8 hours. Artisan is expected to complete all agreed tasks within the day under the customer\'s direction.',
            'price'            => 11000,
            'estimated_hours'  => 8,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['site-cleanup'] = [
        [
            'name'             => 'Small site',
            'description'      => 'Clear and clean a small site after construction or renovation. Artisan is expected to remove all debris, sweep throughout, and leave the area tidy. Expected to take about 3 hours.',
            'price'            => 11000,
            'estimated_hours'  => 3,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Large construction site',
            'description'      => 'Clear and clean a large construction site. Artisan is expected to remove all debris, sweep the entire area, and leave the site in a clean condition. Expected to take about 8 hours — a full day.',
            'price'            => 35000,
            'estimated_hours'  => 8,
            'requires_materials' => false,
        ],
    ];

    // -------------------------------------------------------------
    // CASUAL SUPPORT
    // -------------------------------------------------------------
    $this->tierMap['market-errands'] = [
        [
            'name'             => 'Single errand',
            'description'      => 'Go to the market and purchase one agreed item or set of items. Artisan is expected to buy exactly what was requested, keep all receipts, and return promptly. Expected to take about 1 hour.',
            'price'            => 2500,
            'estimated_hours'  => 1,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Multiple errands',
            'description'      => 'Handle multiple market stops or purchases in one trip. Artisan is expected to buy all agreed items, keep all receipts, and return with everything in good condition. Expected to take about 3 hours.',
            'price'            => 6000,
            'estimated_hours'  => 3,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Weekly market run (groceries)',
            'description'      => 'Handle the weekly grocery or food market run. Artisan is expected to follow the provided list carefully, buy fresh items, and return with all goods in good condition. Expected to take about 4 hours. This service will likely require extra materials from the market.',
            'price'            => 10000,
            'estimated_hours'  => 4,
            'requires_materials' => true,
        ],
    ];

    $this->tierMap['security-guard'] = [
        [
            'name'             => 'Event (per shift)',
            'description'      => 'Provide security at an event for one shift of up to 8 hours. Artisan is expected to manage entry points, monitor the premises, and respond to any security concerns promptly and professionally.',
            'price'            => 11000,
            'estimated_hours'  => 8,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Compound (per night)',
            'description'      => 'Guard a residential or commercial compound overnight for up to 12 hours. Artisan is expected to remain alert throughout, patrol regularly, and report any incidents to the customer.',
            'price'            => 8500,
            'estimated_hours'  => 12,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Monthly compound security (live-in)',
            'description'      => 'Provide full-time live-in security for a compound across an entire month. Artisan is expected to be present, alert, and follow all security protocols set by the customer throughout.',
            'price'            => 80000,
            'estimated_hours'  => 200,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['errand-services'] = [
        [
            'name'             => 'Per errand',
            'description'      => 'Complete one agreed errand on behalf of the customer. Artisan is expected to carry out the task promptly, keep the customer informed, and confirm completion. Expected to take about 1 hour.',
            'price'            => 1750,
            'estimated_hours'  => 1,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Half day',
            'description'      => 'Handle multiple errands across a half day on behalf of the customer. Artisan is expected to complete all agreed tasks efficiently and report back on each one. Expected to take about 4 hours.',
            'price'            => 6000,
            'estimated_hours'  => 4,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Document delivery (within city)',
            'description'      => 'Pick up and deliver a document or package to an agreed location within the city. Artisan is expected to handle the item carefully, deliver within the agreed timeframe, and confirm delivery to the customer. Expected to take about 1.5 hours.',
            'price'            => 3000,
            'estimated_hours'  => 1.5,
            'requires_materials' => false,
        ],
    ];

    $this->tierMap['home-assistance-caregiving'] = [
        [
            'name'             => 'Half day (4 hrs)',
            'description'      => 'Provide 4 hours of general home assistance covering agreed tasks such as cooking, cleaning, or light errands. Artisan is expected to carry out all tasks to the customer\'s satisfaction within the 4 hours.',
            'price'            => 5500,
            'estimated_hours'  => 4,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Full day (8 hrs)',
            'description'      => 'Provide a full day of general home assistance for 8 hours. Artisan is expected to handle all agreed household tasks throughout the day under the customer\'s direction.',
            'price'            => 10500,
            'estimated_hours'  => 8,
            'requires_materials' => false,
        ],
        [
            'name'             => 'Weekly (5 days, daily visits)',
            'description'      => 'Visit the home every weekday for a week to provide agreed assistance. Artisan is expected to maintain a consistent standard across all 5 days and complete all agreed tasks on each visit.',
            'price'            => 45000,
            'estimated_hours'  => 40,
            'requires_materials' => false,
        ],
    ];

    // Content writing
$this->tierMap['content-writing'] = [
    [
        'name' => 'Short article (500 words)',
        'description' => 'Well‑researched blog post or website article, delivered as a document.',
        'price' => 6000,
        'estimated_hours' => 2,
        'requires_materials' => false,
    ],
    [
        'name' => 'In‑depth guide (1500 words)',
        'description' => 'Long‑form content with research, subheadings, and references.',
        'price' => 15000,
        'estimated_hours' => 5,
        'requires_materials' => false,
    ],
    [
        'name' => 'Website copy package (3 pages)',
        'description' => 'Home, About, Services – engaging copy for a small business site.',
        'price' => 25000,
        'estimated_hours' => 8,
        'requires_materials' => false,
    ],
];

// Copywriting
$this->tierMap['copywriting'] = [
    [
        'name' => 'Product description (per item)',
        'description' => 'Persuasive copy for one product, ideal for e‑commerce.',
        'price' => 4000,
        'estimated_hours' => 1,
        'requires_materials' => false,
    ],
    [
        'name' => 'Social media ad copy (1 post)',
        'description' => 'Attention‑grabbing text for a sponsored post.',
        'price' => 5000,
        'estimated_hours' => 1.5,
        'requires_materials' => false,
    ],
    [
        'name' => 'Sales landing page',
        'description' => 'Long‑form sales letter designed to convert visitors.',
        'price' => 30000,
        'estimated_hours' => 10,
        'requires_materials' => false,
    ],
];

// Brand strategy
$this->tierMap['brand-strategy'] = [
    [
        'name' => 'Starter Brand Kit',
        'description' => 'Brand name ideas, tagline, colour palette, and one‑page story.',
        'price' => 25000,
        'estimated_hours' => 6,
        'requires_materials' => false,
    ],
    [
        'name' => 'Professional Identity Guide',
        'description' => 'Full brand strategy document: mission, vision, audience personas, tone guidelines.',
        'price' => 60000,
        'estimated_hours' => 15,
        'requires_materials' => false,
    ],
];

// Photo editing & retouching
$this->tierMap['photo-editing-retouching'] = [
    [
        'name' => 'Basic edit (per photo)',
        'description' => 'Colour correction, cropping, and exposure adjustment.',
        'price' => 1500,
        'estimated_hours' => 0.5,
        'requires_materials' => false,
    ],
    [
        'name' => 'Advanced retouching (per photo)',
        'description' => 'Skin smoothing, object removal, background cleanup.',
        'price' => 5000,
        'estimated_hours' => 1.5,
        'requires_materials' => false,
    ],
    [
        'name' => 'Bulk editing (10 photos)',
        'description' => 'Basic edits for up to 10 event images.',
        'price' => 10000,
        'estimated_hours' => 3,
        'requires_materials' => false,
    ],
];

// Media Manager
$this->tierMap['media-manager'] = [
    [
        'name' => 'Weekly social media plan',
        'description' => '7 days of post ideas with captions and suggested visuals. Delivered as a document.',
        'price' => 8000,
        'estimated_hours' => 3,
        'requires_materials' => false,
    ],
    [
        'name' => 'Monthly content calendar',
        'description' => '30 days of themed posts, captions, hashtags, and best posting times.',
        'price' => 25000,
        'estimated_hours' => 10,
        'requires_materials' => false,
    ],
    [
        'name' => 'Quarterly content strategy',
        'description' => 'Full quarter roadmap with campaign ideas, audience insights, and monthly calendars.',
        'price' => 60000,
        'estimated_hours' => 25,
        'requires_materials' => false,
    ],
];

// Digital Marketer
$this->tierMap['digital-marketer'] = [
    [
        'name' => 'Marketing Snapshot',
        'description' => 'One‑page marketing strategy: target audience, key message, and recommended channels.',
        'price' => 10000,
        'estimated_hours' => 3,
        'requires_materials' => false,
    ],
    [
        'name' => 'Growth Roadmap',
        'description' => 'Detailed digital strategy with audience personas, competitor analysis, content pillars, and a 3‑month action plan.',
        'price' => 40000,
        'estimated_hours' => 12,
        'requires_materials' => false,
    ],
    [
        'name' => 'Full Launch Plan',
        'description' => 'Complete go‑to‑market plan including branding alignment, ad strategy outline, and measurement framework.',
        'price' => 80000,
        'estimated_hours' => 20,
        'requires_materials' => false,
    ],
];

// Presentation design
$this->tierMap['presentation-design'] = [
    [
        'name' => 'Pitch deck (up to 10 slides)',
        'description' => 'Professional investor or client slides with your content.',
        'price' => 15000,
        'estimated_hours' => 4,
        'requires_materials' => false,
    ],
    [
        'name' => 'Full presentation (up to 25 slides)',
        'description' => 'Comprehensive deck with charts, icons, and consistent styling.',
        'price' => 35000,
        'estimated_hours' => 10,
        'requires_materials' => false,
    ],
];

// Resume & CV writing
$this->tierMap['resume-cv-writing'] = [
    [
        'name' => 'Graduate / Entry‑level CV',
        'description' => 'One‑page CV and a matching cover letter.',
        'price' => 5000,
        'estimated_hours' => 2,
        'requires_materials' => false,
    ],
    [
        'name' => 'Professional CV upgrade',
        'description' => 'ATS‑optimised CV, LinkedIn profile rewrite, and cover letter.',
        'price' => 12000,
        'estimated_hours' => 4,
        'requires_materials' => false,
    ],
    [
        'name' => 'Executive career package',
        'description' => 'Full rebrand: CV, LinkedIn overhaul, and personal statement.',
        'price' => 25000,
        'estimated_hours' => 8,
        'requires_materials' => false,
    ],
];

// Animation & motion graphics
$this->tierMap['animation-motion-graphics'] = [
    [
        'name' => 'Logo animation (5 seconds)',
        'description' => 'Simple animated logo reveal for your brand.',
        'price' => 15000,
        'estimated_hours' => 4,
        'requires_materials' => false,
    ],
    [
        'name' => 'Explainer video (30 seconds)',
        'description' => 'Short animated explainer with provided voice‑over.',
        'price' => 50000,
        'estimated_hours' => 12,
        'requires_materials' => false,
    ],
    [
        'name' => 'Social media motion post (15 seconds)',
        'description' => 'Eye‑catching animated post for Instagram/TikTok.',
        'price' => 12000,
        'estimated_hours' => 3,
        'requires_materials' => false,
    ],
];

$this->tierMap['roofing-roof-repair'] = [
    [
        'name' => 'Minor repair (replace a few sheets)',
        'description' => 'Fix small leaks, replace up to 5 damaged roofing sheets.',
        'price' => 15000,
        'estimated_hours' => 4,
        'requires_materials' => true,
    ],
    [
        'name' => 'Partial roof repair',
        'description' => 'Replace rafters and sheets for one section of the roof.',
        'price' => 50000,
        'estimated_hours' => 8,
        'requires_materials' => true,
    ],
    [
        'name' => 'Full roof installation (small bungalow)',
        'description' => 'New timber roof structure with aluminium sheets, including ceiling noggins.',
        'price' => 200000,
        'estimated_hours' => 30,
        'requires_materials' => true,
    ],
];

$this->tierMap['lintel-formwork-installation'] = [
    [
        'name' => 'Single door/window lintel',
        'description' => 'Build wooden formwork and cast concrete lintel for one opening.',
        'price' => 8000,
        'estimated_hours' => 3,
        'requires_materials' => true,
    ],
    [
        'name' => 'Multiple openings (up to 5)',
        'description' => 'Formwork and casting for several doors/windows on one project.',
        'price' => 30000,
        'estimated_hours' => 12,
        'requires_materials' => true,
    ],
];

$this->tierMap['soakaway-cover-construction'] = [
    [
        'name' => 'Small cover (standard soakaway)',
        'description' => 'Reinforced concrete cover for a small domestic soakaway.',
        'price' => 20000,
        'estimated_hours' => 6,
        'requires_materials' => true,
    ],
    [
        'name' => 'Large septic tank slab',
        'description' => 'Heavy‑duty cover with inspection chamber for a septic tank.',
        'price' => 50000,
        'estimated_hours' => 12,
        'requires_materials' => true,
    ],
];

$this->tierMap['sales-assistance-casual'] = [
    [
        'name' => 'Weekly (6 days)',
        'description' => 'A dedicated sales assistant for your shop or business, working full days for one week. Helps with attending to customers, arranging products, and basic record keeping.',
        'price' => 15000,
        'estimated_hours' => 48,
        'requires_materials' => false,
    ],
    [
        'name' => 'Monthly (full-time)',
        'description' => 'Full‑time sales assistant for one month (Monday‑Saturday). Takes responsibility for daily shop operations under your supervision.',
        'price' => 50000,
        'estimated_hours' => 192,
        'requires_materials' => false,
    ],
];

$this->tierMap['office-assistance'] = [
    [
        'name' => 'Weekly (6 days)',
        'description' => 'A reliable office assistant for one week. Handles calls, filing, and walk‑in visitors under your direction.',
        'price' => 20000,
        'estimated_hours' => 48,
        'requires_materials' => false,
    ],
    [
        'name' => 'Monthly (full-time)',
        'description' => 'Full‑time office support for one month. Helps with day‑to‑day admin tasks, errands, and customer reception.',
        'price' => 60000,
        'estimated_hours' => 192,
        'requires_materials' => false,
    ],
];

// Wheel alignment & balancing
$this->tierMap['wheel-alignment-balancing'] = [
    [
        'name' => 'Front‑axle alignment only',
        'description' => 'Align the two front wheels of a saloon or SUV. Balancing excluded.',
        'price' => 4000,
        'estimated_hours' => 0.5,
        'requires_materials' => false,
    ],
    [
        'name' => 'Four‑wheel alignment',
        'description' => 'Align all four wheels; suitable for modern vehicles where rear alignment is adjustable.',
        'price' => 7000,
        'estimated_hours' => 1,
        'requires_materials' => false,
    ],
    [
        'name' => 'Alignment + all‑wheel balancing',
        'description' => 'Full alignment plus remove, balance, and refit all four wheels.',
        'price' => 12000,
        'estimated_hours' => 2,
        'requires_materials' => false,
    ],
];

// Car AC repair & gas refill
$this->tierMap['car-ac-repair-gas-refill'] = [
    [
        'name' => 'AC gas top‑up (R134a)',
        'description' => 'Recharge the AC system with refrigerant and check cooling performance.',
        'price' => 6000,
        'estimated_hours' => 1,
        'requires_materials' => true,
    ],
    [
        'name' => 'Leak detection & repair + regas',
        'description' => 'Find and fix a minor leak (hose/O‑ring), then evacuate and refill the system.',
        'price' => 15000,
        'estimated_hours' => 2.5,
        'requires_materials' => true,
    ],
    [
        'name' => 'Compressor replacement',
        'description' => 'Supply and fit a new AC compressor, including system flush and regas.',
        'price' => 50000,
        'estimated_hours' => 4,
        'requires_materials' => true,
    ],
];

// Brake repair & pad replacement
$this->tierMap['brake-repair-pad-replacement'] = [
    [
        'name' => 'Front brake pads replacement',
        'description' => 'Replace front brake pads on a standard saloon car. Includes light rotor inspection.',
        'price' => 5000,
        'estimated_hours' => 1,
        'requires_materials' => true,
    ],
    [
        'name' => 'Full brake pad set (front + rear)',
        'description' => 'Replace pads on all four wheels. Includes cleaning and brake fluid top‑up.',
        'price' => 10000,
        'estimated_hours' => 2,
        'requires_materials' => true,
    ],
    [
        'name' => 'Brake disc/pad overhaul (per axle)',
        'description' => 'Replace brake discs and pads on one axle. Price includes labour and basic parts.',
        'price' => 20000,
        'estimated_hours' => 3,
        'requires_materials' => true,
    ],
];

// Engine repair & overhaul
$this->tierMap['engine-repair-overhaul'] = [
    [
        'name' => 'Minor engine diagnostic & tune‑up',
        'description' => 'Scan for fault codes, replace spark plugs, oil, and filters. Ideal for routine performance drop.',
        'price' => 12000,
        'estimated_hours' => 3,
        'requires_materials' => true,
    ],
    [
        'name' => 'Top‑end overhaul (cylinder head)',
        'description' => 'Remove, repair, and refit cylinder head (gasket, valves). Includes machining if needed.',
        'price' => 80000,
        'estimated_hours' => 12,
        'requires_materials' => true,
    ],
    [
        'name' => 'Full engine rebuild',
        'description' => 'Complete engine disassembly, machining, parts replacement, and reassembly. Extensive job.',
        'price' => 250000,
        'estimated_hours' => 30,
        'requires_materials' => true,
    ],
];

// Suspension & shock absorber repair
$this->tierMap['suspension-shock-absorber-repair'] = [
    [
        'name' => 'Shock absorber replacement (single)',
        'description' => 'Replace one faulty shock absorber. Price includes labour and a standard replacement part.',
        'price' => 8000,
        'estimated_hours' => 1.5,
        'requires_materials' => true,
    ],
    [
        'name' => 'Front strut assembly replacement (pair)',
        'description' => 'Replace both front suspension struts, including alignment check.',
        'price' => 25000,
        'estimated_hours' => 3,
        'requires_materials' => true,
    ],
    [
        'name' => 'Full suspension overhaul (all corners)',
        'description' => 'Replace shocks, struts, bushings and perform wheel alignment.',
        'price' => 70000,
        'estimated_hours' => 8,
        'requires_materials' => true,
    ],
];

// Auto electrical repair
$this->tierMap['auto-electrical-repair'] = [
    [
        'name' => 'Battery & charging system check',
        'description' => 'Test battery health, alternator output, and starter. Includes terminal cleaning.',
        'price' => 3000,
        'estimated_hours' => 0.5,
        'requires_materials' => false,
    ],
    [
        'name' => 'Wiring repair (single circuit)',
        'description' => 'Trace and repair a specific fault (e.g., non‑working headlight, power window).',
        'price' => 5000,
        'estimated_hours' => 1.5,
        'requires_materials' => true,
    ],
    [
        'name' => 'Full vehicle electrical diagnostic',
        'description' => 'Comprehensive scan of all electronic systems, fuse box check, and repair of up to 3 faults.',
        'price' => 15000,
        'estimated_hours' => 3,
        'requires_materials' => false,
    ],
];

// Radiator & cooling system repair
$this->tierMap['radiator-cooling-system-repair'] = [
    [
        'name' => 'Coolant flush & refill',
        'description' => 'Drain old coolant, flush the system, and refill with fresh coolant.',
        'price' => 4000,
        'estimated_hours' => 1,
        'requires_materials' => true,
    ],
    [
        'name' => 'Radiator leak repair',
        'description' => 'Fix a minor leak in the radiator or hose, then refill coolant.',
        'price' => 8000,
        'estimated_hours' => 2,
        'requires_materials' => true,
    ],
    [
        'name' => 'Radiator replacement',
        'description' => 'Supply and install a new radiator. Includes coolant refill and system bleeding.',
        'price' => 25000,
        'estimated_hours' => 3,
        'requires_materials' => true,
    ],
];

// Clutch & gearbox repair
$this->tierMap['clutch-gearbox-repair'] = [
    [
        'name' => 'Clutch cable/hydraulic fix',
        'description' => 'Repair or replace clutch cable or slave cylinder.',
        'price' => 5000,
        'estimated_hours' => 1,
        'requires_materials' => true,
    ],
    [
        'name' => 'Clutch kit replacement (front‑wheel drive)',
        'description' => 'Replace clutch disc, pressure plate, and release bearing. Includes gearbox removal.',
        'price' => 40000,
        'estimated_hours' => 6,
        'requires_materials' => true,
    ],
    [
        'name' => 'Gearbox overhaul (manual)',
        'description' => 'Remove, dismantle, repair, and refit manual gearbox.',
        'price' => 100000,
        'estimated_hours' => 12,
        'requires_materials' => true,
    ],
];

// Exhaust system repair
$this->tierMap['exhaust-system-repair'] = [
    [
        'name' => 'Exhaust leak patch',
        'description' => 'Weld or patch a small hole in the exhaust pipe or silencer.',
        'price' => 3000,
        'estimated_hours' => 1,
        'requires_materials' => true,
    ],
    [
        'name' => 'Silencer replacement',
        'description' => 'Replace the main silencer/muffler. Includes fitting and clamps.',
        'price' => 8000,
        'estimated_hours' => 1.5,
        'requires_materials' => true,
    ],
    [
        'name' => 'Full exhaust system replacement',
        'description' => 'Replace the entire exhaust line from manifold to tailpipe.',
        'price' => 30000,
        'estimated_hours' => 3,
        'requires_materials' => true,
    ],
];

// Panel beating & spray painting
$this->tierMap['panel-beating-spray-painting'] = [
    [
        'name' => 'Small dent removal & touch‑up',
        'description' => 'Repair a single small dent (up to 5cm) and respray the affected area.',
        'price' => 8000,
        'estimated_hours' => 2,
        'requires_materials' => true,
    ],
    [
        'name' => 'Single panel respray',
        'description' => 'Strip, fill, prime, and paint one panel (door/fender) to match factory colour.',
        'price' => 25000,
        'estimated_hours' => 5,
        'requires_materials' => true,
    ],
    [
        'name' => 'Full body respray',
        'description' => 'Complete exterior repaint including minor bodywork. Price for standard saloon.',
        'price' => 150000,
        'estimated_hours' => 20,
        'requires_materials' => true,
    ],
];

// Windscreen repair & replacement
$this->tierMap['windscreen-repair-replacement'] = [
    [
        'name' => 'Chip/crack repair',
        'description' => 'Repair a small chip or crack (up to 5cm) using resin injection.',
        'price' => 5000,
        'estimated_hours' => 0.5,
        'requires_materials' => true,
    ],
    [
        'name' => 'Windscreen replacement (front)',
        'description' => 'Remove damaged windscreen and install new one with professional bonding.',
        'price' => 20000,
        'estimated_hours' => 2,
        'requires_materials' => true,
    ],
    [
        'name' => 'Side/rear window replacement',
        'description' => 'Replace a broken side or rear window.',
        'price' => 10000,
        'estimated_hours' => 1,
        'requires_materials' => true,
    ],
];

// Car upholstery repair
$this->tierMap['car-upholstery-repair'] = [
    [
        'name' => 'Seat cover repair (per panel)',
        'description' => 'Repair a torn or worn section of fabric/leather on one seat.',
        'price' => 4000,
        'estimated_hours' => 1,
        'requires_materials' => true,
    ],
    [
        'name' => 'Complete seat re‑upholstery (single seat)',
        'description' => 'Strip and re‑cover a full seat with new material.',
        'price' => 15000,
        'estimated_hours' => 4,
        'requires_materials' => true,
    ],
    [
        'name' => 'Full interior re‑upholstery',
        'description' => 'Re‑upholster all seats, door panels, and headliner.',
        'price' => 80000,
        'estimated_hours' => 15,
        'requires_materials' => true,
    ],
];

// Towing service
$this->tierMap['towing-service'] = [
    [
        'name' => 'Local tow (within 15 km)',
        'description' => 'Tow your vehicle to a nearby workshop or safe location.',
        'price' => 8000,
        'estimated_hours' => 1,
        'requires_materials' => false,
    ],
    [
        'name' => 'Inter‑city tow (15‑50 km)',
        'description' => 'Longer distance towing within the same city.',
        'price' => 15000,
        'estimated_hours' => 2,
        'requires_materials' => false,
    ],
    [
        'name' => 'Emergency recovery (day/night)',
        'description' => '24‑hour recovery for accident or breakdown, including winching if needed.',
        'price' => 25000,
        'estimated_hours' => 3,
        'requires_materials' => false,
    ],
];

}

}