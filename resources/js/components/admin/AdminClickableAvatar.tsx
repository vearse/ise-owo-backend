import { useCallback, useMemo, useState, type MouseEvent } from 'react';

import AdminMediaLightbox from '@/components/admin/AdminMediaLightbox';
import {
    type AdminMediaItem,
    indexOfAdminMediaUrl,
    isPreviewableAdminMedia,
} from '@/lib/adminMedia';

type Size = 'sm' | 'lg' | 'xl';
type Shape = 'circle' | 'rounded';

type Props = {
    name?: string | null;
    url?: string | null;
    galleryItems?: AdminMediaItem[];
    size?: Size;
    shape?: Shape;
    className?: string;
    stopPropagation?: boolean;
};

const sizeClasses: Record<Size, string> = {
    sm: 'h-9 w-9 text-xs',
    lg: 'h-16 w-16 text-lg',
    xl: 'h-28 w-28 text-2xl',
};

const shapeClasses: Record<Shape, string> = {
    circle: 'rounded-full',
    rounded: 'rounded-xl',
};

export function AdminClickableAvatar({
    name,
    url,
    galleryItems,
    size = 'lg',
    shape = 'rounded',
    className = '',
    stopPropagation = false,
}: Props) {
    const [open, setOpen] = useState(false);
    const [activeIndex, setActiveIndex] = useState(0);
    const [badImage, setBadImage] = useState(false);

    const trimmedUrl = url?.trim() ?? '';
    const items = useMemo((): AdminMediaItem[] => {
        if (galleryItems?.length) {
            return galleryItems.filter((item) => item.url.trim() !== '');
        }

        if (trimmedUrl) {
            return [{ url: trimmedUrl, label: 'Profile photo' }];
        }

        return [];
    }, [galleryItems, trimmedUrl]);

    const showImage = trimmedUrl !== '' && !badImage;
    const canOpen = showImage && items.length > 0 && isPreviewableAdminMedia(undefined, trimmedUrl);
    const initial = name?.trim().slice(0, 2).toUpperCase() || '?';
    const roundedClass = size === 'xl' ? 'rounded-2xl' : shapeClasses[shape];

    const openLightbox = useCallback(
        (event?: MouseEvent) => {
            if (stopPropagation) {
                event?.stopPropagation();
            }

            if (!canOpen) {
                return;
            }

            setActiveIndex(indexOfAdminMediaUrl(items, trimmedUrl));
            setOpen(true);
        },
        [canOpen, items, stopPropagation, trimmedUrl],
    );

    if (!showImage) {
        return (
            <span
                className={`flex shrink-0 items-center justify-center bg-neutral-100 font-semibold text-neutral-600 ring-1 ring-neutral-200 ${sizeClasses[size]} ${roundedClass} ${className}`}
            >
                {initial}
            </span>
        );
    }

    return (
        <>
            <button
                type="button"
                onClick={openLightbox}
                className={`relative flex shrink-0 cursor-zoom-in overflow-hidden bg-neutral-100 ring-2 ring-neutral-100 transition hover:ring-brand/40 ${sizeClasses[size]} ${roundedClass} ${className}`}
                aria-label={`View ${name?.trim() || 'profile'} photo`}
            >
                <img
                    src={trimmedUrl}
                    alt=""
                    className="h-full w-full object-cover"
                    onError={() => setBadImage(true)}
                />
            </button>
            <AdminMediaLightbox
                open={open}
                items={items}
                index={activeIndex}
                onClose={() => setOpen(false)}
                onIndexChange={setActiveIndex}
            />
        </>
    );
}

export default AdminClickableAvatar;
