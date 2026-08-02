import { Link, router, useForm } from '@inertiajs/react';
import { useMemo, useState, type FormEvent } from 'react';

import { AdminClickableAvatar } from '@/components/admin/AdminClickableAvatar';
import { AdminMediaPreview } from '@/components/admin/AdminMediaLightbox';
import AdminWhatsAppOutreachCard from '@/components/admin/AdminWhatsAppOutreachCard';
import AdminLayout from '@/Layouts/AdminLayout';
import { verificationWhatsAppPresets } from '@/lib/adminWhatsApp';
import { type AdminMediaItem, buildAdminProfileGallery } from '@/lib/adminMedia';
import { useAdminCan, useIsSuperRole } from '@/hooks/useAdminCan';

type LaravelPaginator<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type QueueRow = {
    id: number;
    updated_at: string | null;
    profile_status?: string | null;
    profile_completion_percent?: number | null;
    user?: { id?: number | null; name?: string | null; avatar_url?: string | null };
};

type ArtisanDetail =
    | null
    | {
          id: number;
          profile_status: string | null;
          rejection_reason?: string | null;
          bio?: string | null;
          brand_name?: string | null;
          work_address?: string | null;
          tier?: string | null;
          years_experience?: number | null;
          total_jobs?: number | null;
          completed_jobs_count?: number;
          job_completion_rate_percent?: number;
          profile_completion_percent?: number;
          readiness?: {
              steps?: Record<string, boolean>;
              completion?: number;
          };
          whatsapp_number?: string | null;
          whatsapp_verified?: boolean;
          verification_submitted_at?: string | null;
          verification_review_started_at?: string | null;
          preferred_catalog_service?: { id?: number | null; name?: string | null } | null;
          base_state?: { name?: string | null };
          base_lga?: { name?: string | null };
          coverage_lga_ids?: unknown;
          user?: {
              id?: number;
              name?: string | null;
              phone?: string | null;
              email?: string | null;
              avatar_url?: string | null;
              kyc?: KycSlice | null;
          };
          portfolio_photos?: PortfolioPhotoRow[];
          certifications?: CertificationRow[];
          services?: ArtisanServiceVerificationRow[];
      };

type KycSlice = {
    nin_status?: string | null;
    nin_verified?: boolean;
    nin_photo_url?: string | null;
    face_photo?: string | null;
    face_verified?: boolean;
    nin_first_name?: string | null;
    nin_last_name?: string | null;
    nin_gender?: string | null;
    nin_age?: number | null;
    nin_age_band?: string | null;
    nin_date_of_birth?: string | null;
    nin_failure_reason?: string | null;
    nin_verified_at?: string | null;
    nin_admin_verification_detail?: string | null;
};

type PortfolioPhotoRow = {
    id: number;
    caption?: string | null;
    photo_url?: string | null;
    sort_order?: number | null;
    is_visible?: boolean;
    service_category_name?: string | null;
    linked_service_name?: string | null;
};

type CertificationRow = {
    id: number;
    title?: string | null;
    issuing_body?: string | null;
    file_url?: string | null;
    file_type?: string | null;
    is_visible?: boolean;
    verification_status?: string | null;
    service_category?: { name?: string | null };
};

type ArtisanServiceVerificationRow = {
    id: number;
    price_amount?: string | number | null;
    price_type?: string | null;
    status?: string | null;
    is_primary?: boolean;
    service?: { name?: string | null; icon?: string | null };
    service_category?: { name?: string | null };
};

type FiltersShape = {
    detail: number | null;
    per_page: number;
    bucket: 'incomplete' | 'submitted' | 'verified' | 'rejected';
    search?: string;
};

type CatalogServiceOption = {
    id: number;
    name: string;
    icon?: string | null;
    category_name?: string | null;
    default_price?: number | null;
    packages: Array<{ name: string; price: number }>;
};

type AuditLogRow = {
    id: number;
    action: string;
    actor_label: string | null;
    actor_user_id?: number | null;
    actor_admin_id?: number | null;
    auditable_label: string | null;
    old_values?: Record<string, unknown>;
    new_values?: Record<string, unknown>;
    metadata?: Record<string, unknown>;
    ip_address?: string | null;
    created_at?: string | null;
};

const bucketLabels: Record<FiltersShape['bucket'], string> = {
    incomplete: 'Incomplete drafts',
    submitted: 'Submitted for review',
    verified: 'Verified',
    rejected: 'Rejected / Suspended',
};

