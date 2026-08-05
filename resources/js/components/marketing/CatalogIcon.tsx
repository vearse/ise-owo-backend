import { resolveCatalogLucideIcon } from '@/lib/publicCatalog';

type Props = {
    icon: string | null | undefined;
    slug?: string;
    className?: string;
};

export default function CatalogIcon({ icon, slug, className = 'h-6 w-6' }: Props) {
    const Icon = resolveCatalogLucideIcon(icon, slug);

    return <Icon className={className} aria-hidden />;
}
