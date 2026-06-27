import { useCallback, useEffect, useState, type ReactNode } from 'react';

import {
    type AdminMediaItem,
    fileNameFromAdminUrl,
    formatAdminFileTypeLabel,
    isPreviewableAdminMedia,
} from '@/lib/adminMedia';

type LightboxProps = {
    open: boolean;
    items: AdminMediaItem[];
    index: number;
    onClose: () => void;
    onIndexChange: (index: number) => void;
};

type PreviewProps = {
    items: AdminMediaItem[];
    index: number;
    className?: string;
    imageClassName?: string;
    variant?: 'tile' | 'figure' | 'inline' | 'chip';
    caption?: ReactNode;
    emptyLabel?: string;
};

function currentItem(items: AdminMediaItem[], index: number): AdminMediaItem | null {
    return items[index] ?? null;
}

function AdminMediaLightbox({ open, items, index, onClose, onIndexChange }: LightboxProps) {
    const item = currentItem(items, index);
    const [imageFailed, setImageFailed] = useState(false);

    const previewable = item ? isPreviewableAdminMedia(item.mimeType, item.url) && !imageFailed : false;
    const hasMultiple = items.length > 1;

    useEffect(() => {
        setImageFailed(false);
    }, [index, open, item?.url]);

    useEffect(() => {
        if (!open) {
            return undefined;
        }

        const onKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                onClose();
            }
            if (event.key === 'ArrowLeft' && hasMultiple) {
                onIndexChange((index - 1 + items.length) % items.length);
            }
            if (event.key === 'ArrowRight' && hasMultiple) {
                onIndexChange((index + 1) % items.length);
            }
        };

        document.body.style.overflow = 'hidden';
        window.addEventListener('keydown', onKeyDown);

        return () => {
            document.body.style.overflow = '';
            window.removeEventListener('keydown', onKeyDown);
        };
    }, [open, index, items.length, hasMultiple, onClose, onIndexChange]);

    if (!open || !item) {
        return null;
    }

    const fileLabel = item.label ?? 'Attachment';
    const fileName = item.fileName ?? fileNameFromAdminUrl(item.url);
    const fileType = formatAdminFileTypeLabel(item.mimeType, item.url);

    return (
        <div
            className="fixed inset-0 z-[70] flex items-center justify-center bg-black/80 p-4"
            role="dialog"
            aria-modal="true"
            aria-label={fileLabel}
            onClick={onClose}
        >
            <button
                type="button"
                className="absolute right-4 top-4 rounded-full bg-black/50 px-3 py-1.5 text-sm font-semibold text-white hover:bg-black/70"
                onClick={onClose}
            >
                Close
            </button>

            {hasMultiple ? (
                <>
                    <button
                        type="button"
                        className="absolute left-3 top-1/2 hidden -translate-y-1/2 rounded-full bg-black/50 px-3 py-2 text-white hover:bg-black/70 sm:block"
                        onClick={(event) => {
                            event.stopPropagation();
                            onIndexChange((index - 1 + items.length) % items.length);
                        }}
                        aria-label="Previous"
                    >
                        ‹
                    </button>
                    <button
                        type="button"
                        className="absolute right-3 top-1/2 hidden -translate-y-1/2 rounded-full bg-black/50 px-3 py-2 text-white hover:bg-black/70 sm:block"
                        onClick={(event) => {
                            event.stopPropagation();
                            onIndexChange((index + 1) % items.length);
                        }}
                        aria-label="Next"
                    >
                        ›
                    </button>
                    <p className="absolute bottom-4 left-1/2 -translate-x-1/2 rounded-full bg-black/50 px-3 py-1 text-xs font-semibold text-white">
                        {index + 1} / {items.length}
                    </p>
                </>
            ) : null}

            <div className="max-h-[90vh] max-w-5xl" onClick={(event) => event.stopPropagation()}>
                {previewable ? (
                    <figure className="flex flex-col items-center gap-3">
                        <img
                            src={item.url}
                            alt={fileLabel}
                            className="max-h-[78vh] max-w-full rounded-lg object-contain shadow-2xl"
                            onError={() => setImageFailed(true)}
                        />
                        <figcaption className="max-w-lg text-center text-sm text-white/90">{fileLabel}</figcaption>
                    </figure>
                ) : (
                    <div className="w-full max-w-md rounded-xl bg-white p-6 shadow-2xl">
                        <div className="flex h-14 w-14 items-center justify-center rounded-xl bg-neutral-100 text-2xl text-neutral-500">
                            📄
                        </div>
                        <h3 className="mt-4 text-lg font-semibold text-neutral-950">{fileLabel}</h3>
                        <p className="mt-2 text-sm text-neutral-600">
                            This file cannot be previewed in the browser. Download it to review on your device.
                        </p>
                        <dl className="mt-4 space-y-2 text-sm text-neutral-800">
                            <div>
                                <dt className="text-[11px] font-semibold uppercase text-neutral-500">File type</dt>
                                <dd>{fileType}</dd>
                            </div>
                            <div>
                                <dt className="text-[11px] font-semibold uppercase text-neutral-500">File name</dt>
                                <dd className="break-all font-mono text-xs">{fileName}</dd>
                            </div>
                            {item.details?.map((row) => (
                                <div key={`${row.label}-${row.value}`}>
                                    <dt className="text-[11px] font-semibold uppercase text-neutral-500">{row.label}</dt>
                                    <dd>{row.value}</dd>
                                </div>
                            ))}
                        </dl>
                        <a
                            href={item.url}
                            target="_blank"
                            rel="noreferrer"
                            className="mt-6 inline-flex rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-dark"
                        >
                            Download file
                        </a>
                    </div>
                )}
            </div>
        </div>
    );
}

