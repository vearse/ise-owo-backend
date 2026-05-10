export default function StatsCard({
    title,
    value,
    subtitle,
    className,
}: {
    title: string;
    value: string;
    subtitle?: string;
    className?: string;
}) {
    const box = ['flex flex-col gap-3 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm', className].filter(Boolean).join(' ');
    return (
        <div className={box}>
            <p className="text-xs font-medium tracking-wide uppercase text-neutral-500">{title}</p>
            <p className="text-3xl font-bold tracking-tight text-neutral-900">{value}</p>
            {subtitle ? <p className="text-xs text-neutral-600">{subtitle}</p> : null}
        </div>
    );
}
