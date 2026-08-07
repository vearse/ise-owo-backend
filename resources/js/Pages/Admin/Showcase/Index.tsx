import AdminLayout from '@/Layouts/AdminLayout';
import { Head, Link, router, usePage } from '@inertiajs/react';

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
};

export default function ShowcaseModerationIndex({ status, videosPaginator, reportsPaginator }: Props) {
    const flash = (usePage().props as { flash?: { success?: string } }).flash;

    const removeVideo = (uuid: string) => {
        if (!window.confirm('Remove this showcase video?')) {
            return;
        }
        router.delete(`/admin/showcase/${uuid}`, { preserveScroll: true });
    };

    return (
        <AdminLayout title="Showcase moderation">
            <Head title="Showcase moderation" />

            {flash?.success ? (
                <div className="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {flash.success}
                </div>
            ) : null}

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
