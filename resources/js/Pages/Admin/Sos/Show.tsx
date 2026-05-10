import { Link, useForm } from '@inertiajs/react';
import { useState } from 'react';

import AdminLayout from '@/Layouts/AdminLayout';

type Contact = {
    name?: string | null;
    phone?: string | null;
    email?: string | null;
};

type LocPing = {
    latitude: string;
    longitude: string;
    accuracy: string | null;
    recorded_at: string | null;
};

export default function Show({
    alert,
    job,
    maps,
}: {
    alert: {
        uuid: string;
        role: string;
        started_at: string | null;
        ended_at: string | null;
        is_open: boolean;
        last_latitude: string | null;
        last_longitude: string | null;
        last_accuracy: string | null;
        admin_notes: string | null;
        acknowledged_at: string | null;
        acknowledged_by_admin: { name?: string; email?: string } | null;
        raised_by: Contact | null;
        locations: LocPing[];
    };
    job: {
        id: number;
        uuid: string;
        title: string | null;
        status: string;
        street_address: string | null;
        area: string | null;
        state: string | null | undefined;
        lga: string | null | undefined;
        service_name: string | null | undefined;
        customer: Contact | null;
        artisan: Contact | null;
    };
    maps: { embed_url: string | null; external_url: string | null };
}) {
    const [ack, setAck] = useState(false);
    const { data, setData, patch, processing } = useForm({
        admin_notes: alert.admin_notes ?? '',
        acknowledge: false,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        patch(`/admin/jobs/${job.id}/sos-alerts/${alert.uuid}`, {
            preserveScroll: true,
            onSuccess: () => {
                setAck(false);
                setData('acknowledge', false);
            },
        });
    };

    const addressLine = [job.street_address, job.area, job.lga, job.state].filter(Boolean).join(' · ') || '—';

    const fmt = (iso: string | null) => (iso ? new Date(iso).toLocaleString() : '—');

    return (
        <AdminLayout title={`SOS · ${alert.uuid.slice(0, 8)}…`}>
            <div className="mb-4 flex flex-wrap items-center gap-3 text-sm">
                <Link href="/admin/sos" className="font-semibold text-brand underline">
                    ← SOS alerts
                </Link>
                <span className="text-neutral-400">|</span>
                <Link href={`/admin/jobs/${job.id}`} className="font-semibold text-brand underline">
                    Open job #{job.id}
                </Link>
                <span
                    className={`rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase ${alert.is_open ? 'bg-rose-200 text-rose-900' : 'bg-neutral-200 text-neutral-700'}`}
                >
                    {alert.is_open ? 'Open session' : 'Ended'}
                </span>
                <span className="text-xs uppercase text-neutral-500">{alert.role}</span>
            </div>

            <div className="grid gap-6 lg:grid-cols-2">
                <section className="overflow-hidden rounded-xl border border-rose-200 bg-white shadow-sm">
                    <div className="border-b border-rose-100 bg-rose-50/80 px-4 py-2">
                        <h2 className="text-sm font-bold uppercase tracking-wide text-rose-900">Live map</h2>
                        <p className="text-xs text-neutral-600">Last reported position for this alert (embedded map).</p>
                    </div>
                    <div className="aspect-[4/3] w-full bg-neutral-100 lg:min-h-[340px]">
                        {maps.embed_url ? (
                            <iframe
                                title="SOS location map"
                                src={maps.embed_url}
                                className="h-full min-h-[280px] w-full border-0"
                                loading="lazy"
                                referrerPolicy="no-referrer-when-downgrade"
                            />
                        ) : (
                            <div className="flex h-full min-h-[280px] items-center justify-center p-6 text-center text-sm text-neutral-500">
                                No GPS coordinates stored for this alert yet. Ping history may still update when the app sends
                                location.
                            </div>
                        )}
                    </div>
                    <div className="flex flex-wrap gap-3 border-t border-neutral-100 px-4 py-3 text-xs">
                        <div>
                            <span className="font-semibold text-neutral-500">Latitude</span>
                            <p className="font-mono text-sm text-neutral-900">{alert.last_latitude ?? '—'}</p>
                        </div>
                        <div>
                            <span className="font-semibold text-neutral-500">Longitude</span>
                            <p className="font-mono text-sm text-neutral-900">{alert.last_longitude ?? '—'}</p>
                        </div>
                        <div>
                            <span className="font-semibold text-neutral-500">Accuracy (m)</span>
                            <p className="font-mono text-sm text-neutral-900">{alert.last_accuracy ?? '—'}</p>
                        </div>
                        {maps.external_url ? (
                            <a
                                href={maps.external_url}
                                target="_blank"
                                rel="noreferrer"
                                className="ml-auto self-center rounded-lg bg-brand px-3 py-2 font-semibold text-white"
                            >
                                Open in Google Maps
                            </a>
                        ) : null}
                    </div>
                </section>

                <div className="space-y-6">
                    <section className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                        <h2 className="text-sm font-bold uppercase tracking-wide text-neutral-800">Timeline</h2>
                        <dl className="mt-3 space-y-2 text-sm">
                            <div>
                                <dt className="text-[11px] font-semibold uppercase text-neutral-500">Started</dt>
                                <dd>{fmt(alert.started_at)}</dd>
                            </div>
                            <div>
                                <dt className="text-[11px] font-semibold uppercase text-neutral-500">Ended</dt>
                                <dd>{alert.ended_at ? fmt(alert.ended_at) : '— (still open)'}</dd>
                            </div>
                        </dl>
                    </section>

                    <section className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                        <h2 className="text-sm font-bold uppercase tracking-wide text-neutral-800">Who raised SOS</h2>
                        {alert.raised_by ? (
                            <ul className="mt-2 space-y-1 text-sm text-neutral-800">
                                <li className="font-semibold">{alert.raised_by.name ?? '—'}</li>
                                {alert.raised_by.phone ? <li>Phone: {alert.raised_by.phone}</li> : null}
                                {alert.raised_by.email ? <li>Email: {alert.raised_by.email}</li> : null}
                            </ul>
                        ) : (
                            <p className="mt-2 text-sm text-neutral-500">—</p>
                        )}
                    </section>

                    <section className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                        <h2 className="text-sm font-bold uppercase tracking-wide text-neutral-800">Booking</h2>
                        <p className="mt-2 text-base font-semibold text-neutral-900">{job.title ?? `Job #${job.id}`}</p>
                        <p className="text-xs uppercase text-neutral-500">{job.status}</p>
                        {job.service_name ? <p className="mt-1 text-sm text-neutral-700">Service: {job.service_name}</p> : null}
                        <p className="mt-3 text-sm leading-relaxed text-neutral-700">
                            <span className="text-[11px] font-bold uppercase text-neutral-500">Address</span>
                            <br />
                            {addressLine}
                        </p>
                        <div className="mt-4 grid gap-3 sm:grid-cols-2">
                            <div>
                                <p className="text-[11px] font-bold uppercase text-neutral-500">Customer</p>
                                {job.customer ? (
                                    <ul className="mt-1 text-sm">
                                        <li className="font-medium">{job.customer.name}</li>
                                        {job.customer.phone ? <li>{job.customer.phone}</li> : null}
                                        {job.customer.email ? <li className="break-all text-xs">{job.customer.email}</li> : null}
                                    </ul>
                                ) : (
                                    '—'
                                )}
                            </div>
                            <div>
                                <p className="text-[11px] font-bold uppercase text-neutral-500">Artisan</p>
                                {job.artisan ? (
                                    <ul className="mt-1 text-sm">
                                        <li className="font-medium">{job.artisan.name}</li>
                                        {job.artisan.phone ? <li>{job.artisan.phone}</li> : null}
                                        {job.artisan.email ? <li className="break-all text-xs">{job.artisan.email}</li> : null}
                                    </ul>
                                ) : (
                                    <span className="text-sm text-neutral-500">Not assigned</span>
                                )}
                            </div>
                        </div>
                    </section>
                </div>
            </div>

            <section className="mt-8 rounded-xl border border-neutral-200 bg-white shadow-sm">
                <div className="border-b border-neutral-100 px-4 py-3">
                    <h2 className="text-sm font-bold uppercase tracking-wide text-neutral-800">
                        Location ping trail ({alert.locations.length})
                    </h2>
                    <p className="text-xs text-neutral-600">All stored GPS samples for this alert (newest first).</p>
                </div>
                <div className="max-h-[420px] overflow-auto">
                    <table className="min-w-full divide-y divide-neutral-100 text-sm">
                        <thead className="sticky top-0 bg-neutral-50 text-left text-[11px] font-semibold uppercase text-neutral-600">
                            <tr>
                                <th className="px-4 py-2">Time</th>
                                <th className="px-4 py-2">Latitude</th>
                                <th className="px-4 py-2">Longitude</th>
                                <th className="px-4 py-2">Accuracy</th>
                                <th className="px-4 py-2">Map</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {alert.locations.length === 0 ? (
                                <tr>
                                    <td colSpan={5} className="px-4 py-8 text-center text-neutral-500">
                                        No ping rows yet.
                                    </td>
                                </tr>
                            ) : (
                                alert.locations.map((loc, i) => (
                                    <tr key={`${loc.recorded_at}-${i}`} className="hover:bg-neutral-50/80">
                                        <td className="whitespace-nowrap px-4 py-2 text-xs">{fmt(loc.recorded_at)}</td>
                                        <td className="px-4 py-2 font-mono text-xs">{loc.latitude}</td>
                                        <td className="px-4 py-2 font-mono text-xs">{loc.longitude}</td>
                                        <td className="px-4 py-2 text-xs">{loc.accuracy ?? '—'}</td>
                                        <td className="px-4 py-2">
                                            <a
                                                href={`https://www.google.com/maps?q=${loc.latitude},${loc.longitude}&z=17`}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="text-xs font-semibold text-brand underline"
                                            >
                                                Pin
                                            </a>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            </section>

            <section className="mt-8 rounded-xl border border-rose-200 bg-rose-50/40 p-6 shadow-sm">
                <h2 className="text-sm font-bold uppercase tracking-wide text-rose-900">Staff triage</h2>
                {alert.acknowledged_at ? (
                    <p className="mt-2 text-xs text-emerald-800">
                        Acknowledged {fmt(alert.acknowledged_at)}
                        {alert.acknowledged_by_admin?.name ? ` · ${alert.acknowledged_by_admin.name}` : ''}
                    </p>
                ) : null}
                <form onSubmit={submit} className="mt-4 space-y-3">
                    <div>
                        <label className="block text-[11px] font-semibold uppercase text-neutral-500">Admin notes</label>
                        <textarea
                            className="mt-1 w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm"
                            rows={5}
                            value={data.admin_notes}
                            onChange={(e) => setData('admin_notes', e.target.value)}
                            placeholder="Outreach, escalation, police contact, resolution…"
                        />
                    </div>
                    <label className="flex items-center gap-2 text-sm text-neutral-800">
                        <input
                            type="checkbox"
                            checked={ack}
                            onChange={(e) => {
                                setAck(e.target.checked);
                                setData('acknowledge', e.target.checked);
                            }}
                        />
                        Mark as acknowledged (records time and your admin account)
                    </label>
                    <button
                        type="submit"
                        disabled={processing}
                        className="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white disabled:opacity-50"
                    >
                        {processing ? 'Saving…' : 'Save notes'}
                    </button>
                </form>
            </section>
        </AdminLayout>
    );
}
