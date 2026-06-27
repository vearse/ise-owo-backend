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
