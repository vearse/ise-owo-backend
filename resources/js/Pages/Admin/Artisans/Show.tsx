import { Link, router, usePage } from '@inertiajs/react';
import { useMemo } from 'react';

import { AdminMediaPreview } from '@/components/admin/AdminMediaLightbox';
import AdminDetailProfilePhoto from '@/components/admin/AdminDetailProfilePhoto';
import ArtisanStrikesPanel, {
    type StrikeRow,
    type SuspensionState,
} from '@/components/admin/ArtisanStrikesPanel';
import AdminWhatsAppOutreachCard from '@/components/admin/AdminWhatsAppOutreachCard';
import AdminLayout from '@/Layouts/AdminLayout';
import { type AdminMediaItem, buildAdminProfileGallery } from '@/lib/adminMedia';
import { useAdminCan, useIsSuperRole } from '@/hooks/useAdminCan';

type UserSlice = {
    id: number;
    name?: string | null;
    username?: string | null;
    phone?: string | null;
    email?: string | null;
    avatar_url?: string | null;
    kyc?: KycSlice | null;
};

type KycSlice = {
    nin_status?: string | null;
    nin_verified?: boolean;
    nin_verified_at?: string | null;
    nin_first_name?: string | null;
    nin_last_name?: string | null;
    nin_gender?: string | null;
    nin_age?: number | null;
    nin_age_band?: string | null;
    nin_date_of_birth?: string | null;
    nin_date_of_birth?: string | null;
    nin_failure_reason?: string | null;
    face_verified?: boolean;
    nin_photo_url?: string | null;
};
type GeoSlice = { name?: string | null };
type CertRow = {
    id: number;
    title?: string | null;
    issuing_body?: string | null;
    file_url?: string | null;
    file_type?: string | null;
    file_public_url?: string | null;
    is_visible?: boolean;
    service_category?: { name?: string | null };
};
type PackageRow = {
    id: number;
    name?: string | null;
    label?: string | null;
    price?: string | number | null;
    is_active?: boolean;
};
type ServiceRow = {
    id: number;
    status?: string | null;
    is_primary?: boolean;
    is_hidden_from_customers?: boolean;
    price_amount?: string | number | null;
    price_type?: string | null;
    updated_at?: string | null;
    service?: { name?: string | null; icon?: string | null };
    service_category?: { name?: string | null };
    packages?: PackageRow[];
};

type ArtisanToolRow = {
    id: number;
    name: string;
    category?: string | null;
    status: 'owned' | 'planned';
};

type WeeklyAvailabilityRow = {
    day_of_week: number;
    day_label: string;
    start_time: string;
    end_time: string;
    is_available: boolean;
};

type ArtisanProfileShow = {
    id: number;
    profile_status: string | null;
    bio: string | null;
    brand_name?: string | null;
    years_experience?: number | null;
    tier?: string | null;
    whatsapp_number: string | null;
    whatsapp_verified?: boolean;
    is_available?: boolean;
    average_rating?: string | number | null;
    total_jobs?: number | null;
    completed_jobs_count?: number;
    assigned_jobs_count?: number;
    job_completion_rate_percent?: number;
    total_reviews?: number | null;
    coverage_lga_ids?: unknown;
    user?: UserSlice;
    base_state?: GeoSlice;
    base_lga?: GeoSlice;
    certifications?: CertRow[];
    services?: ServiceRow[];
    owned_tools?: ArtisanToolRow[];
    planned_tools?: ArtisanToolRow[];
    weekly_availability?: WeeklyAvailabilityRow[];
    preferred_catalog_service?: { name?: string | null } | null;
    portfolio_photos?: PortfolioPhotoRow[];
};

type PortfolioPhotoRow = {
    id: number;
    caption?: string | null;
    photo_url?: string | null;
    photo_public_url?: string | null;
    is_visible?: boolean;
    sort_order?: number | null;
    service_category?: { name?: string | null };
};

