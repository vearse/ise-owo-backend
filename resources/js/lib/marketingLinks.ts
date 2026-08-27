import type { MarketingShared } from '@/types/marketing';

export function isMarketingHref(url: string | null | undefined): boolean {
    const trimmed = String(url ?? '').trim();
    return trimmed.length > 0 && trimmed !== '#';
}

/** iPhone / iPad / iPod, including iPadOS desktop UA with touch. */
export function isLikelyIosClient(userAgent?: string, maxTouchPoints?: number): boolean {
    const ua = userAgent ?? (typeof navigator !== 'undefined' ? navigator.userAgent : '');
    if (/iPhone|iPad|iPod/i.test(ua)) {
        return true;
    }

    const touches =
        typeof maxTouchPoints === 'number'
            ? maxTouchPoints
            : typeof navigator !== 'undefined'
              ? navigator.maxTouchPoints
              : 0;

    // iPadOS 13+ may report as Macintosh.
    return /Macintosh/i.test(ua) && touches > 1;
}

type DownloadHrefOptions = {
    /** When true, prefer App Store when configured. Defaults to Play Store. */
    preferIos?: boolean;
};

/**
 * Smart store link: iOS → App Store when configured, otherwise Play Store by default.
 */
export function primaryDownloadHref(
    marketing: Pick<MarketingShared, 'play_store_url' | 'app_store_url'>,
    options: DownloadHrefOptions = {},
): string | null {
    const preferIos = options.preferIos === true;

    if (preferIos && isMarketingHref(marketing.app_store_url)) {
        return marketing.app_store_url;
    }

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
