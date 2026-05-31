import { useForm } from '@inertiajs/react';
import { useEffect, useState, type SyntheticEvent } from 'react';

import ConfirmDialog from '@/components/admin/ConfirmDialog';

type PackageRow = {
    id?: number;
    name: string;
    description: string;
    price: string;
    estimated_hours: string;
    requires_materials: boolean;
    sort_order: number;
    is_active: boolean;
};

export type ServiceFormValues = {
    name: string;
    slug: string;
    description: string;
    icon: string;
    price: string;
    avg_hours: string;
    sort_order: number;
    packages: PackageRow[];
};

type Props = {
    open: boolean;
    mode: 'create' | 'edit';
    categoryId: number;
    categoryName: string;
    serviceId?: number;
    initial: ServiceFormValues;
    onClose: () => void;
};

function emptyPackage(sortOrder = 0): PackageRow {
    return {
        name: '',
        description: '',
        price: '',
        estimated_hours: '',
        requires_materials: false,
        sort_order: sortOrder,
        is_active: true,
    };
}

export default function ServiceFormModal({ open, mode, categoryId, categoryName, serviceId, initial, onClose }: Props) {
    const form = useForm<ServiceFormValues>(initial);
    const [removePackageIndex, setRemovePackageIndex] = useState<number | null>(null);

    useEffect(() => {
        if (open) {
            form.setData(initial);
            form.clearErrors();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, initial]);

    if (!open) {
        return null;
    }

    const submitUrl =
        mode === 'create'
            ? `/admin/catalog/categories/${categoryId}/services`
            : `/admin/catalog/services/${serviceId}`;

    const onSubmit = (e: SyntheticEvent) => {
        e.preventDefault();
        const payload = {
            ...form.data,
            price: Number(form.data.price),
            avg_hours: form.data.avg_hours === '' ? null : Number(form.data.avg_hours),
            packages: form.data.packages.map((p, i) => ({
                ...(p.id ? { id: p.id } : {}),
                name: p.name,
                description: p.description || null,
                price: Number(p.price),
                estimated_hours: p.estimated_hours === '' ? null : Number(p.estimated_hours),
                requires_materials: p.requires_materials,
                sort_order: p.sort_order ?? i,
                is_active: p.is_active,
            })),
        };

        if (mode === 'create') {
            form.transform(() => payload).post(submitUrl, {
                preserveScroll: true,
                onSuccess: () => onClose(),
            });
        } else {
            form.transform(() => payload).patch(submitUrl, {
                preserveScroll: true,
                onSuccess: () => onClose(),
            });
        }
    };

    const updatePackage = (index: number, patch: Partial<PackageRow>) => {
        const next = [...form.data.packages];
        next[index] = { ...next[index], ...patch };
        form.setData('packages', next);
    };

    const removePackage = (index: number) => {
        if (form.data.packages.length <= 1) {
            return;
        }
        form.setData(
            'packages',
            form.data.packages.filter((_, i) => i !== index),
        );
    };

    return (
        <div
            className="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/40 p-4 py-8"
            role="dialog"
            aria-modal="true"
            aria-labelledby="service-form-title"
        >
            <form
                onSubmit={(e) => void onSubmit(e)}
                className="w-full max-w-2xl rounded-xl bg-white p-6 shadow-xl"
            >
                <h3 id="service-form-title" className="text-lg font-semibold text-neutral-900">
                    {mode === 'create' ? 'Add service' : 'Edit service'}
                </h3>
                <p className="mt-1 text-sm text-neutral-600">Category: {categoryName}</p>

                <div className="mt-6 grid gap-4 sm:grid-cols-2">
                    <div className="sm:col-span-2 flex flex-col gap-1">
                        <label className="text-[11px] font-semibold uppercase text-neutral-500">Name</label>
                        <input
                            required
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            value={form.data.name}
                            onChange={(e) => form.setData('name', e.target.value)}
                        />
                        {form.errors.name ? <p className="text-xs text-red-700">{form.errors.name}</p> : null}
                    </div>
                    <div className="flex flex-col gap-1">
                        <label className="text-[11px] font-semibold uppercase text-neutral-500">Slug · optional</label>
                        <input
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            placeholder="auto from name"
                            value={form.data.slug}
                            onChange={(e) => form.setData('slug', e.target.value)}
                        />
                    </div>
                    <div className="flex flex-col gap-1">
                        <label className="text-[11px] font-semibold uppercase text-neutral-500">Catalogue price ₦</label>
                        <input
                            required
                            type="number"
                            min={0}
                            step="0.01"
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            value={form.data.price}
                            onChange={(e) => form.setData('price', e.target.value)}
                        />
                    </div>
                    <div className="flex flex-col gap-1">
                        <label className="text-[11px] font-semibold uppercase text-neutral-500">Avg hours</label>
                        <input
                            type="number"
                            min={0}
                            step="0.1"
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            value={form.data.avg_hours}
                            onChange={(e) => form.setData('avg_hours', e.target.value)}
                        />
                    </div>
                    <div className="flex flex-col gap-1">
                        <label className="text-[11px] font-semibold uppercase text-neutral-500">Icon hint</label>
                        <input
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            placeholder="MaterialIcons/cleaning-services"
                            value={form.data.icon}
                            onChange={(e) => form.setData('icon', e.target.value)}
                        />
                    </div>
                    <div className="sm:col-span-2 flex flex-col gap-1">
                        <label className="text-[11px] font-semibold uppercase text-neutral-500">Description</label>
                        <textarea
                            rows={2}
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            value={form.data.description}
                            onChange={(e) => form.setData('description', e.target.value)}
                        />
                    </div>
                </div>

                <div className="mt-8">
                    <div className="flex items-center justify-between gap-2">
                        <h4 className="text-sm font-semibold text-neutral-900">Packages / tiers</h4>
                        <button
                            type="button"
                            className="text-sm font-semibold text-brand hover:underline"
                            onClick={() => form.setData('packages', [...form.data.packages, emptyPackage(form.data.packages.length)])}
                        >
                            + Add tier
                        </button>
                    </div>
                    <div className="mt-3 space-y-4">
                        {form.data.packages.map((pkg, index) => (
                            <div key={index} className="rounded-lg border border-neutral-200 bg-neutral-50/80 p-4">
                                <div className="mb-3 flex items-center justify-between">
                                    <span className="text-xs font-semibold uppercase text-neutral-500">Tier {index + 1}</span>
                                    {form.data.packages.length > 1 ? (
                                        <button
                                            type="button"
                                            className="text-xs font-semibold text-red-700 hover:underline"
                                            onClick={() => setRemovePackageIndex(index)}
                                        >
                                            Remove
                                        </button>
                                    ) : null}
                                </div>
                                <div className="grid gap-3 sm:grid-cols-2">
                                    <div className="sm:col-span-2 flex flex-col gap-1">
                                        <label className="text-[11px] font-semibold uppercase text-neutral-500">Name</label>
                                        <input
                                            required
                                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm bg-white"
                                            value={pkg.name}
                                            onChange={(e) => updatePackage(index, { name: e.target.value })}
                                        />
                                    </div>
                                    <div className="flex flex-col gap-1">
                                        <label className="text-[11px] font-semibold uppercase text-neutral-500">Price ₦</label>
                                        <input
                                            required
                                            type="number"
                                            min={0}
                                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm bg-white"
                                            value={pkg.price}
                                            onChange={(e) => updatePackage(index, { price: e.target.value })}
                                        />
                                    </div>
                                    <div className="flex flex-col gap-1">
                                        <label className="text-[11px] font-semibold uppercase text-neutral-500">Est. hours</label>
                                        <input
                                            type="number"
                                            min={0}
                                            step="0.1"
                                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm bg-white"
                                            value={pkg.estimated_hours}
                                            onChange={(e) => updatePackage(index, { estimated_hours: e.target.value })}
                                        />
                                    </div>
                                    <div className="sm:col-span-2 flex flex-col gap-1">
                                        <label className="text-[11px] font-semibold uppercase text-neutral-500">Description</label>
                                        <textarea
                                            rows={2}
                                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm bg-white"
                                            value={pkg.description}
                                            onChange={(e) => updatePackage(index, { description: e.target.value })}
                                        />
                                    </div>
                                    <label className="flex items-center gap-2 text-sm text-neutral-800">
                                        <input
                                            type="checkbox"
                                            checked={pkg.requires_materials}
                                            onChange={(e) => updatePackage(index, { requires_materials: e.target.checked })}
                                        />
                                        Requires materials
                                    </label>
                                </div>
                            </div>
                        ))}
                    </div>
                </div>

                <div className="mt-8 flex justify-end gap-2">
                    <button
                        type="button"
                        className="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-800 hover:bg-neutral-50"
                        onClick={onClose}
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        disabled={form.processing}
                        className="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-40"
                    >
                        {mode === 'create' ? 'Create service' : 'Save changes'}
                    </button>
                </div>
            </form>

            <ConfirmDialog
                open={removePackageIndex !== null}
                overlayClassName="z-[60]"
                title="Remove package tier?"
                confirmLabel="Remove tier"
                confirmClassName="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-40"
                onCancel={() => setRemovePackageIndex(null)}
                onConfirm={() => {
                    if (removePackageIndex !== null) {
                        removePackage(removePackageIndex);
                    }
                    setRemovePackageIndex(null);
                }}
            >
                {removePackageIndex !== null ? (
                    <>
                        Remove{' '}
                        <strong>
                            {form.data.packages[removePackageIndex]?.name?.trim() || `tier ${removePackageIndex + 1}`}
                        </strong>
                        ? This tier will be dropped when you save. Existing bookings are not affected until you save changes.
                    </>
                ) : null}
            </ConfirmDialog>
        </div>
    );
}
