const palette: Record<string, string> = {
    pending: 'bg-slate-100 text-slate-800',
    dispatching: 'bg-amber-50 text-amber-950',
    accepted: 'bg-sky-50 text-sky-900',
    on_the_way: 'bg-indigo-50 text-indigo-950',
    artisan_arrived: 'bg-purple-50 text-purple-950',
    in_progress: 'bg-teal-50 text-teal-950',
    completed: 'bg-emerald-50 text-emerald-900',
    cancelled: 'bg-red-50 text-red-950',
    disputed: 'bg-orange-50 text-orange-950',
    pending_review: 'bg-amber-50 text-amber-950',
    approved: 'bg-emerald-50 text-emerald-900',
    rejected: 'bg-red-50 text-red-950',
    draft: 'bg-neutral-100 text-neutral-800',
    active: 'bg-emerald-50 text-emerald-900',
    suspended: 'bg-red-50 text-red-950',
    need_review: 'bg-amber-50 text-amber-950',
    open: 'bg-sky-50 text-sky-950',
    under_review: 'bg-amber-50 text-amber-950',
    escalated: 'bg-red-50 text-red-900',
    resolved: 'bg-emerald-50 text-emerald-900',
    closed: 'bg-neutral-100 text-neutral-700',
    submitted: 'bg-amber-50 text-amber-950',
    answered: 'bg-emerald-50 text-emerald-900',
};

export default function StatusBadge({ raw, labelOverride }: { raw: string | null | undefined; labelOverride?: string }) {
    const key = typeof raw === 'string' ? raw.toLowerCase() : '';
    const tones = palette[key] ?? 'bg-neutral-100 text-neutral-800';
    const text = labelOverride ?? (typeof raw === 'string' ? raw.replace(/_/g, ' ') : '—');

    return (
        <span
            className={`inline-flex max-w-[13rem] rounded-full px-2 py-0.5 text-[11px] font-semibold uppercase ring-1 ring-black/10 ${tones}`}
        >
            {text || '—'}
        </span>
    );
}
