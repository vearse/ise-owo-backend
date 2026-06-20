import { useForm } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

import ConfirmDialog from '@/components/admin/ConfirmDialog';
import ServiceCollectionItemsModal, {
    type ServiceCollectionItemFormRow,
} from '@/components/admin/ServiceCollectionItemsModal';
import StatusBadge from '@/components/admin/StatusBadge';
import AdminLayout from '@/Layouts/AdminLayout';
import { useAdminCan } from '@/hooks/useAdminCan';

type TierRow = {
    id: number;
    name: string;
    description: string | null;
    price: string;
    estimated_hours: string;
};

type CollectionDetail = {
    id: number;
    slug: string;
    name: string;
    description: string | null;
    icon: string | null;
    group: string | null;
    group_label: string;
    is_active: boolean;
    sort_order: number;
    items: Array<{
        id: number;
        step_order: number;
        notes: string | null;
        is_optional: boolean;
        service: { id: number; name: string; slug: string; category_name?: string | null };
    }>;
    tiers: TierRow[];
};

type GroupOpt = { value: string; label: string };
type ServiceOpt = { id: number; name: string; slug: string; category_name?: string | null };

function naira(v: string): string {
    return `₦${Number(v).toLocaleString(undefined, { maximumFractionDigits: 0 })}`;
}