export default function Verification({
    profilesPaginator,
    detail,
    filters,
    auditLogs = [],
    catalogServices = [],
}: {
    profilesPaginator: LaravelPaginator<QueueRow>;
    detail: ArtisanDetail;
    filters: FiltersShape;
    auditLogs?: AuditLogRow[];
    catalogServices?: CatalogServiceOption[];
}) {
    const canOverrideNin = useAdminCan('artisans.nin_override');
    const isSuperAdmin = useIsSuperRole();
    const rejectForm = useForm({ reason: '' });
    const ninForm = useForm({
        nin_verified: false,
        nin_status: 'verified',
        reason: '',
        admin_details: '',
    });
    const assignServiceForm = useForm({ service_id: '' as string | number });
    const [showReject, setShowReject] = useState(false);
    const [showNin, setShowNin] = useState(false);
    const [showAssignService, setShowAssignService] = useState(false);
    const [searchInput, setSearchInput] = useState(filters.search ?? '');
    const [servicePickerQuery, setServicePickerQuery] = useState('');

    const portfolioMediaItems = useMemo((): AdminMediaItem[] => {
        return (detail?.portfolio_photos ?? [])
            .filter((photo) => Boolean(photo.photo_url))
            .map((photo) => ({
                url: photo.photo_url!,
                label: photo.caption ?? 'Portfolio photo',
                details: [
                    { label: 'Linked service', value: photo.linked_service_name ?? '—' },
                    { label: 'Category', value: photo.service_category_name ?? '—' },
                    {
                        label: 'Visibility',
                        value: photo.is_visible === false ? 'Hidden from customers' : 'Visible to customers',
                    },
                ],
            }));
    }, [detail?.portfolio_photos]);

    const galleryMediaItems = useMemo(
        () =>
            buildAdminProfileGallery({
                profileUrl: detail?.user?.avatar_url,
                profileLabel: `${detail?.user?.name ?? 'Artisan'} profile photo`,
                portfolio: portfolioMediaItems,
            }),
        [
            detail?.user?.avatar_url,
            detail?.user?.name,
            portfolioMediaItems,
        ],
    );

    const verificationPresets = useMemo(
        () =>
            verificationWhatsAppPresets(
                detail?.readiness?.steps,
                detail?.profile_completion_percent ?? detail?.readiness?.completion,
                detail?.rejection_reason,
            ),
        [detail?.readiness?.steps, detail?.profile_completion_percent, detail?.readiness?.completion, detail?.rejection_reason],
    );

    const selectProfile = useMemo(() => profilesPaginator.data, [profilesPaginator.data]);

    function openDetail(id: number): void {
        router.get(
            '/admin/verification',
            {
                detail: id,
                bucket: filters.bucket,
                page: profilesPaginator.current_page,
                per_page: filters.per_page,
                search: filters.search || undefined,
            },
            { preserveState: false, preserveScroll: true },
        );
    }

    function bucketHrefFor(b: FiltersShape['bucket']): string {
        const qs = new URLSearchParams({
            bucket: b,
            per_page: String(filters.per_page),
        });
        if (filters.search?.trim()) {
            qs.set('search', filters.search.trim());
        }
        return `/admin/verification?${qs.toString()}`;
    }

    function submitSearch(event: FormEvent): void {
        event.preventDefault();
        router.get(
            '/admin/verification',
            {
                bucket: filters.bucket,
                per_page: filters.per_page,
                search: searchInput.trim() || undefined,
            },
            { preserveState: false, preserveScroll: true },
        );
    }

    const filteredCatalog = useMemo(() => {
        const q = servicePickerQuery.trim().toLowerCase();
        if (!q) {
            return catalogServices;
        }
        return catalogServices.filter(
            (s) =>
                s.name.toLowerCase().includes(q) ||
                (s.category_name ?? '').toLowerCase().includes(q),
        );
    }, [catalogServices, servicePickerQuery]);

    const canAssignService =
        filters.bucket === 'incomplete' &&
        detail != null &&
        (detail.services?.length ?? 0) === 0;

    return (
        <AdminLayout title="Verification queue">
            <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
                <div className="flex flex-wrap gap-2">
                {(Object.keys(bucketLabels) as FiltersShape['bucket'][]).map((b) => {
                    const active = filters.bucket === b;
                    return (
                        <Link
                            key={b}
                            href={bucketHrefFor(b)}
                            prefetch
                            className={`rounded-full px-4 py-2 text-sm font-semibold transition ${
                                active ? 'bg-brand text-brand-foreground shadow-sm' : 'border border-neutral-200 bg-white text-neutral-700 hover:bg-neutral-50'
                            }`}
                        >
                            {bucketLabels[b]}
                        </Link>
                    );
                })}
                </div>
                <Link
                    href="/admin/verification/certifications"
                    className="rounded-full border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-900 hover:bg-emerald-100"
                >
                    Certification queue
                </Link>
            </div>
            <form onSubmit={submitSearch} className="mb-4 flex flex-wrap items-end gap-2">
                <div className="min-w-[220px] flex-1">
                    <label htmlFor="verification-search" className="mb-1 block text-xs font-semibold uppercase text-neutral-500">
                        Search this tab
                    </label>
                    <input
                        id="verification-search"
                        type="search"
                        value={searchInput}
                        onChange={(e) => setSearchInput(e.target.value)}
                        placeholder="Name, phone, email, username, WhatsApp…"
                        className="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm text-neutral-900"
                    />
                </div>
                <button
                    type="submit"
                    className="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-brand-foreground shadow-sm hover:opacity-95"
                >
                    Search
                </button>
                {filters.search ? (
                    <button
                        type="button"
                        className="rounded-lg border border-neutral-300 bg-white px-4 py-2 text-sm font-semibold text-neutral-700 hover:bg-neutral-50"
                        onClick={() => {
                            setSearchInput('');
                            router.get(
                                '/admin/verification',
                                { bucket: filters.bucket, per_page: filters.per_page },
                                { preserveState: false },
                            );
                        }}
                    >
                        Clear
                    </button>
                ) : null}
            </form>
            <div className="flex min-h-[70vh] flex-col gap-4 lg:flex-row">
                <aside className="w-full shrink-0 border border-neutral-200 bg-white shadow-sm lg:max-w-sm lg:self-start">
                    <div className="border-b border-neutral-100 px-4 py-3 text-sm font-semibold">
                        Queue ({profilesPaginator.total}) · {bucketLabels[filters.bucket]}
                    </div>
                    <ul className="max-h-[calc(100vh-200px)] divide-y divide-neutral-100 overflow-y-auto text-sm">
                        {selectProfile.map((profile) => {
                            const selected =
                                filters.detail === profile.id || (!filters.detail && selectProfile[0]?.id === profile.id);
                            return (
                                <li key={profile.id}>
                                    <button
                                        type="button"
                                        onClick={() => openDetail(profile.id)}
                                        className={`flex w-full items-center gap-3 px-4 py-3 text-left hover:bg-neutral-50 ${
                                            selected ? 'border-l-4 border-brand bg-brand-light/35' : ''
                                        }`}
                                    >
                                        <AdminClickableAvatar
                                            name={profile.user?.name}
                                            url={profile.user?.avatar_url}
                                            galleryItems={
                                                profile.user?.avatar_url?.trim()
                                                    ? [
                                                          {
                                                              url: profile.user.avatar_url.trim(),
                                                              label: `${profile.user?.name ?? 'Artisan'} profile photo`,
                                                          },
                                                      ]
                                                    : undefined
                                            }
                                            size="sm"
                                            shape="circle"
                                            stopPropagation
                                        />
                                        <span className="min-w-0 flex-1">
                                            <span className="flex items-center justify-between gap-2">
                                                <span className="font-semibold text-neutral-900">{profile.user?.name ?? 'Unknown'}</span>
                                                {profile.profile_completion_percent != null ? (
                                                    <span
                                                        className={`shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold tabular-nums ${
                                                            profile.profile_completion_percent >= 90
                                                                ? 'bg-emerald-100 text-emerald-900'
                                                                : profile.profile_completion_percent >= 50
                                                                  ? 'bg-amber-100 text-amber-900'
                                                                  : 'bg-neutral-100 text-neutral-700'
                                                        }`}
                                                    >
                                                        {profile.profile_completion_percent}%
                                                    </span>
                                                ) : null}
                                            </span>
                                            <span className="mt-1 block text-xs text-neutral-500">
                                                {profile.updated_at ? new Date(profile.updated_at).toLocaleString() : '—'}
                                                {profile.profile_status ? (
                                                    <span className="ml-2 text-neutral-400"> · {prettyStatus(profile.profile_status)}</span>
                                                ) : null}
                                            </span>
                                        </span>
                                    </button>
                                </li>
                            );
                        })}
                    </ul>
                    <div className="flex items-center justify-between border-t border-neutral-100 px-3 py-3 text-[11px] text-neutral-600">
                        <span>
                            Page {profilesPaginator.current_page}/{profilesPaginator.last_page}
                        </span>
                        <div className="flex gap-2">
                            <button
                                type="button"
                                className="rounded border px-2 py-1 disabled:opacity-40"
                                disabled={!profilesPaginator.prev_page_url}
                                onClick={() =>
                                    profilesPaginator.prev_page_url &&
                                    router.get(profilesPaginator.prev_page_url, {}, { preserveScroll: true })
                                }
                            >
                                Prev
                            </button>
                            <button
                                type="button"
                                className="rounded border px-2 py-1 disabled:opacity-40"
                                disabled={!profilesPaginator.next_page_url}
                                onClick={() =>
                                    profilesPaginator.next_page_url &&
                                    router.get(profilesPaginator.next_page_url, {}, { preserveScroll: true })
                                }
                            >
                                Next
                            </button>
                        </div>
                    </div>
                </aside>
                <section className="min-w-0 flex-1 rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                    {!detail ? (
                        <PlaceholderEmpty />
                    ) : (
                        <>
                            <div className="flex flex-wrap items-start gap-4 border-b border-neutral-100 pb-4">
                                <AdminClickableAvatar
                                    name={detail.user?.name}
                                    url={detail.user?.avatar_url}
                                    galleryItems={galleryMediaItems}
                                    size="lg"
                                    shape="rounded"
                                />
                                <div className="min-w-0 flex-1">
                                    <p className="text-xs uppercase text-neutral-500">Artisan #{detail.id}</p>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <Link
                                            href={detail.user?.id ? `/admin/users/${detail.user.id}` : '#'}
                                            className="text-xl font-semibold text-brand hover:underline"
                                        >
                                            {detail.user?.name ?? 'Profile'}
                                        </Link>
                                        {detail.user?.id ? (
                                            <Link
                                                href={`/admin/users/${detail.user.id}/audit`}
                                                className="text-xs font-semibold uppercase tracking-wide text-neutral-500 hover:text-brand"
                                            >
                                                View audit log
                                            </Link>
                                        ) : null}
                                    </div>
                                    {detail.brand_name ? (
                                        <p className="text-sm font-medium text-neutral-700">{detail.brand_name}</p>
                                    ) : null}
                                    <dl className="mt-3 grid gap-2 text-xs text-neutral-700 sm:grid-cols-2">
                                        <MiniRow label="Phone" value={detail.user?.phone ?? '—'} />
                                        <MiniRow label="Email" value={detail.user?.email ?? '—'} />
                                        <MiniRow label="WhatsApp" value={detail.whatsapp_number ?? '—'} />
                                        <MiniRow label="Tier" value={detail.tier ?? '—'} />
                                        <MiniRow
                                            label="Onboarding completion"
                                            value={
                                                detail.profile_completion_percent != null
                                                    ? `${detail.profile_completion_percent}%`
                                                    : '—'
                                            }
                                        />
                                        <MiniRow
                                            label="Experience (yrs)"
                                            value={detail.years_experience != null ? String(detail.years_experience) : '—'}
                                        />
                                        <MiniRow label="Submitted" value={formatIsoDate(detail.verification_submitted_at)} />
                                        <MiniRow label="Preferred catalog" value={detail.preferred_catalog_service?.name ?? '—'} />
                                        <MiniRow
                                            label="Base"
                                            value={`${detail.base_state?.name ?? '—'} / ${detail.base_lga?.name ?? '—'}`}
                                        />
                                    </dl>
                                    {detail.work_address ? (
                                        <p className="mt-3 whitespace-pre-wrap text-xs text-neutral-600">
                                            <span className="font-semibold text-neutral-700">Work address</span>: {detail.work_address}
                                        </p>
                                    ) : null}
                                    {detail.bio?.trim() ? (
                                        <p className="mt-3 whitespace-pre-wrap text-xs text-neutral-700">
                                            <span className="font-semibold text-neutral-500">Bio</span>
                                            : {detail.bio}
                                        </p>
                                    ) : (
                                        <p className="mt-3 text-xs text-neutral-400">No bio on file.</p>
                                    )}
                                </div>
                            </div>

                            {filters.bucket === 'incomplete' ? (
                                <div className="mt-6">
                                    <AdminWhatsAppOutreachCard
                                        whatsappNumber={detail.whatsapp_number}
                                        phoneFallback={detail.user?.phone}
                                        presets={verificationPresets}
                                        title="Reach out about incomplete profile"
                                        description="Send the artisan a WhatsApp explaining what is left to complete or why their account is not approved yet."
                                    />
                                </div>
                            ) : null}

                            <div className="mt-6 grid gap-6 lg:grid-cols-2">
                                <div className="rounded-xl border border-neutral-200 bg-neutral-50/50 p-5">
                                    <h3 className="text-base font-semibold text-neutral-900">Identity &amp; KYC</h3>
                                    <p className="mt-2 text-xs text-neutral-600">NIN workflow and selfie verification status. NIN number is never shown.</p>
                                    <dl className="mt-4 grid gap-2 text-xs text-neutral-700">
                                        <MiniRow label="NIN status" value={detail.user?.kyc?.nin_status ?? '—'} />
                                        <MiniRow label="NIN verified (system)" value={detail.user?.kyc?.nin_verified ? 'Yes' : 'No'} />
                                        <MiniRow label="Face verified" value={detail.user?.kyc?.face_verified ? 'Yes' : 'No'} />
                                        <MiniRow
                                            label="NIN holder"
                                            value={
                                                [detail.user?.kyc?.nin_first_name, detail.user?.kyc?.nin_last_name].filter(Boolean).join(' ') || '—'
                                            }
                                        />
                                        <MiniRow label="Gender" value={detail.user?.kyc?.nin_gender ?? '—'} />
                                        <MiniRow
                                            label="Age"
                                            value={
                                                detail.user?.kyc?.nin_age_band
                                                    ?? (detail.user?.kyc?.nin_age != null
                                                        ? `${detail.user.kyc.nin_age} years`
                                                        : '—')
                                            }
                                        />
                                        {isSuperAdmin && detail.user?.kyc?.nin_age != null ? (
                                            <MiniRow label="Exact age" value={`${detail.user.kyc.nin_age} years`} />
                                        ) : null}
                                        {isSuperAdmin && detail.user?.kyc?.nin_date_of_birth ? (
                                            <MiniRow label="Date of birth" value={detail.user.kyc.nin_date_of_birth} />
                                        ) : null}
                                        {detail.user?.kyc?.nin_failure_reason ? (
                                            <MiniRow label="Failure reason" value={detail.user.kyc.nin_failure_reason} />
                                        ) : null}
                                    </dl>
                                    {detail.user?.kyc?.nin_admin_verification_detail?.trim() ? (
                                        <p className="mt-4 whitespace-pre-wrap text-xs text-neutral-600">
                                            <span className="font-semibold text-neutral-800">Manual notes:</span>{' '}
                                            {detail.user.kyc.nin_admin_verification_detail}
                                        </p>
                                    ) : null}
                                    {canOverrideNin ? (
                                        <button
                                            type="button"
                                            className="mt-4 text-xs font-semibold text-brand underline"
                                            onClick={() => setShowNin(true)}
                                        >
                                            Override NIN manually
                                        </button>
                                    ) : null}
                                </div>

                                <div className="rounded-xl border border-neutral-200 bg-neutral-50/50 p-5">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <h3 className="text-base font-semibold text-neutral-900">Services</h3>
                                        {canAssignService ? (
                                            <button
                                                type="button"
                                                className="rounded-lg bg-brand px-3 py-1.5 text-xs font-semibold text-brand-foreground"
                                                onClick={() => {
                                                    assignServiceForm.setData('service_id', '');
                                                    setServicePickerQuery('');
                                                    setShowAssignService(true);
                                                }}
                                            >
                                                Add service
                                            </button>
                                        ) : null}
                                    </div>
                                    <ul className="mt-4 space-y-2 text-xs">
                                        {detail.services?.map((svc) => (
                                            <li key={svc.id} className="rounded-lg bg-white px-3 py-2 ring-1 ring-neutral-100">
                                                <div className="min-w-0">
                                                    <span className="font-semibold text-neutral-900">
                                                            {svc.service?.name ?? `Service ${svc.id}`}
                                                            {svc.is_primary ? (
                                                                <span className="ml-1 rounded bg-neutral-900/5 px-1 text-[10px] font-bold uppercase text-neutral-700">
                                                                    Primary
                                                                </span>
                                                            ) : null}
                                                        </span>
                                                        <span className="mt-1 block text-[11px] text-neutral-500">
                                                            {svc.service_category?.name ?? 'Uncategorised'}
                                                        </span>
                                                        <span className="mt-0.5 font-mono text-[11px] text-neutral-800">
                                                            ₦{svc.price_amount ?? '—'} <span className="font-sans">{svc.price_type ?? ''}</span>
                                                        </span>
                                                        <span className="ml-2 text-[10px] uppercase text-neutral-400">{svc.status ?? ''}</span>
                                                </div>
                                            </li>
                                        )) ?? null}
                                        {!detail.services?.length ? (
                                            <li className="text-neutral-500">
                                                No artisan services synced.
                                                {canAssignService
                                                    ? ' Use Add service to attach one catalog offering with default pricing.'
                                                    : ''}
                                            </li>
                                        ) : null}
                                    </ul>
                                </div>
                            </div>

                            <div className="mt-6 rounded-xl border border-neutral-200 p-5">
                                <h3 className="text-base font-semibold text-neutral-900">Portfolio</h3>
                                <p className="mt-1 text-xs text-neutral-600">Showcase photos and linked catalogue context.</p>
                                <div className="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-4">
                                    {detail.portfolio_photos?.map((photo) => {
                                        if (!photo.photo_url) {
                                            return null;
                                        }
                                        const mediaIndex = galleryMediaItems.findIndex((item) => item.url === photo.photo_url);
                                        if (mediaIndex < 0) {
                                            return null;
                                        }

                                        return (
                                            <div key={photo.id} className="relative overflow-hidden rounded-lg bg-neutral-100 ring-1 ring-neutral-100">
                                                <AdminMediaPreview
                                                    items={galleryMediaItems}
                                                    index={mediaIndex}
                                                    variant="tile"
                                                    caption={
                                                        <span className="absolute inset-x-0 bottom-0 bg-black/55 px-2 py-1 text-[10px] text-white opacity-90">
                                                            {[photo.linked_service_name, photo.service_category_name].filter(Boolean).join(' · ') || 'Photo'}
                                                            {photo.is_visible === false ? ' · hidden from customers' : ''}
                                                        </span>
                                                    }
                                                />
                                            </div>
                                        );
                                    }) ?? null}
                                </div>
                                {!portfolioHasRenderablePhotos(detail.portfolio_photos) ? (
                                    <p className="mt-3 text-xs text-neutral-500">No portfolio photos uploaded.</p>
                                ) : null}
                            </div>

                            <div className="mt-6 rounded-xl border border-neutral-200 p-5">
                                <h3 className="text-base font-semibold text-neutral-900">Certifications</h3>
                                <div className="mt-4 space-y-4">
                                    {detail.certifications?.map((cert) => (
                                        <div
                                            key={cert.id}
                                            className="flex flex-col gap-3 rounded-xl border border-dashed border-neutral-200 bg-white p-4 sm:flex-row"
                                        >
                                            <div className="min-w-0 flex-1 text-xs">
                                                <p className="font-semibold text-neutral-900">{cert.title ?? '—'}</p>
                                                <p className="mt-1 text-neutral-600">{cert.issuing_body ?? ''}</p>
                                                <p className="mt-2 text-neutral-500">
                                                    {cert.service_category?.name ?? '—'} · {cert.verification_status ?? 'no status'}{' '}
                                                    {cert.is_visible === false ? '· hidden from customers' : ''}
                                                </p>
                                            </div>
                                            {(() => {
                                                const certItem = verificationCertificationMediaItem(cert);
                                                const certItems = certItem ? [certItem] : [];

                                                return certItem ? (
                                                    <AdminMediaPreview
                                                        items={certItems}
                                                        index={0}
                                                        variant="tile"
                                                        className="block w-full shrink-0 sm:w-40"
                                                    />
                                                ) : (
                                                    <span className="text-xs text-neutral-400">No file</span>
                                                );
                                            })()}
                                        </div>
                                    )) ?? null}
                                    {!detail.certifications?.length ? (
                                        <p className="text-xs text-neutral-500">No certification documents.</p>
                                    ) : null}
                                </div>
                            </div>

                            <div className="mt-8 space-y-6">
                                <div className="sticky bottom-0 flex flex-wrap justify-end gap-3 border-t border-neutral-100 bg-white px-0 py-4">
                                    <button
                                        type="button"
                                        className="rounded-full border border-red-200 px-5 py-2 text-sm font-semibold text-red-800 hover:bg-red-50"
                                        onClick={() => setShowReject(true)}
                                    >
                                        Reject
                                    </button>
                                    <button
                                        type="button"
                                        className="rounded-full bg-brand px-5 py-2 text-sm font-semibold text-brand-foreground shadow-sm hover:bg-brand-dark"
                                        onClick={() => {
                                            if (window.confirm(`Verify ${detail.user?.name ?? 'this artisan'} for listing?`)) {
                                                router.patch(`/admin/verification/${detail.id}/approve`, {}, { preserveScroll: true });
                                            }
                                        }}
                                    >
                                        Verify
                                    </button>
                                </div>
                            </div>
                        </>
                    )}
                </section>
                {detail && showReject ? (
                    <div className="fixed inset-0 z-50 grid place-items-center bg-black/50 p-4">
                        <div className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                            <h3 className="text-lg font-semibold">Reject artisan</h3>
                            <p className="mt-2 text-sm text-neutral-600">Explain what needs fixing—the artisan will lose pending status.</p>
                            <textarea
                                className="mt-4 w-full rounded-lg border px-3 py-2 text-sm"
                                rows={5}
                                value={rejectForm.data.reason}
                                onChange={(event) => rejectForm.setData('reason', event.target.value)}
                            />
                            <div className="mt-4 flex justify-end gap-2">
                                <button type="button" className="rounded border px-3 py-2 text-sm" onClick={() => setShowReject(false)}>
                                    Cancel
                                </button>
                                <button
                                    type="button"
                                    className="rounded bg-red-700 px-3 py-2 text-sm font-semibold text-white disabled:opacity-40"
                                    disabled={rejectForm.processing || rejectForm.data.reason.trim() === ''}
                                    onClick={() =>
                                        rejectForm.patch(`/admin/verification/${detail.id}/reject`, {
                                            preserveScroll: true,
                                            onSuccess: () => setShowReject(false),
                                        })
                                    }
                                >
                                    Reject & notify
                                </button>
                            </div>
                        </div>
                    </div>
                ) : null}
                {detail && showAssignService && canAssignService ? (
                    <div className="fixed inset-0 z-50 grid place-items-center bg-black/50 p-4">
                        <div className="flex max-h-[85vh] w-full max-w-lg flex-col rounded-2xl bg-white p-6 shadow-xl">
                            <h3 className="text-lg font-semibold text-neutral-900">Add service</h3>
                            <p className="mt-2 text-sm text-neutral-600">
                                Assign one catalog service. Default package pricing from the catalog will be attached
                                automatically.
                            </p>
                            <input
                                type="search"
                                value={servicePickerQuery}
                                onChange={(e) => setServicePickerQuery(e.target.value)}
                                placeholder="Filter services…"
                                className="mt-4 w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            />
                            <ul className="mt-3 max-h-72 space-y-1 overflow-y-auto rounded-lg border border-neutral-200">
                                {filteredCatalog.map((svc) => {
                                    const selected = Number(assignServiceForm.data.service_id) === svc.id;
                                    return (
                                        <li key={svc.id}>
                                            <button
                                                type="button"
                                                onClick={() => assignServiceForm.setData('service_id', svc.id)}
                                                className={`flex w-full items-start justify-between gap-3 px-3 py-2.5 text-left text-sm hover:bg-neutral-50 ${
                                                    selected ? 'bg-brand/5 ring-1 ring-inset ring-brand/30' : ''
                                                }`}
                                            >
                                                <span className="min-w-0">
                                                    <span className="font-semibold text-neutral-900">{svc.name}</span>
                                                    <span className="mt-0.5 block text-xs text-neutral-500">
                                                        {svc.category_name ?? 'Uncategorised'}
                                                    </span>
                                                </span>
                                                <span className="shrink-0 font-mono text-xs text-neutral-700">
                                                    {svc.default_price != null
                                                        ? `₦${Number(svc.default_price).toLocaleString()}`
                                                        : '—'}
                                                </span>
                                            </button>
                                        </li>
                                    );
                                })}
                                {filteredCatalog.length === 0 ? (
                                    <li className="px-3 py-6 text-center text-sm text-neutral-500">No matching services.</li>
                                ) : null}
                            </ul>
                            {assignServiceForm.errors.service_id ? (
                                <p className="mt-2 text-xs text-red-700">{assignServiceForm.errors.service_id}</p>
                            ) : null}
                            <div className="mt-4 flex justify-end gap-2">
                                <button
                                    type="button"
                                    className="rounded border px-3 py-2 text-sm"
                                    onClick={() => setShowAssignService(false)}
                                >
                                    Cancel
                                </button>
                                <button
                                    type="button"
                                    className="rounded bg-brand px-3 py-2 text-sm font-semibold text-brand-foreground disabled:opacity-40"
                                    disabled={
                                        assignServiceForm.processing ||
                                        !assignServiceForm.data.service_id
                                    }
                                    onClick={() =>
                                        assignServiceForm.post(`/admin/verification/${detail.id}/assign-service`, {
                                            preserveScroll: true,
                                            onSuccess: () => {
                                                setShowAssignService(false);
                                                assignServiceForm.reset();
                                            },
                                        })
                                    }
                                >
                                    {assignServiceForm.processing ? 'Saving…' : 'Add with default pricing'}
                                </button>
                            </div>
                        </div>
                    </div>
                ) : null}
                {detail && showNin && canOverrideNin ? (
                    <div className="fixed inset-0 z-50 grid place-items-center bg-black/50 p-4">
                        <div className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                            <h3 className="text-lg font-semibold">Manual NIN override</h3>
                            <label className="mt-4 flex items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    checked={ninForm.data.nin_verified}
                                    onChange={(event) => ninForm.setData('nin_verified', event.target.checked)}
                                />
                                Mark NIN verified
                            </label>
                            <select
                                className="mt-4 w-full rounded border px-3 py-2 text-sm"
                                value={ninForm.data.nin_status}
                                onChange={(event) => ninForm.setData('nin_status', event.target.value)}
                            >
                                <option value="not_submitted">not_submitted</option>
                                <option value="pending">pending</option>
                                <option value="verified">verified</option>
                                <option value="failed">failed</option>
                            </select>
                            <textarea
                                className="mt-4 w-full rounded border px-3 py-2 text-sm"
                                rows={3}
                                placeholder="Audit reason…"
                                value={ninForm.data.reason}
                                onChange={(event) => ninForm.setData('reason', event.target.value)}
                            />
                            <label className="mt-3 block text-xs font-semibold text-neutral-600">
                                Additional details (internal / emergency)
                            </label>
                            <textarea
                                className="mt-1 w-full rounded border px-3 py-2 text-sm"
                                rows={4}
                                placeholder="Optional — stored on KYC for compliance / handover."
                                value={ninForm.data.admin_details}
                                onChange={(event) => ninForm.setData('admin_details', event.target.value)}
                            />
                            <div className="mt-4 flex justify-end gap-2">
                                <button type="button" className="rounded border px-3 py-2 text-sm" onClick={() => setShowNin(false)}>
                                    Cancel
                                </button>
                                <button
                                    type="button"
                                    disabled={ninForm.processing || ninForm.data.reason.trim() === ''}
                                    className="rounded bg-brand px-3 py-2 text-sm font-semibold text-white disabled:opacity-40"
                                    onClick={() =>
                                        ninForm.patch(`/admin/verification/${detail.id}/nin-override`, {
                                            preserveScroll: true,
                                            onSuccess: () => setShowNin(false),
                                        })
                                    }
                                >
                                    Apply override
                                </button>
                            </div>
                        </div>
                    </div>
                ) : null}
            </div>
        </AdminLayout>
    );
}

