import { useDownloadHref } from '@/hooks/useDownloadHref';

type Props = {
    src: string;
    alt: string;
    className?: string;
    imageClassName?: string;
};

export default function MarketingDownloadImage({
    src,
    alt,
    className = 'bg-brand-light rounded-xl overflow-hidden aspect-video relative group',
    imageClassName = 'h-full w-full object-cover group-hover:scale-105 transition-transform duration-700',
}: Props) {
    const href = useDownloadHref();

    const image = (
        <img src={src} alt={alt} className={imageClassName} loading="lazy" />
    );

    if (!href) {
        return <div className={className}>{image}</div>;
    }

    return (
        <a
            href={href}
            className={`${className} block cursor-pointer`}
            aria-label={`Download the Ise Owo app — ${alt}`}
            rel="noopener noreferrer"
        >
            {image}
        </a>
    );
}