export default function Show({
    collection,
    groups,
    available_services,
}: {
    collection: CollectionDetail;
    groups: GroupOpt[];
    available_services: ServiceOpt[];
}) {
    const canUpdate = useAdminCan('services.update');
    const [itemsModalOpen, setItemsModalOpen] = useState(false);
    const [toggleActiveOpen, setToggleActiveOpen] = useState(false);

    const metaForm = useForm({
        name: collection.name,
        description: collection.description ?? '',
        icon: collection.icon ?? '',
        group: collection.group ?? '',
        sort_order: collection.sort_order,
        is_active: collection.is_active,
    });

    const itemsForm = useForm<{ items: ServiceCollectionItemFormRow[] }>({
        items: collection.items.map((item) => ({
            service_id: item.service.id,
            step_order: item.step_order,
            notes: item.notes ?? '',
            is_optional: item.is_optional,
        })),
    });

    const activeForm = useForm({ is_active: !collection.is_active });

    const submitMeta = (e: FormEvent) => {
        e.preventDefault();
        metaForm.patch(`/admin/catalog/ise-owo-bundles/${collection.id}`, { preserveScroll: true });
    };

    const saveItems = (items: ServiceCollectionItemFormRow[]) => {
        itemsForm.setData('items', items);
        itemsForm.patch(`/admin/catalog/ise-owo-bundles/${collection.id}/items`, {
            preserveScroll: true,
            onSuccess: () => setItemsModalOpen(false),
        });
    };

    const toggleActive = () => {
        activeForm.patch(`/admin/catalog/ise-owo-bundles/${collection.id}/active`, {
            preserveScroll: true,
            onSuccess: () => setToggleActiveOpen(false),
        });
    };

    return (
        <AdminLayout title={collection.name}>
            <div className="mb-6 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div className="mb-2 flex flex-wrap items-center gap-2">
                        <StatusBadge raw={collection.is_active ? 'active' : 'inactive'} />
                        <span className="rounded-full bg-neutral-100 px-2 py-0.5 text-[11px] font-semibold text-neutral-600">
                            {collection.group_label}
                        </span>
                    </div>
                    <h1 className="text-xl font-semibold text-neutral-950">{collection.name}</h1>
                    <p className="mt-1 font-mono text-xs text-neutral-500">{collection.slug}</p>
                </div>
                <div className="flex flex-wrap gap-2">
                    <a href="/admin/catalog/ise-owo-bundles" className="text-xs font-semibold text-brand underline">
                        ← All bundles
                    </a>
                    {canUpdate ? (
                        <button
                            type="button"
                            className="rounded-lg border border-neutral-300 px-3 py-1.5 text-xs font-semibold text-neutral-800 hover:bg-neutral-50"
                            onClick={() => setToggleActiveOpen(true)}
                        >
                            {collection.is_active ? 'Deactivate' : 'Activate'}
                        </button>
                    ) : null}
                </div>
            </div>

            <div className="grid gap-6 lg:grid-cols-2">
                <form onSubmit={submitMeta} className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                    <h2 className="text-sm font-semibold uppercase tracking-wide text-neutral-600">Bundle details</h2>
                    <div className="mt-4 space-y-4">
                        <Field label="Name">
                            <input
                                className="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                                value={metaForm.data.name}
                                disabled={!canUpdate || metaForm.processing}
                                onChange={(e) => metaForm.setData('name', e.target.value)}
                            />
                        </Field>
                        <Field label="Description">
                            <textarea
                                className="min-h-[100px] w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                                value={metaForm.data.description}
                                disabled={!canUpdate || metaForm.processing}
                                onChange={(e) => metaForm.setData('description', e.target.value)}
                            />
                        </Field>
                        <Field label="Icon">
                            <input
                                className="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                                value={metaForm.data.icon}
                                disabled={!canUpdate || metaForm.processing}
                                onChange={(e) => metaForm.setData('icon', e.target.value)}
                            />
                        </Field>
                        <Field label="Group">
                            <select
                                className="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                                value={metaForm.data.group}
                                disabled={!canUpdate || metaForm.processing}
                                onChange={(e) => metaForm.setData('group', e.target.value)}
                            >
                                <option value="">General</option>
                                {groups.map((g) => (
                                    <option key={g.value} value={g.value}>
                                        {g.label}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field label="Sort order">
                            <input
                                type="number"
                                className="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                                value={metaForm.data.sort_order}
                                disabled={!canUpdate || metaForm.processing}
                                onChange={(e) => metaForm.setData('sort_order', Number(e.target.value))}
                            />
                        </Field>
                    </div>
                    {canUpdate ? (
                        <button
                            type="submit"
                            disabled={metaForm.processing}
                            className="mt-4 rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-50"
                        >
                            Save details
                        </button>
                    ) : (
                        <p className="mt-4 text-xs text-neutral-500">Read-only · requires services.update</p>
                    )}
                </form>

                <section className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                    <div className="flex items-start justify-between gap-3">
                        <div>
                            <h2 className="text-sm font-semibold uppercase tracking-wide text-neutral-600">Services</h2>
                            <p className="mt-1 text-xs text-neutral-500">{collection.items.length} steps in this bundle</p>
                        </div>
                        {canUpdate ? (
                            <button
                                type="button"
                                className="rounded-lg border border-brand px-3 py-1.5 text-xs font-semibold text-brand hover:bg-brand/5"
                                onClick={() => setItemsModalOpen(true)}
                            >
                                Manage services
                            </button>
                        ) : null}
                    </div>
                    <ol className="mt-4 space-y-3">
                        {collection.items.map((item) => (
                            <li key={item.id} className="rounded-lg border border-neutral-100 bg-neutral-50/60 px-3 py-2">
                                <div className="flex items-start justify-between gap-2">
                                    <div>
                                        <p className="text-sm font-semibold text-neutral-900">
                                            {item.step_order}. {item.service.name}
                                        </p>
                                        <p className="text-[11px] text-neutral-500">{item.service.category_name ?? '—'}</p>
                                        {item.notes ? <p className="mt-1 text-xs text-neutral-600">{item.notes}</p> : null}
                                    </div>
                                    {item.is_optional ? (
                                        <span className="shrink-0 rounded bg-amber-100 px-2 py-0.5 text-[10px] font-bold uppercase text-amber-800">
                                            Optional
                                        </span>
                                    ) : null}
                                </div>
                            </li>
                        ))}
                    </ol>
                </section>
            </div>

            {collection.tiers.length > 0 ? (
                <section className="mt-6 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                    <h2 className="text-sm font-semibold uppercase tracking-wide text-neutral-600">Pricing tiers</h2>
                    <div className="mt-4 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                        {collection.tiers.map((tier) => (
                            <div key={tier.id} className="rounded-lg border border-neutral-100 p-4">
                                <p className="font-semibold text-neutral-900">{tier.name}</p>
                                <p className="mt-1 text-lg font-bold text-brand">{naira(tier.price)}</p>
                                <p className="mt-1 text-xs text-neutral-600">{tier.description ?? '—'}</p>
                                <p className="mt-2 text-[11px] text-neutral-500">Est. {tier.estimated_hours} hrs</p>
                            </div>
                        ))}
                    </div>
                </section>
            ) : null}

            <ServiceCollectionItemsModal
                open={itemsModalOpen}
                services={available_services}
                initialItems={itemsForm.data.items}
                onClose={() => setItemsModalOpen(false)}
                onSave={saveItems}
            />

            <ConfirmDialog
                open={toggleActiveOpen}
                title={collection.is_active ? 'Deactivate bundle?' : 'Activate bundle?'}
                confirmLabel={collection.is_active ? 'Deactivate' : 'Activate'}
                onConfirm={toggleActive}
                onCancel={() => setToggleActiveOpen(false)}
            >
                {collection.is_active
                    ? 'Customers will no longer see this bundle when creating a collection.'
                    : 'This bundle will become visible to customers again.'}
            </ConfirmDialog>
        </AdminLayout>
    );
}

function Field({ label, children }: { label: string; children: React.ReactNode }) {
    return (
        <label className="block">
            <span className="text-xs font-semibold uppercase tracking-wide text-neutral-600">{label}</span>
            <div className="mt-1">{children}</div>
        </label>
    );
}
