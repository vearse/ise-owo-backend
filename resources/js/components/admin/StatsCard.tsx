import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

export default function StatsCard({
    title,
    value,
    subtitle,
    className,
    href,
}: {
    title: string;
    value: string;
    subtitle?: string;
    className?: string;
    href?: string;
}) {
    const box = [
        'flex flex-col gap-3 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm',
        href ? 'transition hover:border-neutral-300 hover:shadow-md' : '',
        className,
    ]
        .filter(Boolean)
        .join(' ');

    const inner: ReactNode = (
        <>
            <p className="text-xs font-medium tracking-wide uppercase text-neutral-500">{title}</p>
            <p className="text-3xl font-bold tracking-tight text-neutral-900">{value}</p>
            {subtitle ? <p className="text-sm leading-5 text-neutral-600">{subtitle}</p> : null}
        </>
    );

    if (href) {
        return (
            <Link href={href} prefetch className={`block ${box}`}>
                {inner}
            </Link>
        );
    }

    return <div className={box}>{inner}</div>;
}
