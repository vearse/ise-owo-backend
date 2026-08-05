export type PublicCatalogService = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    icon: string | null;
    price: string | null;
    packages?: Array<{ price: string | number | null }>;
};

export type PublicCatalogCategory = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    icon: string | null;
    group_key: string;
    group_label: string;
    services: PublicCatalogService[];
};

export type PublicServicesListPageProps = {
    categories: PublicCatalogCategory[];
    featuredCategorySlugs: string[];
};