function NonPreviewableThumbnail({
    item,
    variant,
    className,
}: {
    item: AdminMediaItem;
    variant: PreviewProps['variant'];
    className?: string;
}) {
    const fileType = formatAdminFileTypeLabel(item.mimeType, item.url);

    if (variant === 'chip') {
        return (
            <span
                className={`inline-flex items-center rounded-lg border border-neutral-200 bg-neutral-50 px-3 py-2 text-[11px] font-semibold text-neutral-800 ${className ?? ''}`}
            >
                {fileType}
            </span>
        );
    }

    const sizeClass =
        variant === 'inline'
            ? 'h-14 w-14'
            : variant === 'figure'
              ? 'aspect-[4/3] w-full'
              : 'aspect-square w-full';

    return (
        <div
            className={`flex flex-col items-center justify-center rounded-lg bg-neutral-100 text-center ring-1 ring-neutral-200 ${sizeClass} ${className ?? ''}`}
        >
            <span className="text-xl text-neutral-500">📄</span>
            <span className="mt-1 px-2 text-[10px] font-semibold uppercase text-neutral-600">{fileType}</span>
        </div>
    );
}

export function AdminMediaPreview({
    items,
    index,
    className = '',
    imageClassName = '',
    variant = 'tile',
    caption,
    emptyLabel = 'Not uploaded',
}: PreviewProps) {
    const [open, setOpen] = useState(false);
    const [activeIndex, setActiveIndex] = useState(index);
    const item = currentItem(items, index);

    const openLightbox = useCallback(() => {
        setActiveIndex(index);
        setOpen(true);
    }, [index]);

    if (!item?.url) {
        if (variant === 'figure') {
            return (
                <div className="rounded-xl border border-dashed border-neutral-200 bg-neutral-50 p-6 text-xs text-neutral-500">
                    {emptyLabel}
                </div>
            );
        }

        return <span className="text-xs text-neutral-400">{emptyLabel}</span>;
    }

    const previewable = isPreviewableAdminMedia(item.mimeType, item.url);

    const sharedButtonProps = {
        type: 'button' as const,
        onClick: openLightbox,
        className: `group cursor-zoom-in text-left ${className}`,
    };

    if (variant === 'figure') {
        return (
            <>
                <button {...sharedButtonProps} className={`rounded-xl bg-neutral-100 ring-1 ring-neutral-100 ${className}`}>
                    <p className="px-3 py-2 text-[11px] font-semibold text-neutral-700">{item.label ?? 'Attachment'}</p>
                    {previewable ? (
                        <img
                            src={item.url}
                            alt=""
                            className={`aspect-[4/3] w-full rounded-b-xl object-cover ${imageClassName}`}
                        />
                    ) : (
                        <NonPreviewableThumbnail item={item} variant={variant} />
                    )}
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

    if (variant === 'chip') {
        return (
            <>
                <button {...sharedButtonProps} className={className}>
                    {previewable ? (
                        <span className="inline-flex items-center rounded-lg border border-neutral-200 bg-neutral-50 px-3 py-2 text-[11px] font-semibold text-brand underline-offset-4 hover:underline">
                            View {formatAdminFileTypeLabel(item.mimeType, item.url)}
                        </span>
                    ) : (
                        <NonPreviewableThumbnail item={item} variant={variant} />
                    )}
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

    return (
        <>
            <button {...sharedButtonProps}>
                {previewable ? (
                    <img
                        src={item.url}
                        alt={item.label ?? ''}
                        className={`object-cover ring-1 ring-neutral-100 ${
                            variant === 'inline' ? 'h-14 w-14 rounded-md' : 'aspect-square w-full rounded-lg'
                        } ${imageClassName}`}
                    />
                ) : (
                    <NonPreviewableThumbnail item={item} variant={variant} className={imageClassName} />
                )}
                {caption}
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

export default AdminMediaLightbox;