export default function Show({
    profile,
    tierPromotion,
    strikes,
    suspension,
}: {
    profile: ArtisanProfileShow;
    tierPromotion?: {
        eligible: boolean;
        years_experience: number;
        verified_certifications: number;
        user_age?: number | null;
        promotion_path?: string | null;
        message: string;
    };
    strikes: StrikeRow[];
    suspension: SuspensionState;
}) {
    const canUpdateServices = useAdminCan('artisans.update');
    const canViewUsers = useAdminCan('users.view');
    const canJobs = useAdminCan('jobs.view');
    const isSuperAdmin = useIsSuperRole();
    const flashSuccess = (usePage().props.flash as { success?: string } | undefined)?.success;
    const flashError = (usePage().props.flash as { error?: string } | undefined)?.error;
    const isStarter = (profile.tier ?? 'starter').toLowerCase() === 'starter';

    const portfolioMediaItems = useMemo((): AdminMediaItem[] => {
        return (profile.portfolio_photos ?? []).flatMap((photo) => {
            const url = portfolioPhotoSrc(photo);
            if (!url) {
                return [];
            }

            return [
                {
                    url,
                    label: photo.caption ?? 'Portfolio photo',
                    details: [
                        { label: 'Category', value: photo.service_category?.name ?? '—' },
                        {
                            label: 'Visibility',
                            value: photo.is_visible === false ? 'Hidden from customers' : 'Visible to customers',
                        },
                    ],
                },
            ];
        });
    }, [profile.portfolio_photos]);

    const galleryMediaItems = useMemo(
        () =>
            buildAdminProfileGallery({
                profileUrl: profile.user?.avatar_url,
                profileLabel: `${profile.user?.name ?? 'Artisan'} profile photo`,
                portfolio: portfolioMediaItems,
            }),
        [portfolioMediaItems, profile.user?.avatar_url, profile.user?.name],
    );

    const coverage = formatCoverage(profile.coverage_lga_ids);

    return (
        <AdminLayout title={profile.user?.name ?? 'Artisan'}>
            <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
                <Link href="/admin/artisans" className="text-sm font-semibold text-brand underline">
                    ← Back to artisans
                </Link>
                {canUpdateServices && isStarter ? (
                    <div className="flex flex-col items-end gap-1">
                        <button
                            type="button"
                            className="rounded-lg border border-brand/30 bg-brand-light/40 px-3 py-2 text-sm font-semibold text-brand hover:bg-brand-light disabled:cursor-not-allowed disabled:opacity-50"
                            disabled={!tierPromotion?.eligible}
                            title={
                                tierPromotion?.message ??
                                'Promote Starter → Experience when 4+ years (with certification) or age above 27 with 5+ years (no certificate).'
                            }
                            onClick={() =>
                                router.patch(`/admin/artisans/${profile.id}/tier/recalculate`, {}, { preserveScroll: true })
                            }
                        >
                            Promote to Experience
                        </button>
                        {tierPromotion && !tierPromotion.eligible ? (
                            <p className="max-w-xs text-right text-[11px] text-neutral-500">{tierPromotion.message}</p>
                        ) : null}
                    </div>
                ) : null}
                {canViewUsers && profile.user?.id != null ? (
                    <div className="flex flex-wrap gap-3 text-sm font-semibold">
                        <Link href={`/admin/users/${profile.user.id}`} prefetch className="text-brand underline">
                            Customer account
                        </Link>
                        {canJobs ? (
                            <Link
                                href={`/admin/users/${profile.user.id}/jobs?perspective=artisan`}
                                prefetch
                                className="text-brand underline"
                            >
                                Jobs as artisan
                            </Link>
                        ) : null}
                    </div>
                ) : null}
            </div>
            {flashSuccess ? (
                <p className="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                    {flashSuccess}
                </p>
            ) : null}
            {flashError ? (
                <p className="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-900">
                    {flashError}
                </p>
            ) : null}

            <div className="grid gap-6 lg:grid-cols-[minmax(0,360px)_minmax(0,1fr)]">
                <aside className="space-y-4">
                    <AdminDetailProfilePhoto
                        name={profile.user?.name}
                        url={profile.user?.avatar_url}
                        galleryItems={galleryMediaItems}
                    />

                    <div className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                        <h3 className="text-sm font-semibold text-neutral-900">Coverage LGAs</h3>
                        <p className="mt-2 whitespace-pre-wrap font-mono text-xs text-neutral-700">{coverage}</p>
                    </div>

                    <AdminWhatsAppOutreachCard
                        whatsappNumber={profile.whatsapp_number}
                        phoneFallback={profile.user?.phone}
                    />
                    <ArtisanStrikesPanel profileId={profile.id} strikes={strikes} suspension={suspension} />

                    {profile.user?.kyc ? (
                        <div className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                            <h3 className="text-lg font-semibold text-neutral-900">Identity &amp; KYC</h3>
                            <p className="mt-1 text-xs text-neutral-600">NIN number is never shown here for security.</p>
                            <dl className="mt-4 grid gap-3 text-sm text-neutral-800">
                                <Row label="NIN status" value={profile.user.kyc.nin_status ?? '—'} />
                                <Row label="NIN verified" value={profile.user.kyc.nin_verified ? 'Yes' : 'No'} />
                                <Row
                                    label="Name on NIN"
                                    value={
                                        [profile.user.kyc.nin_first_name, profile.user.kyc.nin_last_name].filter(Boolean).join(' ') || '—'
                                    }
                                />
                                <Row label="Gender" value={profile.user.kyc.nin_gender ?? '—'} />
                                <Row
                                    label="Age"
                                    value={
                                        profile.user.kyc.nin_age_band
                                            ?? (profile.user.kyc.nin_age != null
                                                ? `${profile.user.kyc.nin_age} years`
                                                : '—')
                                    }
                                />
                                {isSuperAdmin && profile.user.kyc.nin_age != null ? (
                                    <Row label="Exact age" value={`${profile.user.kyc.nin_age} years`} />
                                ) : null}
                                {isSuperAdmin && profile.user.kyc.nin_date_of_birth ? (
                                    <Row label="Date of birth" value={profile.user.kyc.nin_date_of_birth} />
                                ) : null}
                                <Row label="Face verified" value={profile.user.kyc.face_verified ? 'Yes' : 'No'} />
                                {profile.user.kyc.nin_verified_at ? (
                                    <Row
                                        label="NIN verified at"
                                        value={new Date(profile.user.kyc.nin_verified_at).toLocaleString()}
                                    />
                                ) : null}
                                {profile.user.kyc.nin_failure_reason ? (
                                    <div>
                                        <dt className="text-[11px] font-semibold uppercase text-neutral-500">Failure reason</dt>
                                        <dd className="text-sm text-red-800">{profile.user.kyc.nin_failure_reason}</dd>
                                    </div>
                                ) : null}
                            </dl>
                        </div>
                    ) : null}
                </aside>

                <div className="min-w-0 space-y-4">
                    <div className="rounded-xl border border-neutral-200 bg-white p-6 text-sm shadow-sm">
                        <p className="text-[11px] font-semibold uppercase text-neutral-500">Profile #{profile.id}</p>
                        <div className="mt-3 min-w-0">
                            <h2 className="text-xl font-semibold">{profile.user?.name}</h2>
                            {profile.user?.username ? (
                                <p className="mt-0.5 text-sm font-medium text-neutral-600">@{profile.user.username}</p>
                            ) : null}
                        </div>
                        <dl className="mt-6 grid gap-3 text-neutral-700 sm:grid-cols-2">
                            <Row label="Brand name" value={profile.brand_name?.trim() || '—'} />
                            <Row label="Email" value={profile.user?.email ?? '—'} />
                            <Row label="Phone" value={profile.user?.phone ?? '—'} />
                            {profile.user?.username ? (
                                <Row label="Username" value={`@${profile.user.username}`} />
                            ) : null}
                            <Row label="WhatsApp" value={profile.whatsapp_number ?? '—'} />
                            <Row label="WhatsApp verified" value={profile.whatsapp_verified ? 'Yes' : 'No'} />
                            <Row label="Profile status" value={String(profile.profile_status ?? '—').replace(/_/g, ' ')} />
                            <Row label="Available" value={profile.is_available ? 'Yes' : 'No'} />
                            <Row label="Tier" value={profile.tier ?? '—'} />
                            <Row label="Years experience" value={profile.years_experience != null ? String(profile.years_experience) : '—'} />
                            <Row
                                label="Base"
                                value={`${profile.base_state?.name ?? '—'} / ${profile.base_lga?.name ?? '—'}`}
                            />
                            <Row label="Preferred catalog" value={profile.preferred_catalog_service?.name ?? '—'} />
                            <Row label="Avg rating" value={profile.average_rating != null ? String(profile.average_rating) : '—'} />
                            <Row
                                label="Total completions"
                                value={String(profile.completed_jobs_count ?? profile.total_jobs ?? 0)}
                            />
                            <Row
                                label="Job completion rate"
                                value={
                                    profile.job_completion_rate_percent != null
                                        ? `${profile.job_completion_rate_percent}%`
                                        : '—'
                                }
                            />
                            <Row
                                label="Assigned jobs"
                                value={String(profile.assigned_jobs_count ?? 0)}
                            />
                            <Row label="Platform job tally" value={String(profile.total_jobs ?? 0)} />
                            <Row label="Reviews" value={String(profile.total_reviews ?? 0)} />
                        </dl>
                    </div>

                    <div className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                        <h3 className="text-lg font-semibold text-neutral-900">Bio</h3>
                        <p className="mt-2 text-sm text-neutral-700">{profile.bio?.trim() || 'No bio captured yet.'}</p>
                    </div>

                    <div className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                        <h3 className="text-lg font-semibold text-neutral-900">Weekly availability</h3>
                        <p className="mt-1 text-xs text-neutral-600">
                            Working hours set in the mobile app (0 = Sunday). The &ldquo;Available&rdquo; toggle above is separate.
                        </p>
                        {!profile.weekly_availability?.length ? (
                            <p className="mt-4 text-sm text-neutral-500">No weekly schedule set.</p>
                        ) : (
                            <div className="mt-4 overflow-auto rounded-lg border border-neutral-100">
                                <table className="min-w-full divide-y text-sm">
                                    <thead className="bg-neutral-50 text-left text-[11px] font-semibold uppercase text-neutral-600">
                                        <tr>
                                            <th className="px-4 py-2">Day</th>
                                            <th className="px-4 py-2">Hours</th>
                                            <th className="px-4 py-2">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y">
                                        {profile.weekly_availability.map((row) => (
                                            <tr key={row.day_of_week}>
                                                <td className="px-4 py-2 font-medium text-neutral-900">{row.day_label}</td>
                                                <td className="px-4 py-2 font-mono text-neutral-800">
                                                    {row.is_available
                                                        ? `${row.start_time} – ${row.end_time}`
                                                        : '—'}
                                                </td>
                                                <td className="px-4 py-2">
                                                    <span
                                                        className={`inline-flex rounded-full px-2 py-0.5 text-xs font-semibold ${
                                                            row.is_available
                                                                ? 'bg-emerald-50 text-emerald-900 ring-1 ring-emerald-200'
                                                                : 'bg-neutral-100 text-neutral-600 ring-1 ring-neutral-200'
                                                        }`}
                                                    >
                                                        {row.is_available ? 'Available' : 'Unavailable'}
                                                    </span>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </div>

                    <div className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                        <h3 className="text-lg font-semibold text-neutral-900">Portfolio photos</h3>
                        <p className="mt-1 text-xs text-neutral-600">Portfolio entries as shown to customers respect visibility unless stated.</p>
                        <div className="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4">
                            {profile.portfolio_photos?.map((photo) => {
                                const src = portfolioPhotoSrc(photo);
                                if (!src) {
                                    return null;
                                }
                                const mediaIndex = galleryMediaItems.findIndex((item) => item.url === src);
                                if (mediaIndex < 0) {
                                    return null;
                                }

                                return (
                                    <div key={photo.id} className="overflow-hidden rounded-lg bg-neutral-100 ring-1 ring-neutral-100">
                                        <AdminMediaPreview
                                            items={galleryMediaItems}
                                            index={mediaIndex}
                                            variant="tile"
                                            caption={
                                                <span className="block px-2 py-1 text-[10px] text-neutral-700">
                                                    {photo.caption ?? 'Photo'}
                                                    {photo.service_category?.name ? ` · ${photo.service_category.name}` : ''}
                                                    {photo.is_visible === false ? ' · hidden from customers' : ''}
                                                </span>
                                            }
                                        />
                                    </div>
                                );
                            })}
                        </div>
                        {!portfolioMediaItems.length ? (
                            <p className="mt-3 text-sm text-neutral-500">No portfolio photos uploaded.</p>
                        ) : null}
                    </div>

                    <div className="overflow-auto rounded-xl border border-neutral-200 bg-white shadow-sm">
                        <div className="border-b border-neutral-100 px-4 py-3">
                            <h3 className="text-sm font-semibold text-neutral-900">Certifications</h3>
                        </div>
                        <table className="min-w-full divide-y text-sm">
                            <thead className="bg-neutral-50 text-left text-[11px] font-semibold uppercase text-neutral-600">
                                <tr>
                                    <th className="px-4 py-2">Preview</th>
                                    <th className="px-4 py-2">Title</th>
                                    <th className="px-4 py-2">Issuer</th>
                                    <th className="px-4 py-2">Category</th>
                                    <th className="px-4 py-2">Visible</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {!profile.certifications?.length ? (
                                    <tr>
                                        <td colSpan={5} className="px-4 py-4 text-sm text-neutral-600">
                                            No certifications.
                                        </td>
                                    </tr>
                                ) : (
                                    profile.certifications.map((c) => {
                                        const certItem = certificationMediaItem(c);
                                        const certItems = certItem ? [certItem] : [];

                                        return (
                                            <tr key={c.id}>
                                                <td className="max-w-[100px] px-4 py-2 align-top">
                                                    {certItem ? (
                                                        <AdminMediaPreview items={certItems} index={0} variant="inline" />
                                                    ) : (
                                                        <span className="text-xs text-neutral-400">—</span>
                                                    )}
                                                </td>
                                                <td className="px-4 py-2 align-top">{c.title ?? '—'}</td>
                                                <td className="px-4 py-2 align-top">{c.issuing_body ?? '—'}</td>
                                                <td className="px-4 py-2 align-top">{c.service_category?.name ?? '—'}</td>
                                                <td className="px-4 py-2 align-top">{c.is_visible ? 'Yes' : 'No'}</td>
                                            </tr>
                                        );
                                    })
                                )}
                            </tbody>
                        </table>
                    </div>

                    <div className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                        <h3 className="text-sm font-semibold text-neutral-900">Services</h3>
                        <p className="mt-1 text-xs text-neutral-600">
                            Artisan pause/active controls the mobile app; marketplace visibility hides the offering from customers.
                        </p>
                        <ul className="mt-4 space-y-3">
                            {!profile.services?.length ? (
                                <li className="text-sm text-neutral-600">No artisan services.</li>
                            ) : (
                                profile.services.map((svc) => (
                                    <li key={svc.id} className="rounded-xl border border-neutral-100 bg-neutral-50/50 p-4 ring-1 ring-neutral-100">
                                        <div className="min-w-0">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="font-semibold text-neutral-900">
                                                    {svc.service?.name ?? `Service #${svc.id}`}
                                                </span>
                                                {svc.is_primary ? (
                                                    <span className="rounded bg-neutral-900/5 px-1.5 text-[10px] font-bold uppercase text-neutral-700">
                                                        Primary
                                                    </span>
                                                ) : null}
                                                <span className="text-[10px] font-semibold uppercase text-neutral-500">{svc.status ?? '—'}</span>
                                            </div>
                                            <p className="mt-1 text-xs text-neutral-600">{svc.service_category?.name ?? '—'}</p>
                                            <p className="mt-2 font-mono text-sm text-neutral-800">
                                                {svc.price_amount != null ? `₦${svc.price_amount}` : '—'}{' '}
                                                <span className="font-sans text-xs text-neutral-500">{svc.price_type ?? ''}</span>
                                            </p>
                                            {svc.packages?.length ? (
                                                <p className="mt-2 text-xs text-neutral-700">
                                                    {svc.packages
                                                        .map((p) => `${p.name ?? p.label ?? 'Pkg'} (${p.price != null ? `₦${p.price}` : '—'})`)
                                                        .join(' · ')}
                                                </p>
                                            ) : null}
                                            <div className="mt-3">
                                                <MarketplaceToggle
                                                    profileId={profile.id}
                                                    serviceId={svc.id}
                                                    hidden={Boolean(svc.is_hidden_from_customers)}
                                                    canUpdate={canUpdateServices}
                                                />
                                            </div>
                                        </div>
                                    </li>
                                ))
                            )}
                        </ul>
                    </div>

                    <div className="rounded-lg border border-neutral-200 bg-white p-5 shadow-sm">
                        <h3 className="text-sm font-semibold text-neutral-900">Tools (artisan-owned)</h3>
                        <p className="mt-1 text-xs text-neutral-500">
                            Equipment the artisan marked as owned or planned in the mobile app.
                        </p>
                        <div className="mt-4 grid gap-4 sm:grid-cols-2">
                            <div>
                                <p className="text-xs font-bold uppercase tracking-wide text-neutral-500">Owned</p>
                                <ul className="mt-2 space-y-2">
                                    {(profile.owned_tools ?? []).length === 0 ? (
                                        <li className="text-sm text-neutral-500">None listed</li>
                                    ) : (
                                        (profile.owned_tools ?? []).map((tool) => (
                                            <li key={tool.id} className="rounded-lg bg-neutral-50 px-3 py-2 text-sm text-neutral-800">
                                                <span className="font-medium">{tool.name}</span>
                                                {tool.category ? (
                                                    <span className="text-neutral-500"> · {tool.category}</span>
                                                ) : null}
                                            </li>
                                        ))
                                    )}
                                </ul>
                            </div>
                            <div>
                                <p className="text-xs font-bold uppercase tracking-wide text-neutral-500">Planned</p>
                                <ul className="mt-2 space-y-2">
                                    {(profile.planned_tools ?? []).length === 0 ? (
                                        <li className="text-sm text-neutral-500">None listed</li>
                                    ) : (
                                        (profile.planned_tools ?? []).map((tool) => (
                                            <li key={tool.id} className="rounded-lg bg-neutral-50 px-3 py-2 text-sm text-neutral-800">
                                                <span className="font-medium">{tool.name}</span>
                                                {tool.category ? (
                                                    <span className="text-neutral-500"> · {tool.category}</span>
                                                ) : null}
                                            </li>
                                        ))
                                    )}
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AdminLayout>
    );
}

function portfolioPhotoSrc(ph: PortfolioPhotoRow): string | null {
    return ph.photo_public_url || ph.photo_url || null;
}

function certHref(c: CertRow): string | null {
    return c.file_public_url || c.file_url || null;
}

function certificationMediaItem(c: CertRow): AdminMediaItem | null {
    const url = certHref(c);
    if (!url) {
        return null;
    }

    return {
        url,
        label: c.title ?? 'Certification',
        mimeType: c.file_type,
        details: [
            { label: 'Issuer', value: c.issuing_body ?? '—' },
            { label: 'Category', value: c.service_category?.name ?? '—' },
        ],
    };
}

function MarketplaceToggle({
    profileId,
    serviceId,
    hidden,
    canUpdate,
}: {
    profileId: number;
    serviceId: number;
    hidden: boolean;
    canUpdate: boolean;
}) {
    if (!canUpdate) {
        return <span className="text-xs text-neutral-700">{hidden ? 'Hidden from customers' : 'Visible'}</span>;
    }

    return (
        <button
            type="button"
            className={`rounded-lg px-2 py-1 text-xs font-semibold ${hidden ? 'bg-emerald-50 text-emerald-900 ring-1 ring-emerald-200' : 'bg-amber-50 text-amber-950 ring-1 ring-amber-200'
                }`}
            onClick={() =>
                router.patch(
                    `/admin/artisans/${profileId}/services/${serviceId}`,
                    { is_hidden_from_customers: !hidden },
                    { preserveScroll: true },
                )
            }
        >
            {hidden ? 'Show to customers' : 'Hide from customers'}
        </button>
    );
}

function Row({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <dt className="text-[11px] font-semibold uppercase text-neutral-500">{label}</dt>
            <dd className="text-sm">{value}</dd>
        </div>
    );
}

function formatCoverage(raw: unknown): string {
    if (raw == null) return '—';
    if (Array.isArray(raw)) {
        return raw.length ? raw.join(', ') : '—';
    }
    if (typeof raw === 'string') return raw;

    return JSON.stringify(raw);
}