function verificationCertificationMediaItem(cert: CertificationRow): AdminMediaItem | null {
    if (!cert.file_url) {
        return null;
    }

    return {
        url: cert.file_url,
        label: cert.title ?? 'Certification',
        mimeType: cert.file_type,
        details: [
            { label: 'Issuer', value: cert.issuing_body ?? '—' },
            { label: 'Category', value: cert.service_category?.name ?? '—' },
            { label: 'Status', value: cert.verification_status ?? '—' },
        ],
    };
}

function MiniRow({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <dt className="text-[11px] font-semibold uppercase text-neutral-400">{label}</dt>
            <dd className="text-xs text-neutral-800">{value}</dd>
        </div>
    );
}

function portfolioHasRenderablePhotos(photos: PortfolioPhotoRow[] | undefined): boolean {
    return Boolean(photos?.some((p) => Boolean(p.photo_url)));
}

function prettyStatus(raw: string): string {
    if (raw === 'approved') {
        return 'Verified';
    }

    return raw.replace(/_/g, ' ');
}

function formatIsoDate(raw: string | null | undefined): string {
    if (!raw) {
        return '—';
    }
    const d = new Date(raw);

    return Number.isNaN(d.getTime()) ? raw : d.toLocaleString();
}

function PlaceholderEmpty() {
    return (
        <div className="flex min-h-[40vh] flex-col items-center justify-center text-center">
            <p className="text-lg font-semibold text-neutral-800">Nothing to show here</p>
            <p className="mt-3 max-w-lg text-sm text-neutral-600">
                Switch queues using the pills above when you want incomplete drafts or already verified artisans.
            </p>
            <Link href="/admin/artisans" className="mt-6 text-sm font-semibold text-brand underline">
                Browse artisans
            </Link>
        </div>
    );
}
