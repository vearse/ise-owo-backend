import guide from './guide.json';

export type CommunityGuideItem = {
    id: number;
    category: string;
    title: string;
    description: string;
};

export type CommunityGuideGroup = {
    category: string;
    items: CommunityGuideItem[];
};

const customerItems = guide.userGuide as CommunityGuideItem[];
const artisanItems = guide.artisanGuide as CommunityGuideItem[];

/** Categories shown in About community guidelines (conduct, safety, and related expectations). */
const ABOUT_GUIDE_CATEGORIES = new Set([
    'Code of Conduct',
    'Safety',
    'Communication',
    'Emergency',
    'Dispute Resolution',
    'Job Completion',
]);

function filterForAbout(items: CommunityGuideItem[]): CommunityGuideItem[] {
    return items.filter((item) => ABOUT_GUIDE_CATEGORIES.has(item.category));
}

function groupByCategory(items: CommunityGuideItem[]): CommunityGuideGroup[] {
    const order: string[] = [];
    const map = new Map<string, CommunityGuideItem[]>();

    for (const item of items) {
        if (!map.has(item.category)) {
            map.set(item.category, []);
            order.push(item.category);
        }
        map.get(item.category)!.push(item);
    }

    return order.map((category) => ({
        category,
        items: map.get(category)!,
    }));
}

/** Short subset for About page preview */
export const customerCommunityGuide = groupByCategory(filterForAbout(customerItems));
export const artisanCommunityGuide = groupByCategory(filterForAbout(artisanItems));

/** Full in-app guide for Code of Conduct page */
export const customerFullGuide = groupByCategory(customerItems);
export const artisanFullGuide = groupByCategory(artisanItems);
