import { useForm } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';
import { Head } from '@inertiajs/react';

type Payload = {
    guarantor_first_name: string;
    artisan_first_name: string;
    guarantor_type_label: string;
    expires_at: string | null;
};

export default function GuarantorConfirm({
    valid,
    error,
    token,
    payload,
}: {
    valid: boolean;
    error: string | null;
    token: string;
    payload: Payload | null;
}) {
    const form = useForm({
        knows_artisan: true,
        agrees_to_guarantee: true,
        details_correct: true,
        note: '',
        decline: false as boolean,
    });

    const submit = (decline = false) => {
        form.transform((data) => ({
            ...data,
            decline,
            knows_artisan: decline ? false : data.knows_artisan,
            agrees_to_guarantee: decline ? false : data.agrees_to_guarantee,
            details_correct: decline ? false : data.details_correct,
        }));
        form.post(`/guarantors/confirm/${token}`);
    };

    return (
        <PublicLayout>
            <Head title="Confirm guarantor" />
            <section className="mx-auto max-w-lg px-4 py-16">
                <h1 className="font-display text-3xl font-bold text-brand">Guarantor confirmation</h1>
                {!valid || !payload ? (
                    <p className="mt-4 text-neutral-600">{error ?? 'This link is not valid.'}</p>
                ) : (
                    <>
                        <p className="mt-4 text-neutral-600">
                            Hi {payload.guarantor_first_name}, <strong>{payload.artisan_first_name}</strong> listed you
                            as their <strong>{payload.guarantor_type_label}</strong> guarantor on Ise Owo.
                        </p>
                        <div className="mt-8 space-y-4 rounded-xl border border-neutral-200 bg-white p-5">
                            <label className="flex items-start gap-3 text-sm text-neutral-800">
                                <input
                                    type="checkbox"
                                    checked={form.data.knows_artisan}
                                    onChange={(e) => form.setData('knows_artisan', e.target.checked)}
                                    className="mt-1"
                                />
                                I know this artisan personally.
                            </label>
                            <label className="flex items-start gap-3 text-sm text-neutral-800">
                                <input
                                    type="checkbox"
                                    checked={form.data.agrees_to_guarantee}
                                    onChange={(e) => form.setData('agrees_to_guarantee', e.target.checked)}
                                    className="mt-1"
                                />
                                I agree to act as their guarantor.
                            </label>
                            <label className="flex items-start gap-3 text-sm text-neutral-800">
                                <input
                                    type="checkbox"
                                    checked={form.data.details_correct}
                                    onChange={(e) => form.setData('details_correct', e.target.checked)}
                                    className="mt-1"
                                />
                                The details they shared about me are correct.
                            </label>
                            <textarea
                                value={form.data.note}
                                onChange={(e) => form.setData('note', e.target.value)}
                                placeholder="Optional note"
                                className="w-full rounded-lg border border-neutral-200 p-3 text-sm"
                                rows={3}
                            />
                            <div className="flex flex-col gap-2 sm:flex-row">
                                <button
                                    type="button"
                                    disabled={form.processing}
                                    onClick={() => submit(false)}
                                    className="rounded-lg bg-brand px-4 py-3 text-sm font-semibold text-white"
                                >
                                    Confirm
                                </button>
                                <button
                                    type="button"
                                    disabled={form.processing}
                                    onClick={() => submit(true)}
                                    className="rounded-lg border border-neutral-300 px-4 py-3 text-sm font-semibold text-neutral-700"
                                >
                                    Decline
                                </button>
                            </div>
                        </div>
                    </>
                )}
            </section>
        </PublicLayout>
    );
}
