import { Head, Link } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';

const steps = [
    {
        step: '1',
        title: 'Tell us what you need',
        body: 'Pick a service category, time, and location — no jargon, no long forms.',
    },
    {
        step: '2',
        title: 'We match trusted artisans',
        body: 'Verified professionals who fit your job. Fair, transparent matching.',
    },
    {
        step: '3',
        title: 'Job done, pay with confidence',
        body: 'Cash or digital options where available. Rate your experience to help the community.',
    },
    {
        step: '4',
        title: 'Need help? We’re here',
        body: 'WhatsApp-friendly support for when plans change or questions come up.',
    },
];

export default function WhoWeAre() {
    return (
        <PublicLayout>
            <Head title="Who we are" />
            {/* was to-stone-50 */}
            <div className="bg-gradient-to-b from-white to-neutral-50">
                <div className="mx-auto max-w-3xl px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
                    <p className="text-center text-sm font-semibold uppercase tracking-widest text-brand-dark">
                        Who we are
                    </p>
                    <h1 className="mt-4 text-center text-4xl font-bold tracking-tight text-neutral-900 sm:text-5xl">
                        Home services, built for Nigeria
                    </h1>
                    <p className="mt-6 text-center text-lg leading-relaxed text-neutral-700">
                        Ise Owo connects households and businesses with skilled artisans and home-service
                        professionals — cleaning, cooking, repairs, childcare, and more. We focus on{' '}
                        {/* was text-stone-800 */}
                        <strong className="font-semibold text-neutral-900">trust</strong>,{' '}
                        <strong className="font-semibold text-neutral-900">simplicity</strong>, and{' '}
                        <strong className="font-semibold text-neutral-900">channels people already use</strong>{' '}
                        (including WhatsApp), because that’s how work gets done here.
                    </p>
                </div>
            </div>

            <div className="mx-auto max-w-6xl px-4 pb-20 sm:px-6 lg:px-8">
                <div className="grid gap-12 lg:grid-cols-2 lg:gap-16">
                    {/* was border-stone-200 */}
                    <section className="rounded-3xl border border-neutral-200 bg-white p-8 shadow-sm">
                        <h2 className="text-xl font-bold text-neutral-900">For customers</h2>
                        <p className="mt-3 text-neutral-700 leading-relaxed">
                            Busy families, tenants, and small businesses who need reliable help without
                            endless phone trees. Book services with clarity on who is coming and what to
                            expect.
                        </p>
                    </section>
                    <section className="rounded-3xl border border-neutral-200 bg-white p-8 shadow-sm">
                        <h2 className="text-xl font-bold text-neutral-900">For artisans</h2>
                        <p className="mt-3 text-neutral-700 leading-relaxed">
                            Skilled workers who want steady demand, fair visibility, and tools to manage
                            jobs and grow reputation — not just another informal gig.
                        </p>
                    </section>
                </div>

                <section className="mt-16">
                    <h2 className="text-center text-2xl font-bold text-neutral-900 sm:text-3xl">
                        How it works
                    </h2>
                    <ol className="mt-12 space-y-6">
                        {steps.map((item) => (
                            <li
                                key={item.step}
                                className="flex gap-6 rounded-2xl border border-neutral-200 bg-neutral-50/80 p-6"
                            >
                                <span className="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-brand text-lg font-bold text-white">
                                    {item.step}
                                </span>
                                <div>
                                    <h3 className="font-semibold text-neutral-900">{item.title}</h3>
                                    <p className="mt-2 text-neutral-700 leading-relaxed">{item.body}</p>
                                </div>
                            </li>
                        ))}
                    </ol>
                </section>

                <section className="mt-16 rounded-3xl bg-brand-dark px-8 py-10 text-center text-white">
                    <h2 className="text-xl font-bold">Trust by design</h2>
                    <p className="mx-auto mt-3 max-w-2xl text-brand-light leading-relaxed">
                        Verification, ratings, and platform oversight work together so both sides know what
                        they’re getting. We’re building for the long term — not one-off gigs with no
                        accountability.
                    </p>
                    <Link
                        href="/"
                        className="mt-8 inline-flex min-h-[48px] items-center justify-center rounded-full bg-white px-8 text-sm font-semibold text-brand-dark transition hover:bg-brand-light focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-brand-dark"
                    >
                        Back to home
                    </Link>
                </section>
            </div>
        </PublicLayout>
    );
}
