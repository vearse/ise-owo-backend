import { Link, router } from '@inertiajs/react';
import { useMemo, useState } from 'react';

import ConfirmDialog from '@/components/admin/ConfirmDialog';
import ServiceFormModal, { type ServiceFormValues } from '@/components/admin/ServiceFormModal';
import AdminLayout from '@/Layouts/AdminLayout';

type PackageRow = {
    id: number;
    name: string;
    description: string | null;
    price: string | number;
    estimated_hours: string | number | null;
    requires_materials: boolean;
    is_active: boolean;
};

type ServiceRow = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    icon: string | null;
    price?: string | number | null;
    avg_hours?: string | number | null;
    is_active: boolean;
    packages_count: number;
    packages: PackageRow[];
    catalog_group_label?: string | null;
};

type CategoryBlock = {
    id: number;
    name: string;
    slug: string;
    is_active: boolean;
    services_count: number;
    services: ServiceRow[];
};

type CatalogGroup = {
    key: string;
    label: string;
    categories: CategoryBlock[];
};

type Stats = { total: number; active: number; inactive: number };

function naira(v: string | number | null | undefined): string {
    if (v === null || v === undefined || v === '') {
        return '—';
    }
    return `₦${Number(v).toLocaleString(undefined, { maximumFractionDigits: 0 })}`;
}

function serviceToForm(row: ServiceRow): ServiceFormValues {
    return {
        name: row.name,
        slug: row.slug,
        description: row.description ?? '',
        icon: row.icon ?? '',
        price: String(row.price ?? ''),
        avg_hours: row.avg_hours != null ? String(row.avg_hours) : '',
        sort_order: 0,
        packages:
            row.packages.length > 0
                ? row.packages.map((p, i) => ({
                      id: p.id,
                      name: p.name,
                      description: p.description ?? '',
                      price: String(p.price),
                      estimated_hours: p.estimated_hours != null ? String(p.estimated_hours) : '',
                      requires_materials: p.requires_materials,
                      sort_order: i,
                      is_active: p.is_active,
                  }))
                : [
                      {
                          name: '',
                          description: '',
                          price: String(row.price ?? ''),
                          estimated_hours: row.avg_hours != null ? String(row.avg_hours) : '',
                          requires_materials: false,
                          sort_order: 0,
                          is_active: true,
                      },
                  ],
    };
}

function emptyServiceForm(): ServiceFormValues {
    return {
        name: '',
        slug: '',
        description: '',
        icon: '',
        price: '',
        avg_hours: '',
        sort_order: 0,
        packages: [
            {
                name: '',
                description: '',
                price: '',
                estimated_hours: '',
                requires_materials: false,
                sort_order: 0,
                is_active: true,
            },
        ],
    };
}

