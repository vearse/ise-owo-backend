import { useEffect, useState } from 'react';

export type ServiceCollectionItemFormRow = {
    service_id: number;
    step_order: number;
    notes: string;
    is_optional: boolean;
};

type ServiceOpt = { id: number; name: string; slug: string; category_name?: string | null };

type Props = {
    open: boolean;
    services: ServiceOpt[];
    initialItems: ServiceCollectionItemFormRow[];
    onClose: () => void;
    onSave: (items: ServiceCollectionItemFormRow[]) => void;
};

export default function ServiceCollectionItemsModal({ open, services, initialItems, onClose, onSave }: Props) {
    const [items, setItems] = useState<ServiceCollectionItemFormRow[]>(initialItems);

    useEffect(() => {
        if (open) {
            setItems(initialItems);
        }
    }, [open, initialItems]);

    if (!open) {
        return null;
    }

    const addRow = () => {
        const nextOrder = items.length > 0 ? Math.max(...items.map((i) => i.step_order)) + 1 : 1;
        setItems([
            ...items,
            {
                service_id: services[0]?.id ?? 0,
                step_order: nextOrder,
                notes: '',
                is_optional: false,
            },
        ]);
    };

    const removeRow = (index: number) => {
        setItems(items.filter((_, i) => i !== index));
    };

    const updateRow = (index: number, patch: Partial<ServiceCollectionItemFormRow>) => {
        setItems(items.map((row, i) => (i === index ? { ...row, ...patch } : row)));
    };

    const moveRow = (index: number, direction: -1 | 1) => {
        const target = index + direction;
        if (target < 0 || target >= items.length) {
            return;
        }
        const next = [...items];
        [next[index], next[target]] = [next[target], next[index]];
        setItems(next.map((row, i) => ({ ...row, step_order: i + 1 })));
    };

    const handleSave = () => {
        const normalized = items
            .filter((row) => row.service_id > 0)
            .map((row, index) => ({ ...row, step_order: index + 1 }));
        onSave(normalized);
    };

    return (
        <div className="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/40 p-4" role="dialog" aria-modal="true">
            <div className="my-8 w-full max-w-3xl rounded-xl border border-neutral-200 bg-white shadow-xl">
                <div className="flex items-start justify-between border-b border-neutral-100 px-5 py-4">
                    <div>
                        <h2 className="text-lg font-semibold text-neutral-900">Manage bundle services</h2>
                        <p className="mt-1 text-xs text-neutral-600">Set step order, notes, and optional flags for each service.</p>
                    </div>
                    <button type="button" className="text-sm font-semibold text-neutral-500 hover:text-neutral-800" onClick={onClose}>
                        Close
                    </button>
                </div>

                <div className="max-h-[60vh] overflow-y-auto px-5 py-4">
                    {items.length === 0 ? (
                        <p className="text-sm text-neutral-600">No services yet. Add at least one service.</p>
                    ) : (
                        <div className="space-y-3">
                            {items.map((row, index) => (
                                <div key={`${row.service_id}-${index}`} className="rounded-lg border border-neutral-200 p-3">
                                    <div className="grid gap-3 md:grid-cols-[80px_1fr]">
                                        <label className="text-xs font-semibold uppercase text-neutral-600">
                                            Step
                                            <input
                                                type="number"
                                                min={1}
                                                className="mt-1 w-full rounded border border-neutral-300 px-2 py-1.5 text-sm"
                                                value={row.step_order}
                                                onChange={(e) => updateRow(index, { step_order: Number(e.target.value) })}
                                            />
                                        </label>
                                        <label className="text-xs font-semibold uppercase text-neutral-600">
                                            Service
                                            <select
                                                className="mt-1 w-full rounded border border-neutral-300 px-2 py-1.5 text-sm"
                                                value={row.service_id}
                                                onChange={(e) => updateRow(index, { service_id: Number(e.target.value) })}
                                            >
                                                {services.map((s) => (
                                                    <option key={s.id} value={s.id}>
                                                        {s.name}
                                                        {s.category_name ? ` · ${s.category_name}` : ''}
                                                    </option>
                                                ))}
                                            </select>
                                        </label>
                                    </div>
                                    <label className="mt-3 block text-xs font-semibold uppercase text-neutral-600">
                                        Notes
                                        <textarea
                                            className="mt-1 min-h-[60px] w-full rounded border border-neutral-300 px-2 py-1.5 text-sm"
                                            value={row.notes}
                                            onChange={(e) => updateRow(index, { notes: e.target.value })}
                                        />
                                    </label>
                                    <div className="mt-3 flex flex-wrap items-center justify-between gap-2">
                                        <label className="flex items-center gap-2 text-xs text-neutral-700">
                                            <input
                                                type="checkbox"
                                                checked={row.is_optional}
                                                onChange={(e) => updateRow(index, { is_optional: e.target.checked })}
                                            />
                                            Optional step
                                        </label>
                                        <div className="flex gap-2">
                                            <button type="button" className="text-xs font-semibold text-neutral-600" onClick={() => moveRow(index, -1)}>
                                                Move up
                                            </button>
                                            <button type="button" className="text-xs font-semibold text-neutral-600" onClick={() => moveRow(index, 1)}>
                                                Move down
                                            </button>
                                            <button type="button" className="text-xs font-semibold text-red-700" onClick={() => removeRow(index)}>
                                                Remove
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3 border-t border-neutral-100 px-5 py-4">
                    <button type="button" className="rounded-lg border border-neutral-300 px-3 py-2 text-sm font-semibold text-neutral-800" onClick={addRow}>
                        Add service
                    </button>
                    <div className="flex gap-2">
                        <button type="button" className="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-800" onClick={onClose}>
                            Cancel
                        </button>
                        <button
                            type="button"
                            className="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:opacity-90"
                            onClick={handleSave}
                            disabled={items.length === 0}
                        >
                            Save services
                        </button>
                    </div>
                </div>
            </div>
        </div>
    );
}
