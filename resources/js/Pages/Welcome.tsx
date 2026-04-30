import { Head } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';

const categories = [
    { name: 'Cleaning', blurb: 'Home, office & post-event', emoji: '🧹' },
    { name: 'Cooking', blurb: 'Daily cook & meal prep', emoji: '🍳' },
    { name: 'Electrical', blurb: 'Wiring, generator & repairs', emoji: '⚡' },
    { name: 'Plumbing', blurb: 'Pipes, drains & installs', emoji: '🚿' },
    { name: 'Carpentry', blurb: 'Assembly & woodwork', emoji: '🪚' },
    { name: 'AC & appliances', blurb: 'Install & service', emoji: '❄️' },
    { name: 'Painting & tiling', blurb: 'Walls & floors', emoji: '🎨' },
    { name: 'Car washing', blurb: 'At your doorstep', emoji: '🚗' },
    { name: 'Laundry', blurb: 'Wash & iron at home', emoji: '👕' },
    { name: 'Babysitting', blurb: 'Verified childcare', emoji: '👶' },
    { name: 'General labour', blurb: 'Moving & odd jobs', emoji: '💪' },
];

const stats = [
    { label: 'Support', value: '24/7', sub: 'Customer care' },
    { label: 'Artisans', value: 'Verified', sub: 'Identity checked' },
    { label: 'Booking', value: 'Simple', sub: 'App or WhatsApp' },
    { label: 'Coverage', value: 'Lagos+', sub: 'Expanding cities' },
];

export default function Welcome() {
    return (
        <PublicLayout>
            <Head title="Welcome" />
            <section className="relative overflow-hidden bg-gradient-to-b from-brand-light via-white to-neutral-50">
                <div
                    className="pointer-events-none absolute inset-0 opacity-40"
                    aria-hidden
                    style={{
                        backgroundImage:
                            'radial-gradient(circle at 20% 20%, rgb(26 107 74 / 0.22), transparent 45%), radial-gradient(circle at 80% 0%, rgb(19 79 55 / 0.18), transparent 40%)',
                    }}
                />
                <div className="relative mx-auto max-w-6xl px-4 pb-20 pt-16 sm:px-6 sm:pt-24 lg:px-8 lg:pt-28">
                    <div className="mx-auto max-w-3xl text-center">
                        <p className="text-sm font-semibold uppercase tracking-[0.2em] text-brand-dark">
                            Nigeria&apos;s home services marketplace
                        </p>
                        {/* was text-stone-900 */}
                        <h1 className="mt-4 text-4xl font-bold tracking-tight text-neutral-900 sm:text-5xl lg:text-6xl">
                            Skilled hands for{' '}
                            <span className="bg-gradient-to-r from-brand-dark to-brand bg-clip-text text-transparent">
                                your home
                            </span>
                        </h1>
                        {/* was text-stone-600 */}
                        <p className="mt-6 text-lg leading-relaxed text-neutral-700 sm:text-xl">
                            Book cleaning, cooking, repairs, electrical work, and more — from vetted
                            artisans you can trust. Built for real Nigerian homes: simple, fast, and
                            WhatsApp-friendly.
                        </p>
                        <div className="mt-10 flex flex-col items-center justify-center gap-4 sm:flex-row">
                            {/* was bg-stone-900 hover:bg-stone-800 ring-stone-900 */}
                            <a
                                href="#"
                                className="inline-flex w-full min-h-[52px] max-w-xs items-center justify-center rounded-full bg-neutral-900 px-8 text-base font-semibold text-white shadow-lg transition hover:bg-neutral-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2 sm:w-auto"
                            >
                                App Store
                            </a>
                            <a
                                href="#"
                                className="inline-flex w-full min-h-[52px] max-w-xs items-center justify-center rounded-full border-2 border-brand-dark bg-white px-8 text-base font-semibold text-brand-dark transition hover:bg-brand-light focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 sm:w-auto"
                            >
                                Google Play
                            </a>
                        </div>
                    </div>
                </div>
            </section>

            {/* was border-stone-200 */}
            <section className="border-y border-neutral-200 bg-white py-16">
                <div className="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                    <div className="text-center">
                        <h2 className="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl">
                            Services we cover
                        </h2>
                        <p className="mx-auto mt-3 max-w-2xl text-neutral-700">
                            One place to find help for your home — from everyday chores to skilled trades.
                        </p>
                    </div>
                    <ul className="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        {categories.map((c) => (
                            <li
                                key={c.name}
                                className="group rounded-2xl border border-neutral-200 bg-neutral-50/80 p-5 shadow-sm transition hover:border-brand/30 hover:shadow-md"
                            >
                                <span className="text-2xl" aria-hidden>
                                    {c.emoji}
                                </span>
                                <h3 className="mt-3 font-semibold text-neutral-900">{c.name}</h3>
                                <p className="mt-1 text-sm text-neutral-700">{c.blurb}</p>
                            </li>
                        ))}
                    </ul>
                </div>
            </section>

            <section className="py-16">
                <div className="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                    <div className="rounded-3xl bg-gradient-to-br from-brand-dark to-neutral-900 px-6 py-12 text-white shadow-xl sm:px-12 lg:px-16">
                        <div className="grid gap-10 lg:grid-cols-2 lg:items-center">
                            <div>
                                <h2 className="text-2xl font-bold sm:text-3xl">Why families choose Ise Owo</h2>
                                <p className="mt-4 text-brand-light/95 leading-relaxed">
                                    We verify artisans, show clear pricing where possible, and keep support
                                    within reach — so you spend less time worrying and more time living.
                                </p>
                            </div>
                            <ul className="grid grid-cols-2 gap-6">
                                {stats.map((s) => (
                                    <li
                                        key={s.label}
                                        className="rounded-2xl bg-white/10 p-4 backdrop-blur-sm"
                                    >
                                        <p className="text-2xl font-bold text-white">{s.value}</p>
                                        <p className="text-sm font-medium text-brand-light">{s.label}</p>
                                        <p className="mt-1 text-xs text-brand-light/90">{s.sub}</p>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    </div>
                </div>
            </section>

            {/* was border-stone-200 bg-stone-100 */}
            <section className="border-t border-neutral-200 bg-neutral-100 py-16">
                <div className="mx-auto max-w-3xl px-4 text-center sm:px-6 lg:px-8">
                    <h2 className="text-2xl font-bold text-neutral-900">Earn with your skills</h2>
                    <p className="mt-3 text-neutral-700">
                        Join as an artisan: get matched to jobs, build your reputation, and grow your income
                        — with tools designed for how work really happens in Nigeria.
                    </p>
                    <a
                        href="#"
                        className="mt-8 inline-flex min-h-[52px] items-center justify-center rounded-full bg-brand px-8 text-base font-semibold text-white shadow-md transition hover:bg-brand-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2"
                    >
                        Register as an artisan
                    </a>
                </div>
            </section>
        </PublicLayout>
    );
}
