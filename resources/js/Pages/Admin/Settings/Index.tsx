import { useForm } from '@inertiajs/react';
import { useEffect } from 'react';

import AdminLayout from '@/Layouts/AdminLayout';
import { useAdminCan } from '@/hooks/useAdminCan';

type Props = {
    customer_booking_kyc_job_threshold: number;
    canUpdate: boolean;
};

export default function Index({ customer_booking_kyc_job_threshold, canUpdate }: Props) {
    const canEdit = useAdminCan('platform_settings.update') && canUpdate;

    const form = useForm({
        customer_booking_kyc_job_threshold: customer_booking_kyc_job_threshold,
    });

    useEffect(() => {
        form.setData('customer_booking_kyc_job_threshold', customer_booking_kyc_job_threshold);
    }, [customer_booking_kyc_job_threshold]);

    const onSave = () => {
        form.patch('/admin/settings', { preserveScroll: true });
    };

    return (
        <AdminLayout title="Platform settings">
            <div className="mb-6 max-w-xl">
                <h1 className="text-lg font-semibold text-neutral-900">Customer booking &amp; verification</h1>
                <p className="mt-1 text-sm text-neutral-600">
                    After a customer completes this many jobs as a booker, they must verify NIN and complete profile basics
                    before starting another booking (mobile app gate).
                </p>
            </div>

            <div className="max-w-md rounded-lg border border-neutral-200 bg-white p-5 shadow-sm">
                <label className="block text-xs font-medium uppercase tracking-wide text-neutral-500" htmlFor="kyc-threshold">
                    Completed jobs before verification required
                </label>
                <input
                    id="kyc-threshold"
                    type="number"
                    min={0}
                    max={500}
                    className="mt-2 w-full rounded-lg border border-neutral-300 px-3 py-2 text-neutral-900"
                    value={String(form.data.customer_booking_kyc_job_threshold)}
                    onChange={(e) =>
                        form.setData(
                            'customer_booking_kyc_job_threshold',
                            e.target.value === '' ? 0 : Number.parseInt(e.target.value, 10) || 0,
                        )
                    }
                    disabled={!canEdit}
                    readOnly={!canEdit}
                />
                {form.errors.customer_booking_kyc_job_threshold ? (
                    <p className="mt-2 text-sm text-red-600">{form.errors.customer_booking_kyc_job_threshold}</p>
                ) : null}
                {canEdit ? (
                    <button
                        type="button"
                        className="mt-4 rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-50"
                        disabled={form.processing}
                        onClick={() => void onSave()}
                    >
                        Save
                    </button>
                ) : (
                    <p className="mt-4 text-xs text-neutral-500">You do not have permission to update platform settings.</p>
                )}
            </div>
        </AdminLayout>
    );
}
