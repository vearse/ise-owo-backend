import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';

import { initPostHogWeb, registerPostHogNavigationListeners } from '@/lib/posthogClient';
import { configurePostHogFromLaravel } from '@/lib/posthogConfig';
import type { MarketingPageProps } from '@/types/marketing';

/** Initializes PostHog on public marketing pages only (mounted from PublicLayout). */
export default function PostHogPublicTracker() {
    const posthogConfig = usePage<MarketingPageProps>().props.posthog;

    useEffect(() => {
        if (!posthogConfig?.enabled || !posthogConfig.api_key) {
            return;
        }

        configurePostHogFromLaravel(posthogConfig);
        initPostHogWeb();
        registerPostHogNavigationListeners();
    }, [posthogConfig]);

    return null;
}
