import { Link, router, usePage } from '@inertiajs/react';
import { type ReactNode, useState } from 'react';

import AdminLayout from '@/Layouts/AdminLayout';
import { useAdminCan } from '@/hooks/useAdminCan';

type UserSlice = { id: number; name?: string | null; phone?: string | null; email?: string | null; avatar_url?: string | null };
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
    total_reviews?: number | null;
    coverage_lga_ids?: unknown;
    user?: UserSlice;
    base_state?: GeoSlice;
    base_lga?: GeoSlice;
    certifications?: CertRow[];
    services?: ServiceRow[];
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

export default function Show({ profile }: { profile: ArtisanProfileShow }) {
    const canUpdateServices = useAdminCan('artisans.update');
    const canViewUsers = useAdminCan('users.view');
    const canJobs = useAdminCan('jobs.view');
    const flashSuccess = (usePage().props.flash as { success?: string } | undefined)?.success;

    const coverage = formatCoverage(profile.coverage_lga_ids);

    return (
        <AdminLayout title={profile.user?.name ?? 'Artisan'}>
            <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
                <Link href="/admin/artisans" className="text-sm font-semibold text-brand underline">
                    ← Back to artisans
                </Link>
                {canUpdateServices ? (
                    <button
                        type="button"
                        className="rounded-lg border border-brand/30 bg-brand-light/40 px-3 py-2 text-sm font-semibold text-brand hover:bg-brand-light"
                        onClick={() =>
                            router.patch(`/admin/artisans/${profile.id}/tier/recalculate`, {}, { preserveScroll: true })
                        }
                    >
                        Recalculate tier
                    </button>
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

            <div className="grid gap-4 lg:grid-cols-[minmax(0,360px)_1fr]">
                <div className="space-y-4">
                    <div className="rounded-xl border border-neutral-200 bg-white p-6 text-sm shadow-sm">
                        <p className="text-[11px] font-semibold uppercase text-neutral-500">Profile #{profile.id}</p>
                        <div className="mt-3 flex items-start gap-4">
                            <AvatarTile name={profile.user?.name ?? null} url={profile.user?.avatar_url ?? null} />
                            <div className="min-w-0 flex-1">
                                <h2 className="text-xl font-semibold">{profile.user?.name}</h2>
                            </div>
                        </div>
                        {profile.brand_name ? <p className="mt-2 text-sm text-neutral-600">{profile.brand_name}</p> : null}
                        <dl className="mt-6 space-y-3 text-neutral-700">
                            <Row label="Email" value={profile.user?.email ?? '—'} />
                            <Row label="Phone" value={profile.user?.phone ?? '—'} />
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
                            <Row label="Platform job count" value={String(profile.total_jobs ?? 0)} />
                            <Row label="Reviews" value={String(profile.total_reviews ?? 0)} />
                        </dl>
                    </div>
                    <div className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                        <h3 className="text-sm font-semibold text-neutral-900">Coverage LGAs</h3>
                        <p className="mt-2 whitespace-pre-wrap font-mono text-xs text-neutral-700">{coverage}</p>
                    </div>
                </div>

                <div className="space-y-4">
                    <div className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                        <h3 className="text-lg font-semibold text-neutral-900">Bio</h3>
                        <p className="mt-2 text-sm text-neutral-700">{profile.bio?.trim() || 'No bio captured yet.'}</p>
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
                                return (
                                    <a key={photo.id} href={src} target="_blank" rel="noreferrer" className="group overflow-hidden rounded-lg bg-neutral-100 ring-1 ring-neutral-100">
                                        <img src={src} alt={photo.caption ?? ''} className="aspect-square w-full object-cover" />
                                        <span className="block px-2 py-1 text-[10px] text-neutral-700">
                                            {photo.caption ?? 'Photo'}
                                            {photo.service_category?.name ? ` · ${photo.service_category.name}` : ''}
                                            {photo.is_visible === false ? ' · hidden from customers' : ''}
                                        </span>
                                    </a>
                                );
                            }) ?? null}
                        </div>
                        {!profile.portfolio_photos?.some((p) => portfolioPhotoSrc(p)) ? (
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
                                    profile.certifications.map((c) => (
                                        <tr key={c.id}>
                                            <td className="max-w-[100px] px-4 py-2 align-top">{certPreviewCell(c)}</td>
                                            <td className="px-4 py-2 align-top">{c.title ?? '—'}</td>
                                            <td className="px-4 py-2 align-top">{c.issuing_body ?? '—'}</td>
                                            <td className="px-4 py-2 align-top">{c.service_category?.name ?? '—'}</td>
                                            <td className="px-4 py-2 align-top">{c.is_visible ? 'Yes' : 'No'}</td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    <div className="overflow-auto rounded-xl border border-neutral-200 bg-white shadow-sm">
                        <div className="border-b border-neutral-100 px-4 py-3">
                            <h3 className="text-sm font-semibold text-neutral-900">Services</h3>
                            <p className="mt-1 text-xs text-neutral-600">
                                Artisan pause/active controls the mobile app; marketplace visibility hides the offering from customers.
                            </p>
                        </div>
                        <table className="min-w-full divide-y text-sm">
                            <thead className="bg-neutral-50 text-left text-[11px] font-semibold uppercase text-neutral-600">
                                <tr>
                                    {/* <th className="w-14 px-3 py-2">Icon</th> */}
                                    <th className="px-4 py-2">Service</th>
                                    <th className="px-4 py-2">Category</th>
                                    <th className="px-4 py-2">Status</th>
                                    <th className="px-4 py-2">Price</th>
                                    <th className="px-4 py-2">Packages</th>
                                    <th className="px-4 py-2">Marketplace</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {!profile.services?.length ? (
                                    <tr>
                                        <td colSpan={7} className="px-4 py-4 text-sm text-neutral-600">
                                            No artisan services.
                                        </td>
                                    </tr>
                                ) : (
                                    profile.services.map((svc) => (
                                        <tr key={svc.id}>
                                            {/* <td className="px-3 py-2 text-center align-top text-lg">{svc.service?.icon ?? '—'}</td> */}
                                            <td className="px-4 py-2 align-top">
                                                {svc.service?.name ?? `Service #${svc.id}`}
                                                {svc.is_primary ? (
                                                    <span className="ml-2 rounded bg-neutral-100 px-1.5 text-[10px] font-bold uppercase text-neutral-700">
                                                        Primary
                                                    </span>
                                                ) : null}
                                            </td>
                                            <td className="px-4 py-2">{svc.service_category?.name ?? '—'}</td>
                                            <td className="px-4 py-2">
                                                <span className="uppercase">{svc.status ?? '—'}</span>
                                            </td>
                                            <td className="px-4 py-2">
                                                {svc.price_amount != null ? `₦${svc.price_amount}` : '—'}{' '}
                                                <span className="text-xs text-neutral-500">{svc.price_type ?? ''}</span>
                                            </td>
                                            <td className="max-w-[200px] px-4 py-2 text-xs text-neutral-700">
                                                {svc.packages?.length
                                                    ? svc.packages
                                                        .map((p) => `${p.name ?? p.label ?? 'Pkg'} (${p.price != null ? `₦${p.price}` : '—'})`)
                                                        .join(' · ')
                                                    : '—'}
                                            </td>
                                            <td className="px-4 py-2">
                                                <MarketplaceToggle
                                                    profileId={profile.id}
                                                    serviceId={svc.id}
                                                    hidden={Boolean(svc.is_hidden_from_customers)}
                                                    canUpdate={canUpdateServices}
                                                />
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AdminLayout>
    );
}

function AvatarTile({ name, url }: { name: string | null; url: string | null }) {
    const initial = name?.slice(0, 2).toUpperCase() ?? '?';
    const [badImage, setBadImage] = useState(false);

    return (
        <span className="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-neutral-100 text-lg font-semibold text-neutral-600">
            {url && !badImage ? (
                <img src={url} alt="" className="h-full w-full object-cover" onError={() => setBadImage(true)} />
            ) : (
                initial
            )}
        </span>
    );
}

function portfolioPhotoSrc(ph: PortfolioPhotoRow): string | null {
    return ph.photo_public_url || ph.photo_url || null;
}

function certHref(c: CertRow): string | null {
    return c.file_public_url || c.file_url || null;
}

function certPreviewCell(c: CertRow): ReactNode {
    const href = certHref(c);
    const mime = (c.file_type ?? '').toLowerCase();
    const isImage = mime.startsWith('image') && href;
    const openLabel = mime.includes('pdf') ? 'Open PDF' : 'Open doc';

    if (isImage) {
        return (
            <a href={href!} target="_blank" rel="noreferrer">
                <img src={href!} alt="" className="h-14 w-14 rounded-md object-cover ring-1 ring-neutral-100" />
            </a>
        );
    }

    return href ? (
        <a href={href} target="_blank" rel="noreferrer" className="break-all text-[11px] font-semibold text-brand underline underline-offset-2">
            {openLabel}
        </a>
    ) : (
        <span className="text-xs text-neutral-400">—</span>
    );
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
