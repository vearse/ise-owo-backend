import AdminLayout from '@/Layouts/AdminLayout';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { FormEvent, useEffect } from 'react';

type PaginatorLink = { url: string | null; label: string; active: boolean };

type VideoRow = {
    uuid: string;
    status: string;
    caption?: string | null;
    artisan_name?: string | null;
    artisan_username?: string | null;
    views_count?: number;
    likes_count?: number;
    fires_count?: number;
    published_at?: string | null;
};

type ReportRow = {
    id: number;
    reason: string;
    reporter_name?: string | null;
    created_at?: string | null;
    showcase?: { uuid?: string; caption?: string | null } | null;
};

type Paginator<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    links: PaginatorLink[];
};

type Props = {
    status: string;
    videosPaginator: Paginator<VideoRow>;
    reportsPaginator: Paginator<ReportRow>;
    showcase_lifetime_hours: number;
    showcase_open: boolean;
    showcase_opens_at: string;
    canUpdateLifetime: boolean;
};

function toDatetimeLocalValue(raw: string | null | undefined): string {
    const value = (raw ?? '').trim();
    if (!value) {
        return '';
    }
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) {
        return value.length >= 16 ? value.slice(0, 16) : value;
    }
    const pad = (n: number) => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

export default function ShowcaseModerationIndex({
    status,
    videosPaginator,
    reportsPaginator,
    showcase_lifetime_hours,
    showcase_open,
    showcase_opens_at,
    canUpdateLifetime,
}: Props) {
    const flash = (usePage().props as { flash?: { success?: string } }).flash;
    const lifetimeForm = useForm({
        showcase_lifetime_hours,
    });
    const openForm = useForm({
        showcase_open,
        showcase_opens_at,
    });

    useEffect(() => {
        lifetimeForm.setData('showcase_lifetime_hours', showcase_lifetime_hours);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [showcase_lifetime_hours]);

    useEffect(() => {
        openForm.setData('showcase_open', showcase_open);
        openForm.setData('showcase_opens_at', showcase_opens_at);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [showcase_open, showcase_opens_at]);

    const removeVideo = (uuid: string) => {
        if (!window.confirm('Remove this showcase video?')) {
            return;
        }
        router.delete(`/admin/showcase/${uuid}`, { preserveScroll: true });
    };

    const saveLifetime = (e: FormEvent) => {
        e.preventDefault();
        lifetimeForm.patch('/admin/showcase/lifetime', { preserveScroll: true });
    };

    const saveOpen = (e: FormEvent) => {
        e.preventDefault();
        openForm.patch('/admin/showcase/availability', { preserveScroll: true });
    };

    return (
        <AdminLayout title="Showcase moderation">
            <Head title="Showcase moderation" />

            {flash?.success ? (
                <div className="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {flash.success}
                </div>
            ) : null}

            <section className="mb-6 rounded-xl border border-stone-200 bg-white p-4 shadow-sm">
                <h2 className="text-lg font-semibold text-stone-900">Showcase availability</h2>
                <p className="mt-1 text-sm text-stone-600">
                    Control whether artisans can see and publish Showcase on mobile. Optionally schedule an open time.
                </p>
                <form onSubmit={saveOpen} className="mt-4 space-y-4">
                    <label className="flex items-center gap-3">
                        <input
                            type="checkbox"
                            className="h-4 w-4 rounded border-stone-300 text-emerald-700 focus:ring-emerald-600"
                            checked={Boolean(openForm.data.showcase_open)}
                            onChange={(e) => openForm.setData('showcase_open', e.target.checked)}
                            disabled={!canUpdateLifetime}
                        />
                        <span className="text-sm font-semibold text-stone-900">Showcase is open for artisans</span>
                    </label>
                    {openForm.errors.showcase_open ? (
                        <p className="text-sm text-red-600">{openForm.errors.showcase_open}</p>
                    ) : null}
                    <div>
                        <label
                            htmlFor="showcase-opens-at"
                            className="block text-xs font-medium uppercase tracking-wide text-stone-500"
                        >
                            Opens at (optional)
                        </label>
                        <input
                            id="showcase-opens-at"
                            type="datetime-local"
                            className="mt-1 w-full max-w-xs rounded-lg border border-stone-300 px-3 py-2 text-sm"
                            value={toDatetimeLocalValue(openForm.data.showcase_opens_at)}
                            onChange={(e) => openForm.setData('showcase_opens_at', e.target.value)}
                            disabled={!canUpdateLifetime}
                            readOnly={!canUpdateLifetime}
                        />
                        {openForm.errors.showcase_opens_at ? (
                            <p className="mt-1 text-sm text-red-600">{openForm.errors.showcase_opens_at}</p>
                        ) : null}
                        {canUpdateLifetime && openForm.data.showcase_opens_at ? (
                            <button
                                type="button"
                                className="mt-2 text-xs font-semibold text-emerald-700 hover:underline"
                                onClick={() => openForm.setData('showcase_opens_at', '')}
                            >
                                Clear open time
                            </button>
                        ) : null}
                    </div>
                    {canUpdateLifetime ? (
                        <button
                            type="submit"
                            disabled={openForm.processing}
                            className="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 disabled:opacity-50"
                        >
                            Save availability
                        </button>
                    ) : (
                        <p className="text-xs text-stone-500">You need platform settings permission to edit this.</p>
                    )}
                </form>
            </section>

            <section className="mb-6 rounded-xl border border-stone-200 bg-white p-4 shadow-sm">
                <h2 className="text-lg font-semibold text-stone-900">Showcase lifetime</h2>
                <p className="mt-1 text-sm text-stone-600">
                    How long new showcases stay live on the feed before moving to portfolio. Max active slots are
                    unchanged.
                </p>
                <form onSubmit={saveLifetime} className="mt-4 flex flex-wrap items-end gap-3">
                    <div>
                        <label
                            htmlFor="showcase-lifetime-hours"
                            className="block text-xs font-medium uppercase tracking-wide text-stone-500"
                        >
                            Lifetime (hours)
                        </label>
                        <input
                            id="showcase-lifetime-hours"
                            type="number"
                            min={1}
                            max={720}
                            className="mt-1 w-36 rounded-lg border border-stone-300 px-3 py-2 text-sm"
                            value={String(lifetimeForm.data.showcase_lifetime_hours)}
                            onChange={(e) =>
                                lifetimeForm.setData(
                                    'showcase_lifetime_hours',
                                    e.target.value === '' ? 72 : Number.parseInt(e.target.value, 10) || 72,
                                )
                            }
                            disabled={!canUpdateLifetime}
                            readOnly={!canUpdateLifetime}
                        />
                        {lifetimeForm.errors.showcase_lifetime_hours ? (
                            <p className="mt-1 text-sm text-red-600">{lifetimeForm.errors.showcase_lifetime_hours}</p>
                        ) : null}
                    </div>
                    {canUpdateLifetime ? (
                        <button
                            type="submit"
                            disabled={lifetimeForm.processing}
                            className="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 disabled:opacity-50"
                        >
                            Save lifetime
                        </button>
                    ) : (
                        <p className="text-xs text-stone-500">You need platform settings permission to edit this.</p>
                    )}
                </form>
            </section>

            <div className="mb-6 flex flex-wrap gap-2">
                {(['active', 'portfolio', 'processing', 'failed', 'removed', 'all'] as const).map((s) => (
                    <Link
                        key={s}
                        href={`/admin/showcase?status=${s}`}
                        className={`rounded-full px-3 py-1.5 text-sm font-medium ${
                            status === s ? 'bg-emerald-700 text-white' : 'bg-stone-100 text-stone-700'
                        }`}
                    >
                        {s}
                    </Link>
                ))}
            </div>

            <section className="mb-10 rounded-xl border border-stone-200 bg-white p-4 shadow-sm">
                <h2 className="mb-4 text-lg font-semibold text-stone-900">Showcase videos</h2>
                <div className="overflow-x-auto">
                    <table className="min-w-full text-left text-sm">
                        <thead>
                            <tr className="border-b border-stone-200 text-stone-500">
                                <th className="px-3 py-2">Artisan</th>
                                <th className="px-3 py-2">Caption</th>
                                <th className="px-3 py-2">Status</th>
                                <th className="px-3 py-2">Engagement</th>
                                <th className="px-3 py-2" />
                            </tr>
                        </thead>
                        <tbody>
                            {videosPaginator.data.map((row) => (
                                <tr key={row.uuid} className="border-b border-stone-100">
                                    <td className="px-3 py-3">
                                        <div className="font-medium text-stone-900">{row.artisan_name ?? '—'}</div>
                                        <div className="text-xs text-stone-500">@{row.artisan_username ?? '—'}</div>
                                    </td>
                                    <td className="max-w-xs truncate px-3 py-3">{row.caption ?? '—'}</td>
                                    <td className="px-3 py-3">{row.status}</td>
                                    <td className="px-3 py-3 text-xs text-stone-600">
                                        {row.views_count ?? 0} views · {row.likes_count ?? 0} likes ·{' '}
                                        {row.fires_count ?? 0} fires
                                    </td>
                                    <td className="px-3 py-3 text-right">
                                        {row.status !== 'removed' ? (
                                            <button
                                                type="button"
                                                onClick={() => removeVideo(row.uuid)}
                                                className="text-sm font-semibold text-red-600 hover:text-red-700"
                                            >
                                                Remove
                                            </button>
                                        ) : null}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </section>

            <section className="rounded-xl border border-stone-200 bg-white p-4 shadow-sm">
                <h2 className="mb-4 text-lg font-semibold text-stone-900">Pending reports</h2>
                {reportsPaginator.data.length === 0 ? (
                    <p className="text-sm text-stone-500">No pending reports.</p>
                ) : (
                    <div className="space-y-3">
                        {reportsPaginator.data.map((report) => (
                            <div key={report.id} className="rounded-lg border border-stone-200 p-3">
                                <div className="text-sm font-medium text-stone-900">{report.reason}</div>
                                <div className="mt-1 text-xs text-stone-500">
                                    {report.reporter_name ?? 'User'} · {report.showcase?.caption ?? report.showcase?.uuid}
                                </div>
                                <button
                                    type="button"
                                    onClick={() =>
                                        router.patch(`/admin/showcase/reports/${report.id}/dismiss`, {}, { preserveScroll: true })
                                    }
                                    className="mt-2 text-sm font-semibold text-stone-700 hover:text-stone-900"
                                >
                                    Dismiss
                                </button>
                            </div>
                        ))}
                    </div>
                )}
            </section>
        </AdminLayout>
    );
}
