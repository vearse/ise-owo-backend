import { useDownloadHref } from '@/hooks/useDownloadHref';
import type { ReactNode } from 'react';

type Props = {
    children: ReactNode;
    className?: string;
    ariaLabel?: string;
};

export default function DownloadLink({ children, className, ariaLabel }: Props) {
    const href = useDownloadHref();

    if (!href) {
        return <div className={className}>{children}</div>;
    }

    return (
        <a
            href={href}
            className={className}
            aria-label={ariaLabel ?? 'Download the Ise Owo app'}
            rel="noopener noreferrer"
        >
            {children}
        </a>
    );
}
