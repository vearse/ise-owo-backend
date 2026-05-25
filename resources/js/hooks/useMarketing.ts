import { usePage } from '@inertiajs/react';
import type { MarketingPageProps } from '@/types/marketing';

export function useMarketing() {
    return usePage<MarketingPageProps>().props.marketing;
}
