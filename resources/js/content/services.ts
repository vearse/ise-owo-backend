import type { LucideIcon } from 'lucide-react';
import { ChefHat, Droplets, Sparkles, Wrench, Zap } from 'lucide-react';

export type ServiceOffering = {
    name: string;
    description: string;
    priceFrom: string;
};

export type ServiceCategoryMeta = {
    slug: string;
    title: string;
    subtitle: string;
    icon: LucideIcon;
    offerings: ServiceOffering[];
};

export const serviceFilterChips = [
    'All',
    'Cleaning',
    'Cooking & Catering',
    'Electrical',
    'Plumbing',
    'Carpentry',
    'Painting',
    'Beauty & Grooming',
    'Automotive',
] as const;

export const serviceCategories: ServiceCategoryMeta[] = [
    {
        slug: 'cleaning',
        title: 'Cleaning',
        subtitle: 'Keep your home spotless and refreshed.',
        icon: Sparkles,
        offerings: [
            { name: 'General Cleaning', description: 'Standard sweep, mop, and surface wipe-down for a tidy home.', priceFrom: '₦4,500' },
            { name: 'Deep Cleaning', description: 'Intensive cleaning including hard-to-reach areas and grime removal.', priceFrom: '₦15,000' },
            { name: 'Laundry Service', description: 'Washing, drying, and folding of garments and linens.', priceFrom: '₦3,000' },
        ],
    },
    {
        slug: 'cooking',
        title: 'Cooking & Catering',
        subtitle: 'Delicious meals prepared in your kitchen.',
        icon: ChefHat,
        offerings: [
            { name: 'Weekly Meal Prep', description: 'Bulk preparation of daily meals for the busy week ahead.', priceFrom: '₦12,000' },
            { name: 'Nigerian Soups', description: 'Authentic local soups prepared in large batches for storage.', priceFrom: '₦8,000' },
            { name: 'Event Catering', description: 'On-site cooking for small gatherings and family events.', priceFrom: '₦25,000' },
        ],
    },
    {
        slug: 'electrical',
        title: 'Electrical',
        subtitle: 'Safe wiring, repairs, and generator support.',
        icon: Zap,
        offerings: [
            { name: 'Socket & Switch Repair', description: 'Fix faulty outlets, switches, and minor wiring issues.', priceFrom: '₦5,000' },
            { name: 'Generator Servicing', description: 'Routine service and troubleshooting for home generators.', priceFrom: '₦10,000' },
            { name: 'Full Inspection', description: 'Assessment of visible wiring and distribution board safety.', priceFrom: '₦8,000' },
        ],
    },
    {
        slug: 'plumbing',
        title: 'Plumbing',
        subtitle: 'Pipes, drains, and sanitary installs.',
        icon: Droplets,
        offerings: [
            { name: 'Leak Repair', description: 'Fix dripping taps, pipes, and visible leaks quickly.', priceFrom: '₦4,000' },
            { name: 'Drain Unblocking', description: 'Clear blocked sinks, toilets, and drainage lines.', priceFrom: '₦6,000' },
            { name: 'Bathroom Install', description: 'Fittings and sanitary ware installation support.', priceFrom: '₦12,000' },
        ],
    },
    {
        slug: 'carpentry',
        title: 'Carpentry',
        subtitle: 'Furniture, doors, and custom woodwork.',
        icon: Wrench,
        offerings: [
            { name: 'Furniture Assembly', description: 'Assemble beds, wardrobes, and flat-pack furniture.', priceFrom: '₦5,000' },
            { name: 'Door Repair', description: 'Adjust hinges, locks, and wooden door frames.', priceFrom: '₦7,000' },
            { name: 'Custom Shelving', description: 'Measure, build, and install storage solutions.', priceFrom: '₦15,000' },
        ],
    },
];

/** @deprecated Use ServiceCategoryMeta */
export type ServiceCategoryGroup = ServiceCategoryMeta;

const chipSlugMap: Record<string, string> = {
    Cleaning: 'cleaning',
    'Cooking & Catering': 'cooking',
    Electrical: 'electrical',
    Plumbing: 'plumbing',
    Carpentry: 'carpentry',
};

export function filterCategoriesByChip(chip: string, query: string): ServiceCategoryMeta[] {
    let list = serviceCategories;
    if (chip !== 'All') {
        const slug = chipSlugMap[chip];
        list = slug ? list.filter((c) => c.slug === slug) : list;
    }
    const q = query.trim().toLowerCase();
    if (!q) return list;
    return list.filter(
        (cat) =>
            cat.title.toLowerCase().includes(q) ||
            cat.offerings.some((o) => o.name.toLowerCase().includes(q) || o.description.toLowerCase().includes(q)),
    );
}
