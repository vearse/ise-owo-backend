import { Link, router } from '@inertiajs/react';
import { useCallback, useEffect, useMemo, useState } from 'react';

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
    state_id?: number | null;
    state_name?: string | null;
    lga_name?: string | null;
};

type StateOption = { id: number; name: string };

type Candidate = {
    profile_id: number;
    user_id: number | null;
    name: string;
    phone?: string | null;
    avatar_url: string | null;
    tier?: string | null;
    average_rating?: string | null;
    total_jobs?: number;
    total_reviews?: number;
    years_experience?: number;
    is_available?: boolean;
    base_state_name?: string | null;
    base_lga_name?: string | null;
    score?: number;
    offer_sent?: boolean;
};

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
    states,
}: {
    unassignedPaginator: LaravelPaginator<JobPreview>;
    initialJobId?: number | null;
    states: StateOption[];
}) {
    const [selectedId, setSelectedId] = useState<number | null>(initialJobId ?? unassignedPaginator.data[0]?.id ?? null);
    const [candidates, setCandidates] = useState<Candidate[]>([]);
    const [loadingCand, setLoadingCand] = useState(false);
    const [busy, setBusy] = useState(false);
    const [stateFilter, setStateFilter] = useState<string>('');

    const selectedJob = useMemo(
        () => unassignedPaginator.data.find((job) => job.id === selectedId) ?? null,
        [selectedId, unassignedPaginator.data],
    );

    useEffect(() => {
        if (typeof initialJobId === 'number' && initialJobId > 0) {
            setSelectedId(initialJobId);
        }
    }, [initialJobId]);

    useEffect(() => {
        if (selectedJob?.state_id) {
            setStateFilter(String(selectedJob.state_id));
        } else {
            setStateFilter('');
        }
    }, [selectedJob?.id, selectedJob?.state_id]);

    const resolvedStateId = useMemo(() => {
        if (stateFilter === '0') {
            return 0;
        }
        if (stateFilter !== '') {
            return Number(stateFilter);
        }

        return selectedJob?.state_id ?? 0;
    }, [stateFilter, selectedJob?.state_id]);

    const loadCandidates = useCallback(async (jobId: number, stateId: number) => {
        setLoadingCand(true);
        try {
            const params = new URLSearchParams({
                job_id: String(jobId),
                state_id: String(stateId),
            });

            const res = await fetch(`/admin/dispatch/candidates?${params.toString()}`, {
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

        void loadCandidates(selectedId, resolvedStateId);
    }, [selectedId, resolvedStateId, loadCandidates]);

    const stateFilterLabel = useMemo(() => {
        if (stateFilter === '0') {
            return 'All states';
        }
        if (stateFilter === '') {
            return selectedJob?.state_name ? `Job state (${selectedJob.state_name})` : 'Job state';
        }

        return states.find((s) => String(s.id) === stateFilter)?.name ?? 'Selected state';
    }, [stateFilter, selectedJob?.state_name, states]);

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
                                    {job.state_name || job.lga_name ? (
                                        <p className="mt-1 text-[11px] text-neutral-500">
                                            {[job.lga_name, job.state_name].filter(Boolean).join(', ')}
                                        </p>
                                    ) : null}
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
                    <div className="mb-4 flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <h2 className="text-sm font-semibold text-neutral-900">Eligible artisans</h2>
                            <p className="mt-1 text-xs text-neutral-600">
                                Send an offer for the artisan to accept in the app, or Accept to assign them now.
                            </p>
                        </div>
                        <div className="flex min-w-[200px] flex-col gap-1">
                            <label className="text-xs font-medium uppercase text-neutral-600" htmlFor="dispatch-state-filter">
                                Filter by state
                            </label>
                            <select
                                id="dispatch-state-filter"
                                value={stateFilter === '' && selectedJob?.state_id ? String(selectedJob.state_id) : stateFilter || (selectedJob?.state_id ? String(selectedJob.state_id) : '0')}
                                className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                                onChange={(e) => setStateFilter(e.target.value)}
                            >
                                {selectedJob?.state_id ? (
                                    <option value={String(selectedJob.state_id)}>
                                        Job state{selectedJob.state_name ? ` (${selectedJob.state_name})` : ''}
                                    </option>
                                ) : null}
                                <option value="0">All states</option>
                                {states
                                    .filter((s) => s.id !== selectedJob?.state_id)
                                    .map((state) => (
                                        <option key={state.id} value={String(state.id)}>
                                            {state.name}
                                        </option>
                                    ))}
                            </select>
                        </div>
                    </div>
                    <p className="mb-4 text-[11px] text-neutral-500">Showing artisans in: {stateFilterLabel}</p>
                    {!selectedId ? (
                        <p className="text-sm text-neutral-700">Pick a booking on the left.</p>
                    ) : loadingCand ? (
                        <p className="text-sm text-neutral-600">Loading candidates…</p>
                    ) : candidates.length === 0 ? (
                        <p className="text-sm text-amber-800">No eligible artisans found for this job in {stateFilterLabel}.</p>
                    ) : (
                        <div className="grid gap-3 sm:grid-cols-2">
                            {candidates.map((c) => (
                                <div
                                    key={`${c.profile_id}-${c.user_id}`}
                                    className="flex flex-col gap-3 rounded-lg border border-neutral-200 px-3 py-3"
                                >
                                    <div className="flex items-start gap-3">
                                        <EntityAvatar url={c.avatar_url} fallback={c.name} sizeClassName="h-11 w-11" />
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-sm font-semibold text-neutral-900">{c.name}</p>
                                            <p className="text-[11px] text-neutral-500">Profile #{c.profile_id}</p>
                                            {c.phone ? <p className="text-[11px] text-neutral-600">{c.phone}</p> : null}
                                        </div>
                                        {c.score != null ? (
                                            <span className="shrink-0 rounded-full bg-neutral-100 px-2 py-0.5 text-[10px] font-semibold text-neutral-700">
                                                Score {c.score}
                                            </span>
                                        ) : null}
                                    </div>
                                    <dl className="grid grid-cols-2 gap-x-3 gap-y-1 text-[11px] text-neutral-600">
                                        <div>
                                            <dt className="text-neutral-500">Tier</dt>
                                            <dd className="font-medium capitalize text-neutral-800">{c.tier ?? '—'}</dd>
                                        </div>
                                        <div>
                                            <dt className="text-neutral-500">Rating</dt>
                                            <dd className="font-medium text-neutral-800">
                                                {c.average_rating ?? '—'}
                                                {c.total_reviews != null ? ` (${c.total_reviews})` : ''}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-neutral-500">Jobs</dt>
                                            <dd className="font-medium text-neutral-800">{c.total_jobs ?? 0}</dd>
                                        </div>
                                        <div>
                                            <dt className="text-neutral-500">Experience</dt>
                                            <dd className="font-medium text-neutral-800">{c.years_experience ?? 0} yrs</dd>
                                        </div>
                                        <div className="col-span-2">
                                            <dt className="text-neutral-500">Location</dt>
                                            <dd className="font-medium text-neutral-800">
                                                {[c.base_lga_name, c.base_state_name].filter(Boolean).join(', ') || '—'}
                                            </dd>
                                        </div>
                                    </dl>
                                    <div className="flex items-center gap-2">
                                        <button
                                            type="button"
                                            disabled={!c.user_id || busy}
                                            className="shrink-0 rounded-md border border-emerald-600/40 bg-emerald-50 px-2.5 py-1.5 text-[11px] font-semibold text-emerald-800 hover:bg-emerald-100 disabled:opacity-40"
                                            onClick={() => {
                                                if (!c.user_id || !selectedId) {
                                                    return;
                                                }

                                                router.patch(
                                                    `/admin/jobs/${selectedId}/accept-artisan`,
                                                    {
                                                        artisan_user_id: c.user_id,
                                                    },
                                                    {
                                                        preserveScroll: true,
                                                        onStart: () => setBusy(true),
                                                        onFinish: () => setBusy(false),
                                                        onSuccess: () => {
                                                            void loadCandidates(selectedId, resolvedStateId);
                                                        },
                                                    },
                                                );
                                            }}
                                        >
                                            Accept
                                        </button>
                                        <button
                                            type="button"
                                            disabled={!c.user_id || busy}
                                            className={`min-w-0 flex-1 rounded-md px-3 py-2 text-xs font-semibold disabled:opacity-40 ${
                                                c.offer_sent
                                                    ? 'border border-brand/40 bg-brand/5 text-brand hover:bg-brand/10'
                                                    : 'bg-brand text-white hover:opacity-90'
                                            }`}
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
                                                        onSuccess: () => {
                                                            void loadCandidates(selectedId, resolvedStateId);
                                                        },
                                                    },
                                                );
                                            }}
                                        >
                                            {c.offer_sent ? 'Resend offer' : 'Send offer'}
                                        </button>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </section>
            </div>
        </AdminLayout>
    );
}
