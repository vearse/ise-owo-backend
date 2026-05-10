import { Link, router } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';

import EntityAvatar from '@/components/admin/EntityAvatar';
import AdminLayout from '@/Layouts/AdminLayout';

type LaravelPaginator<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type JobPreview = {
    id: number;
    uuid?: string;
    title?: string | null;
    status?: string;
    customer_name?: string;
    service_name?: string;
};

type Candidate = { profile_id: number; user_id: number | null; name: string; avatar_url: string | null };

function xsrfCookie(): string {
    const found = typeof document !== 'undefined' ? document.cookie.split('; ').find((c) => c.startsWith('XSRF-TOKEN=')) : undefined;
    if (!found) {
        return '';
    }

    try {
        return decodeURIComponent(found.split('=')[1] ?? '');
    } catch {
        return found.split('=')[1] ?? '';
    }
}

export default function DispatchIndex({
    unassignedPaginator,
    initialJobId,
}: {
    unassignedPaginator: LaravelPaginator<JobPreview>;
    initialJobId?: number | null;
}) {
    const [selectedId, setSelectedId] = useState<number | null>(initialJobId ?? unassignedPaginator.data[0]?.id ?? null);
    const [candidates, setCandidates] = useState<Candidate[]>([]);
    const [loadingCand, setLoadingCand] = useState(false);
    const [busy, setBusy] = useState(false);

    useEffect(() => {
        if (typeof initialJobId === 'number' && initialJobId > 0) {
            setSelectedId(initialJobId);
        }
    }, [initialJobId]);

    const loadCandidates = useCallback(async (jobId: number) => {
        setLoadingCand(true);
        try {
            const res = await fetch(`/admin/dispatch/candidates?job_id=${jobId}`, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(xsrfCookie() !== '' ? { 'X-XSRF-TOKEN': xsrfCookie() } : {}),
                },
                credentials: 'same-origin',
            });
            const json = await res.json();
            const list = (json?.candidates as Candidate[] | undefined) ?? [];
            setCandidates(list);
        } catch {
            setCandidates([]);
        } finally {
            setLoadingCand(false);
        }
    }, []);

    useEffect(() => {
        const firstId = unassignedPaginator.data[0]?.id ?? null;
        setSelectedId((sid) => {
            if (sid !== null && unassignedPaginator.data.some((j) => j.id === sid)) {
                return sid;
            }
            /** Keep deeplink/preselected job id even if it is not on the current results page. */
            if (sid !== null) {
                return sid;
            }

            return firstId;
        });
    }, [unassignedPaginator]);

    useEffect(() => {
        if (selectedId === null) {
            setCandidates([]);

            return;
        }

        void loadCandidates(selectedId);
    }, [selectedId, loadCandidates]);

    return (
        <AdminLayout title="Dispatch">
            <div className="grid gap-6 lg:grid-cols-[minmax(0,420px)_1fr]">
                <section className="rounded-xl border border-neutral-200 bg-white p-4 shadow-sm">
                    <h2 className="mb-4 text-sm font-semibold text-neutral-900">Unassigned queue</h2>
                    <ul className="max-h-[70vh] space-y-2 overflow-auto pr-2">
                        {unassignedPaginator.data.map((job) => (
                            <li key={job.id}>
                                <button
                                    type="button"
                                    className={`w-full rounded-lg border px-3 py-3 text-left text-sm transition hover:border-brand ${
                                        selectedId === job.id ? 'border-brand bg-brand/[0.04]' : 'border-neutral-200 bg-white'
                                    }`}
                                    onClick={() => setSelectedId(job.id)}
                                >
                                    <p className="font-semibold text-neutral-950">{job.title ?? `#${job.id}`}</p>
                                    <p className="text-xs text-neutral-600">
                                        {job.customer_name} · {job.service_name}{' '}
                                        <span className="uppercase text-neutral-500">· {job.status ?? ''}</span>
                                    </p>
                                    <Link
                                        href={`/admin/jobs/${job.id}`}
                                        prefetch
                                        className="mt-2 inline-block text-[11px] font-semibold text-brand hover:underline"
                                        onClick={(e) => e.stopPropagation()}
                                    >
                                        Details
                                    </Link>
                                </button>
                            </li>
                        ))}
                    </ul>

                    <div className="mt-6 flex gap-2 text-xs text-neutral-600">
                        <button
                            type="button"
                            className="rounded border bg-white px-3 py-1 disabled:opacity-40"
                            disabled={!unassignedPaginator.prev_page_url}
                            onClick={() =>
                                unassignedPaginator.prev_page_url &&
                                router.get(unassignedPaginator.prev_page_url!, {}, { preserveScroll: true })
                            }
                        >
                            Previous
                        </button>
                        <button
                            type="button"
                            className="rounded border bg-white px-3 py-1 disabled:opacity-40"
                            disabled={!unassignedPaginator.next_page_url}
                            onClick={() =>
                                unassignedPaginator.next_page_url &&
                                router.get(unassignedPaginator.next_page_url!, {}, { preserveScroll: true })
                            }
                        >
                            Next
                        </button>
                    </div>
                </section>

                <section className="rounded-xl border border-neutral-200 bg-white p-4 shadow-sm">
                    <h2 className="mb-2 text-sm font-semibold text-neutral-900">Eligible artisans</h2>
                    <p className="mb-6 text-xs text-neutral-600">
                        Pool honours catalogue category match, availability flag, approvals, plus customer exclusion. Tap a booking to load artisans.
                    </p>
                    {!selectedId ? (
                        <p className="text-sm text-neutral-700">Pick a booking on the left.</p>
                    ) : loadingCand ? (
                        <p className="text-sm text-neutral-600">Loading candidates…</p>
                    ) : candidates.length === 0 ? (
                        <p className="text-sm text-amber-800">No eligible artisans found for this job.</p>
                    ) : (
                        <div className="grid gap-2 sm:grid-cols-2">
                            {candidates.map((c) => (
                                <div
                                    key={`${c.profile_id}-${c.user_id}`}
                                    className="flex items-center gap-3 rounded-lg border border-neutral-200 px-3 py-2"
                                >
                                    <EntityAvatar url={c.avatar_url} fallback={c.name} sizeClassName="h-11 w-11" />
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-sm font-medium text-neutral-900">{c.name}</p>
                                        <p className="text-[11px] text-neutral-500">#{c.profile_id}</p>
                                    </div>
                                    <button
                                        type="button"
                                        disabled={!c.user_id || busy}
                                        className="shrink-0 rounded-md bg-brand px-3 py-1.5 text-xs font-semibold text-white hover:opacity-90 disabled:opacity-40"
                                        onClick={() => {
                                            if (!c.user_id || !selectedId) {
                                                return;
                                            }

                                            router.patch(
                                                `/admin/jobs/${selectedId}/assign`,
                                                {
                                                    artisan_user_id: c.user_id,
                                                },
                                                {
                                                    preserveScroll: true,
                                                    onStart: () => setBusy(true),
                                                    onFinish: () => setBusy(false),
                                                    onSuccess: () =>
                                                        router.reload({ only: ['unassignedPaginator'], preserveScroll: true }),
                                                },
                                            );
                                        }}
                                    >
                                        Assign
                                    </button>
                                </div>
                            ))}
                        </div>
                    )}
                </section>
            </div>
        </AdminLayout>
    );
}
