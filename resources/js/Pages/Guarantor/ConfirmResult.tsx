import PublicLayout from '@/Layouts/PublicLayout';
import { Head } from '@inertiajs/react';

export default function GuarantorConfirmResult({
    success,
    declined,
}: {
    success: boolean;
    declined: boolean;
}) {
    return (
        <PublicLayout>
            <Head title="Thank you" />
            <section className="mx-auto max-w-lg px-4 py-16 text-center">
                <h1 className="font-display text-3xl font-bold text-brand">
                    {success ? (declined ? 'Response recorded' : 'Thank you') : 'Something went wrong'}
                </h1>
                <p className="mt-4 text-neutral-600">
                    {declined
                        ? 'You declined this guarantor request. Ise Owo will review it.'
                        : 'Your confirmation was submitted. Ise Owo will review it shortly. You can close this page.'}
                </p>
            </section>
        </PublicLayout>
    );
}
