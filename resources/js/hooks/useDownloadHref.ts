import { useEffect, useState } from 'react';

import { useMarketing } from '@/hooks/useMarketing';
import { isLikelyIosClient, primaryDownloadHref } from '@/lib/marketingLinks';

/**
 * Store download URL: App Store on iOS when configured, Google Play otherwise.
 * Defaults to Play Store on SSR / first paint to avoid hydration mismatches.
 */
export function useDownloadHref(): string | null {
    const { app_store_url, play_store_url } = useMarketing();
    const [href, setHref] = useState(() =>
        primaryDownloadHref({ app_store_url, play_store_url }, { preferIos: false }),
    );

    useEffect(() => {
        setHref(
            primaryDownloadHref(
                { app_store_url, play_store_url },
                { preferIos: isLikelyIosClient() },
            ),
        );
    }, [app_store_url, play_store_url]);

    return href;
}
