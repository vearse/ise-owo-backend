import { isExplainerVideoConfigured } from '@/lib/marketingLinks';

type MarketingHeroMediaProps = {
    videoUrl: string;
    fallbackImage: string;
    fallbackAlt: string;
    emptyLabel?: string;
    className?: string;
};

export default function MarketingHeroMedia({
    videoUrl,
    fallbackImage,
    fallbackAlt,
    emptyLabel = 'Video coming soon',
    className = 'bg-brand-light rounded-xl overflow-hidden aspect-video relative group',
}: MarketingHeroMediaProps) {
    if (isExplainerVideoConfigured(videoUrl)) {
        return (
            <div className={className}>
                <iframe
                    src={videoUrl}
                    title={fallbackAlt}
                    className="h-full w-full border-0"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                    allowFullScreen
                    loading="lazy"
                    referrerPolicy="strict-origin-when-cross-origin"
                />
            </div>
        );
    }

    if (isExplainerVideoConfigured(fallbackImage)) {
        return (
            <div className={className}>
                <img
                    src={fallbackImage}
                    alt={fallbackAlt}
                    className="h-full w-full object-cover group-hover:scale-105 transition-transform duration-700"
                />
            </div>
        );
    }

    return (
        <div className={`${className} flex items-center justify-center border border-dashed border-neutral-300 bg-neutral-50`}>
            <p className="px-6 text-center text-sm font-semibold text-neutral-500">{emptyLabel}</p>
        </div>
    );
}
