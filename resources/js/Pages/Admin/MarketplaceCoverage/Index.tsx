import { useForm } from '@inertiajs/react';
import { useMemo } from 'react';

import AdminLayout from '@/Layouts/AdminLayout';
import { useAdminCan } from '@/hooks/useAdminCan';

type StateRow = {
    id: number;
    name: string;
    code: string;
    is_active: boolean;
};

type Payload = {
    missingCountry: boolean;
    country: { id: number; name: string; code: string; is_active: boolean } | null;
    states: StateRow[];
};

export default function Index({ payload }: { payload: Payload }) {
    const canEdit = useAdminCan('services.update');

    const initialStates = useMemo(
        () => payload.states.map((s) => ({ id: s.id, is_active: s.is_active })),
        [payload.states],
    );

    const form = useForm({
        states: initialStates,
    });

    const onToggle = (idx: number, checked: boolean) => {
        const states = [...form.data.states];
        states[idx] = { ...states[idx], is_active: checked };
        form.setData('states', states);
    };

    const onSave = () => {
        form.patch('/admin/marketplace-coverage', { preserveScroll: true });
    };

    const onResetFromServer = () => {
        form.setData(
            'states',
            payload.states.map((s) => ({ id: s.id, is_active: s.is_active })),
        );
    };

    if (payload.missingCountry || !payload.country) {
        return (
            <AdminLayout title="Marketplace coverage">
                <p className="text-sm text-neutral-700">No active marketplace country configured.</p>
            </AdminLayout>
        );
    }

    return (
        <AdminLayout title="Marketplace coverage">
            <div className="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 className="text-lg font-semibold text-neutral-900">{payload.country.name}</h1>
                    <p className="mt-1 max-w-xl text-xs text-neutral-600">
                        Toggle whether each state is active for the marketplace. Inactive states are hidden from location
                        pickers and cannot be used for bookings.
                    </p>
                </div>
                {canEdit ? (
                    <div className="flex gap-2">
                        <button
                            type="button"
                            className="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-medium text-neutral-800 hover:bg-neutral-50"
                            onClick={onResetFromServer}
                            disabled={form.processing}
                        >
                            Reset
                        </button>
                        <button
                            type="button"
                            className="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-50"
                            onClick={() => void onSave()}
                            disabled={form.processing}
                        >
                            Save changes
                        </button>
                    </div>
                ) : (
                    <p className="text-xs text-neutral-500">Read-only · requires services.update.</p>
                )}
            </div>

            {(form.errors as Record<string, string>).states ? (
                <p className="mb-2 text-sm text-red-600">{String((form.errors as Record<string, string>).states)}</p>
            ) : null}

            <div className="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-sm">
                <table className="min-w-full divide-y text-sm">
                    <thead className="bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-600">
                        <tr>
                            <th className="px-4 py-3">State</th>
                            <th className="px-4 py-3">Code</th>
                            <th className="px-4 py-3 text-right">Active</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {payload.states.map((s, idx) => (
                            <tr key={s.id} className="hover:bg-neutral-50/60">
                                <td className="px-4 py-3 font-medium text-neutral-900">{s.name}</td>
                                <td className="px-4 py-3 text-neutral-600">{s.code}</td>
                                <td className="px-4 py-3 text-right align-middle">
                                    <input
                                        type="checkbox"
                                        className="h-4 w-4 rounded border-neutral-300"
                                        checked={form.data.states[idx]?.is_active ?? false}
                                        disabled={!canEdit || form.processing}
                                        onChange={(e) => onToggle(idx, e.target.checked)}
                                        aria-label={`Active · ${s.name}`}
                                    />
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <p className="mt-3 text-xs text-neutral-500">{payload.states.length} states</p>
        </AdminLayout>
    );
}
