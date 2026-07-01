import type { MarketingShared } from '@/types/marketing';

export function isMarketingHref(url: string | null | undefined): boolean {
    const trimmed = String(url ?? '').trim();
    return trimmed.length > 0 && trimmed !== '#';
}

/** Prefer Google Play, then App Store. */
export function primaryDownloadHref(marketing: Pick<MarketingShared, 'play_store_url' | 'app_store_url'>): string | null {
    if (isMarketingHref(marketing.play_store_url)) {
        return marketing.play_store_url;
    }
    if (isMarketingHref(marketing.app_store_url)) {
        return marketing.app_store_url;
    }
    return null;
}

export function isExplainerVideoConfigured(url: string | null | undefined): boolean {
    return isMarketingHref(url);
}
