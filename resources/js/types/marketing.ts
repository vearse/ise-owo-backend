import type { PageProps } from '@inertiajs/core';

import type { PostHogSharedConfig } from '@/types/posthog';

export type MarketingContactAddress = {
    line1: string;
    line2: string;
    line3: string;
};

export type MarketingShared = {
    contact_email: string;
    contact_phone: string;
    contact_whatsapp_url: string;
    contact_address: MarketingContactAddress;
    whatsapp_group_url: string;
    app_store_url: string;
    play_store_url: string;
    customer_explainer_video_url: string;
    artisan_explainer_video_url: string;
};

export type MarketingPageProps = PageProps & {
    marketing: MarketingShared;
    posthog?: PostHogSharedConfig | null;
};
