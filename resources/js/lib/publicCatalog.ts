import type { PublicCatalogService } from '@/types/publicCatalog';
import type { LucideIcon } from 'lucide-react';
import {
    Baby,
    Brush,
    Car,
    ChefHat,
    Droplets,
    Hammer,
    Laptop,
    Paintbrush,
    Scissors,
    Shield,
    Sparkles,
    Wrench,
    Zap,
} from 'lucide-react';

const MATERIAL_PREFIX = /^MaterialIcons\/(.+)$/i;

const materialIconMap: Record<string, LucideIcon> = {
    'cleaning-services': Sparkles,
    sanitizer: Sparkles,
    restaurant: ChefHat,
    'food-bank': ChefHat,
    fastfood: ChefHat,
    cake: ChefHat,
    plumbing: Droplets,
    'water-damage': Droplets,
    faucet: Droplets,
    'electrical-services': Zap,
    power: Zap,
    'flash-on': Zap,
    build: Hammer,
    handyman: Wrench,
    gavel: Hammer,
    'format-paint': Paintbrush,
    brush: Brush,
    'local-car-wash': Car,
    'directions-car': Car,
    'child-care': Baby,
    content_cut: Scissors,
    school: Laptop,
    favorite: Shield,
};

function materialTail(icon: string): string | null {
    const match = icon.trim().match(MATERIAL_PREFIX);
    return match?.[1] ?? null;
}

export function resolveCatalogLucideIcon(icon: string | null | undefined, slug?: string): LucideIcon {
    const tail = icon ? materialTail(icon) : null;
    if (tail && materialIconMap[tail]) {
        return materialIconMap[tail];
    }

    const slugKey = slug?.split('-')[0] ?? '';
    const slugMap: Record<string, LucideIcon> = {
        cleaning: Sparkles,
        catering: ChefHat,
        cooking: ChefHat,
        electrical: Zap,
        plumbing: Droplets,
        carpentry: Hammer,
        painting: Paintbrush,
        automotive: Car,
        caregiving: Baby,
    };

    for (const [key, value] of Object.entries(slugMap)) {
        if (slug?.includes(key)) {
            return value;
        }
    }

    if (slugKey && slugMap[slugKey]) {
        return slugMap[slugKey];
    }

    return Wrench;
}

export function formatCatalogPriceFrom(service: PublicCatalogService): string {
    const candidates: number[] = [];

    for (const pkg of service.packages ?? []) {
        const value = Number(pkg.price);
        if (Number.isFinite(value) && value > 0) {
            candidates.push(value);
        }
    }

    const base = Number(service.price);
    if (Number.isFinite(base) && base > 0) {
        candidates.push(base);
    }

    if (candidates.length === 0) {
        return 'See price in app';
    }

    const min = Math.min(...candidates);

    return `From ₦${min.toLocaleString('en-NG', { maximumFractionDigits: 0 })}`;
}

export function filterPublicCatalogCategories(
    categories: PublicCatalogCategory[],
    activeChip: string,
    query: string,
    featuredCategorySlugs: string[],
): PublicCatalogCategory[] {
    const q = query.trim().toLowerCase();

    let list = categories;

    if (q) {
        list = list.filter(
            (cat) =>
                cat.name.toLowerCase().includes(q) ||
                cat.group_label.toLowerCase().includes(q) ||
                (cat.description ?? '').toLowerCase().includes(q) ||
                cat.services.some(
                    (service) =>
                        service.name.toLowerCase().includes(q) ||
                        (service.description ?? '').toLowerCase().includes(q),
                ),
        );

        return list;
    }

    if (activeChip === 'All') {
        const featured = new Set(featuredCategorySlugs);
        return list.filter((cat) => featured.has(cat.slug));
    }

    return list.filter((cat) => cat.name === activeChip);
}

export function publicCatalogChips(categories: PublicCatalogCategory[]): string[] {
    return ['All', ...categories.map((cat) => cat.name)];
}
