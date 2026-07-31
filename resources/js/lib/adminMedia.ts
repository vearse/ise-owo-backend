export type AdminMediaItem = {
    url: string;
    label?: string;
    mimeType?: string | null;
    fileName?: string | null;
    details?: Array<{ label: string; value: string }>;
};

export function normalizeAdminMimeType(raw?: string | null): string {
    const trimmed = String(raw ?? '')
        .trim()
        .toLowerCase();

    if (trimmed === '') {
        return '';
    }

    if (trimmed.includes('/')) {
        return trimmed;
    }

    const imageTypes = new Set(['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg']);
    if (imageTypes.has(trimmed)) {
        return `image/${trimmed === 'jpg' ? 'jpeg' : trimmed}`;
    }
    if (trimmed === 'pdf') {
        return 'application/pdf';
    }
    if (trimmed === 'doc') {
        return 'application/msword';
    }
    if (trimmed === 'docx') {
        return 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
    }

    return trimmed;
}

export function fileNameFromAdminUrl(url: string): string {
    const withoutQuery = url.split('?')[0]?.split('#')[0] ?? url;
    const parts = withoutQuery.split('/').filter(Boolean);
    const last = parts[parts.length - 1];

    return last ? decodeURIComponent(last) : 'Download file';
}

export function formatAdminFileTypeLabel(mimeType?: string | null, url?: string | null): string {
    const mime = normalizeAdminMimeType(mimeType);

    if (mime.startsWith('image/')) {
        return 'Image';
    }
    if (mime.includes('pdf')) {
        return 'PDF document';
    }
    if (mime.includes('word') || mime.includes('doc')) {
        return 'Word document';
    }
    if (mime.includes('sheet') || mime.includes('excel') || mime.includes('xls')) {
        return 'Spreadsheet';
    }
    if (mime !== '') {
        return mime;
    }

    const urlLower = String(url ?? '').toLowerCase();
    if (urlLower.includes('.pdf')) {
        return 'PDF document';
    }
    if (/\.(jpe?g|png|gif|webp|bmp|svg)(\?|#|$)/i.test(urlLower)) {
        return 'Image';
    }

    return 'File';
}

export function isPreviewableAdminMedia(mimeType?: string | null, url?: string | null): boolean {
    const mime = normalizeAdminMimeType(mimeType);

    if (mime.startsWith('image/')) {
        return true;
    }

    if (mime !== '' && !mime.startsWith('image')) {
        return false;
    }

    const urlLower = String(url ?? '').toLowerCase();
    if (/\.(pdf|doc|docx|xls|xlsx|zip|csv)(\?|#|$)/i.test(urlLower)) {
        return false;
    }
    if (/\.(jpe?g|png|gif|webp|bmp|svg)(\?|#|$)/i.test(urlLower)) {
        return true;
    }

    return mime === '' && urlLower !== '';
}

export function adminMediaFromUrl(url: string, label?: string, mimeType?: string | null): AdminMediaItem {
    return {
        url,
        label,
        mimeType,
        fileName: fileNameFromAdminUrl(url),
    };
}

export function filterAdminMediaItems(items: AdminMediaItem[]): AdminMediaItem[] {
    const seen = new Set<string>();

    return items.filter((item) => {
        const url = item.url.trim();
        if (url === '' || seen.has(url)) {
            return false;
        }

        seen.add(url);
        return true;
    });
}

export function indexOfAdminMediaUrl(items: AdminMediaItem[], url?: string | null): number {
    const trimmed = url?.trim();
    if (!trimmed) {
        return 0;
    }

    const index = items.findIndex((item) => item.url.trim() === trimmed);
    return index >= 0 ? index : 0;
}

export function buildAdminKycMediaItems(ninPhotoUrl?: string | null): AdminMediaItem[] {
    const url = ninPhotoUrl?.trim();
    if (!url) {
        return [];
    }

    return [{ url, label: 'NIN photo' }];
}

export function buildAdminProfileGallery(params: {
    profileUrl?: string | null;
    profileLabel?: string;
    kyc?: Array<{ url?: string | null; label: string; details?: AdminMediaItem['details'] }>;
    portfolio?: AdminMediaItem[];
}): AdminMediaItem[] {
    const items: AdminMediaItem[] = [];
    const profileUrl = params.profileUrl?.trim();

    if (profileUrl) {
        items.push({
            url: profileUrl,
            label: params.profileLabel ?? 'Profile photo',
        });
    }

    for (const entry of params.kyc ?? []) {
        const url = entry.url?.trim();
        if (!url) {
            continue;
        }

        items.push({
            url,
            label: entry.label,
            details: entry.details,
        });
    }

    items.push(...(params.portfolio ?? []).filter((item) => item.url.trim() !== ''));

    return filterAdminMediaItems(items);
}
