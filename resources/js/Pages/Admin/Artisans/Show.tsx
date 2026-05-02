import { Link } from '@inertiajs/react';

import AdminLayout from '@/Layouts/AdminLayout';
import PlaceholderSection from '@/components/admin/PlaceholderSection';

type ArtisanShow = {
    id: number;
    profile_status: string | null;
    bio: string | null;
    whatsapp_number: string | null;
    user?: { id: number; name?: string | null; phone?: string | null; email?: string | null };
    base_state?: { name?: string | null };
    base_lga?: { name?: string | null };
    services?: Array<{ service?: { name?: string }; price_amount?: string | number }>;
};

export default function Show({ profile }: { profile: ArtisanShow }) {
    return (
        <AdminLayout title={profile.user?.name ?? 'Artisan'}>
            <div className="mb-6">
                <Link href="/admin/artisans" className="text-sm font-semibold text-brand underline">
                    ← Back
                </Link>
            </div>
            <div className="grid gap-4 lg:grid-cols-[minmax(0,340px)_1fr]">
                <div className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm text-sm">
                    <p className="text-[11px] font-semibold uppercase text-neutral-500">Profile #{profile.id}</p>
                    <h2 className="mt-2 text-xl font-semibold">{profile.user?.name}</h2>
                    <dl className="mt-6 space-y-3 text-neutral-700">
                        <Row label="Email" value={profile.user?.email ?? '—'} />
                        <Row label="Phone" value={profile.user?.phone ?? '—'} />
                        <Row label="WhatsApp" value={profile.whatsapp_number ?? '—'} />
                        <Row label="Status" value={profile.profile_status ?? '—'} />
                        <Row
                            label="Base"
                            value={
                                `${profile.base_state?.name ?? '—'} / ${profile.base_lga?.name ?? '—'}`
                            }
                        />
                    </dl>
                    <PlaceholderSection title="Operational controls" description="Suspension tooling and audits land here alongside activity logging." />
                </div>
                <div className="space-y-4">
                    <PlaceholderSection title="Service stack" description="Inline editing for pricing tiers follows operations permissions.">
                        <ul className="space-y-2 text-xs text-neutral-700">
                            {profile.services?.map((svc, index) => (
                                <li key={index}>
                                    {svc.service?.name ?? `Service ${index}`} · ₦{svc.price_amount ?? '—'}
                                </li>
                            )) ?? null}
                            {!profile.services?.length ? <li>No artisan services synced.</li> : null}
                        </ul>
                    </PlaceholderSection>
                    <PlaceholderSection title="Bio">
                        <p className="text-sm text-neutral-700">{profile.bio?.trim() || 'No bio captured yet.'}</p>
                    </PlaceholderSection>
                </div>
            </div>
        </AdminLayout>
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