export default function Index({
    catalogGroups,
    stats,
    can_create,
    can_update,
}: {
    catalogGroups: CatalogGroup[];
    stats: Stats;
    can_create: boolean;
    can_update: boolean;
}) {
    const [modal, setModal] = useState<{
        mode: 'create' | 'edit';
        categoryId: number;
        categoryName: string;
        serviceId?: number;
        initial: ServiceFormValues;
    } | null>(null);

    const [toggleTarget, setToggleTarget] = useState<ServiceRow | null>(null);
    const [expandedPackages, setExpandedPackages] = useState<Record<number, boolean>>({});

    const openCreate = (cat: CategoryBlock) => {
        setModal({
            mode: 'create',
            categoryId: cat.id,
            categoryName: cat.name,
            initial: emptyServiceForm(),
        });
    };

    const openEdit = (cat: CategoryBlock, row: ServiceRow) => {
        setModal({
            mode: 'edit',
            categoryId: cat.id,
            categoryName: cat.name,
            serviceId: row.id,
            initial: serviceToForm(row),
        });
    };

    const confirmToggle = () => {
        if (!toggleTarget) {
            return;
        }
        router.patch(
            `/admin/catalog/services/${toggleTarget.id}/active`,
            { is_active: !toggleTarget.is_active },
            {
                preserveScroll: true,
                onFinish: () => setToggleTarget(null),
            },
        );
    };

    const modalKey = useMemo(
        () => (modal ? `${modal.mode}-${modal.serviceId ?? modal.categoryId}` : 'closed'),
        [modal],
    );

    return (
        <AdminLayout title="Service catalog">
            <div className="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p className="max-w-2xl text-sm text-neutral-700">
                        Manage catalog services and pricing tiers. Changes clear the public services cache immediately.
                    </p>
                    <dl className="mt-3 flex flex-wrap gap-6 text-sm">
                        <div>
                            <dt className="text-xs font-semibold uppercase text-neutral-500">Total services</dt>
                            <dd className="text-lg font-bold text-neutral-900">{stats.total}</dd>
                        </div>
                        <div>
                            <dt className="text-xs font-semibold uppercase text-neutral-500">Active</dt>
                            <dd className="text-lg font-bold text-emerald-700">{stats.active}</dd>
                        </div>
                        <div>
                            <dt className="text-xs font-semibold uppercase text-neutral-500">Inactive</dt>
                            <dd className="text-lg font-bold text-neutral-600">{stats.inactive}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div className="space-y-8">
                {catalogGroups.map((g) => (
                    <section key={g.key} className="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-sm">
                        <div className="border-b border-neutral-100 bg-neutral-50/80 px-4 py-3">
                            <h2 className="text-sm font-semibold text-neutral-900">{g.label}</h2>
                            <p className="mt-0.5 text-[11px] uppercase tracking-wide text-neutral-500">{g.key}</p>
                        </div>
                        <div className="divide-y divide-neutral-100 px-2 py-3">
                            {g.categories.map((cat) => (
                                <details
                                    key={cat.id}
                                    className="group rounded-lg border border-transparent open:border-neutral-200 open:bg-neutral-50/50"
                                >
                                    <summary className="flex cursor-pointer list-none items-center justify-between gap-3 rounded-lg px-3 py-3 font-medium text-neutral-900 marker:hidden [&::-webkit-details-marker]:hidden">
                                        <span className="min-w-0 flex-1">
                                            {cat.name}
                                            <span className="ml-2 text-xs font-normal text-neutral-500">({cat.slug})</span>
                                        </span>
                                        <span className="shrink-0 text-xs text-neutral-600">
                                            {cat.services_count} service{cat.services_count === 1 ? '' : 's'} ·{' '}
                                            <span
                                                className={
                                                    cat.is_active ? 'font-semibold text-emerald-700' : 'font-semibold text-neutral-500'
                                                }
                                            >
                                                {cat.is_active ? 'active' : 'inactive'}
                                            </span>
                                        </span>
                                    </summary>
                                    <div className="border-t border-neutral-100 px-3 pb-4 pt-3">
                                        {can_create ? (
                                            <button
                                                type="button"
                                                onClick={() => openCreate(cat)}
                                                className="mb-3 rounded-lg border border-dashed border-brand/50 bg-brand/5 px-3 py-2 text-sm font-semibold text-brand hover:bg-brand/10"
                                            >
                                                + Add service
                                            </button>
                                        ) : null}
                                        {cat.services.length === 0 ? (
                                            <p className="py-4 text-sm text-neutral-500">No services in this category.</p>
                                        ) : (
                                            <ul className="space-y-3">
                                                {cat.services.map((row) => (
                                                    <li
                                                        key={row.id}
                                                        className="rounded-lg border border-neutral-200 bg-white p-4 shadow-sm"
                                                    >
                                                        <div className="flex flex-wrap items-start justify-between gap-3">
                                                            <div className="min-w-0 flex-1">
                                                                <div className="flex flex-wrap items-center gap-2">
                                                                    <h3 className="font-semibold text-neutral-900">{row.name}</h3>
                                                                    <span
                                                                        className={
                                                                            row.is_active
                                                                                ? 'rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-emerald-800'
                                                                                : 'rounded-full bg-neutral-200 px-2 py-0.5 text-[10px] font-semibold uppercase text-neutral-600'
                                                                        }
                                                                    >
                                                                        {row.is_active ? 'Active' : 'Inactive'}
                                                                    </span>
                                                                </div>
                                                                <p className="mt-1 text-xs text-neutral-500">{row.slug}</p>
                                                                {row.description ? (
                                                                    <p className="mt-2 line-clamp-2 text-sm text-neutral-600">{row.description}</p>
                                                                ) : null}
                                                                <p className="mt-2 text-xs text-neutral-600">
                                                                    Catalogue {naira(row.price)}
                                                                    {row.avg_hours != null ? ` · ~${row.avg_hours}h avg` : ''}
                                                                    {' · '}
                                                                    {row.packages_count} package{row.packages_count === 1 ? '' : 's'}
                                                                </p>
                                                            </div>
                                                            <div className="flex flex-wrap items-center gap-2">
                                                                {can_update ? (
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => openEdit(cat, row)}
                                                                        className="rounded-lg border border-neutral-300 px-3 py-1.5 text-xs font-semibold text-neutral-800 hover:bg-neutral-50"
                                                                    >
                                                                        Edit
                                                                    </button>
                                                                ) : null}
                                                                <Link
                                                                    href={`/admin/services/${row.id}/tools`}
                                                                    className="rounded-lg border border-neutral-300 px-3 py-1.5 text-xs font-semibold text-brand hover:bg-neutral-50"
                                                                >
                                                                    Tools
                                                                </Link>
                                                                {can_update ? (
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => setToggleTarget(row)}
                                                                        className={
                                                                            row.is_active
                                                                                ? 'rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-900 hover:bg-amber-100'
                                                                                : 'rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100'
                                                                        }
                                                                    >
                                                                        {row.is_active ? 'Deactivate' : 'Activate'}
                                                                    </button>
                                                                ) : null}
                                                            </div>
                                                        </div>
                                                        {row.packages.length > 0 ? (
                                                            <div className="mt-3 border-t border-neutral-100 pt-3">
                                                                <button
                                                                    type="button"
                                                                    className="text-xs font-semibold text-brand hover:underline"
                                                                    onClick={() =>
                                                                        setExpandedPackages((prev) => ({
                                                                            ...prev,
                                                                            [row.id]: !prev[row.id],
                                                                        }))
                                                                    }
                                                                >
                                                                    {expandedPackages[row.id] ? 'Hide' : 'Show'} packages ({row.packages.length})
                                                                </button>
                                                                {expandedPackages[row.id] ? (
                                                                    <ul className="mt-2 space-y-2">
                                                                        {row.packages.map((pkg) => (
                                                                            <li
                                                                                key={pkg.id}
                                                                                className="rounded-md bg-neutral-50 px-3 py-2 text-xs text-neutral-700"
                                                                            >
                                                                                <span className="font-semibold text-neutral-900">{pkg.name}</span>
                                                                                {' — '}
                                                                                {naira(pkg.price)}
                                                                                {pkg.estimated_hours != null ? ` · ${pkg.estimated_hours}h` : ''}
                                                                                {pkg.requires_materials ? ' · materials' : ''}
                                                                                {pkg.description ? (
                                                                                    <p className="mt-1 line-clamp-2 text-neutral-600">{pkg.description}</p>
                                                                                ) : null}
                                                                            </li>
                                                                        ))}
                                                                    </ul>
                                                                ) : null}
                                                            </div>
                                                        ) : null}
                                                    </li>
                                                ))}
                                            </ul>
                                        )}
                                    </div>
                                </details>
                            ))}
                        </div>
                    </section>
                ))}
            </div>

            {modal ? (
                <ServiceFormModal
                    key={modalKey}
                    open
                    mode={modal.mode}
                    categoryId={modal.categoryId}
                    categoryName={modal.categoryName}
                    serviceId={modal.serviceId}
                    initial={modal.initial}
                    onClose={() => setModal(null)}
                />
            ) : null}

            <ConfirmDialog
                open={toggleTarget !== null}
                title={toggleTarget?.is_active ? 'Deactivate service?' : 'Activate service?'}
                confirmLabel={toggleTarget?.is_active ? 'Deactivate' : 'Activate'}
                confirmClassName={
                    toggleTarget?.is_active
                        ? 'rounded-lg bg-amber-700 px-4 py-2 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-40'
                        : 'rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-40'
                }
                onCancel={() => setToggleTarget(null)}
                onConfirm={confirmToggle}
            >
                {toggleTarget?.is_active ? (
                    <>
                        <strong>{toggleTarget.name}</strong> will be hidden from the customer catalog until reactivated.
                    </>
                ) : (
                    <>
                        <strong>{toggleTarget?.name}</strong> will appear in the customer catalog again.
                    </>
                )}
            </ConfirmDialog>
        </AdminLayout>
    );
}
