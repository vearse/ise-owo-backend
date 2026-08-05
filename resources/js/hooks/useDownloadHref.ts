import { useMarketing } from '@/hooks/useMarketing';
import { primaryDownloadHref } from '@/lib/marketingLinks';

export function useDownloadHref(): string | null {
    const { app_store_url, play_store_url } = useMarketing();
    return primaryDownloadHref({ app_store_url, play_store_url });
}
