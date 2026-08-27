import AppStoreButtons from '@/components/marketing/AppStoreButtons';
import DownloadLink from '@/components/marketing/DownloadLink';
import PublicLayout from '@/Layouts/PublicLayout';
import {
    artisanSteps,
    BRAND_HERO_IMAGE,
    customerSteps,
    landingServices,
    testimonials,
    trustStats,
    whyFeatures,
} from '@/content/landing';
import { useDownloadHref } from '@/hooks/useDownloadHref';
import { Head, Link } from '@inertiajs/react';

export default function Welcome() {
    const downloadHref = useDownloadHref();

    return (
        <PublicLayout>
            <Head title="Nigeria's Home Services Marketplace" />

            <section className="relative overflow-hidden bg-white pt-16 pb-24 lg:pt-24 lg:pb-32">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div className="grid lg:grid-cols-2 gap-16 items-center">
                        <div className="max-w-2xl">
                            <span className="inline-block text-brand font-bold tracking-widest text-sm mb-4 uppercase">
                                Nigeria&apos;s Home Services Marketplace
                            </span>
                            <h1 className="font-display text-5xl lg:text-7xl font-extrabold tracking-tight text-neutral-900 leading-[1.1] mb-8">
                                Skilled hands for <span className="text-brand">your home</span>
                            </h1>
                            <p className="text-xl text-neutral-600 leading-relaxed mb-10 max-w-xl">
                                Book cleaning, cooking, repairs, electrical work, and more — from{' '}
                                <span className="border-b-2 border-brand/20 font-semibold">vetted</span> artisans you
                                can trust. Built for real Nigerian homes: simple, fast, and WhatsApp-friendly.
                            </p>
                            <AppStoreButtons />
                        </div>
                        <div className="relative flex justify-center lg:justify-end items-center min-h-[280px] sm:min-h-[360px]">
                            <div
                                className="pointer-events-none absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[min(100%,420px)] aspect-square rounded-full bg-brand-light blur-3xl opacity-50"
                                aria-hidden
                            />
                            <div className="relative z-10 w-full max-w-[260px] sm:max-w-[300px] lg:max-w-[340px] max-h-[min(72vh,560px)] flex items-center justify-center">
                                <DownloadLink
                                    className="block w-full"
                                    ariaLabel="Download the Ise Owo app"
                                >
                                    <img
                                        src={BRAND_HERO_IMAGE}
                                        alt="Ise Owo app preview — browse home services and artisans"
                                        className="w-full h-auto max-h-[min(72vh,560px)] object-contain drop-shadow-2xl"
                                        width={1530}
                                        height={3036}
                                        fetchPriority="high"
                                    />
                                </DownloadLink>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section className="bg-brand-light py-10 border-y border-neutral-100">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div className="flex flex-wrap justify-between items-center gap-8">
                        {trustStats.map((s, i) => (
                            <div key={s.label} className="flex items-center gap-8">
                                {i > 0 ? <div className="hidden md:block h-8 w-px bg-neutral-300" aria-hidden /> : null}
                                <div>
                                    <p className="text-3xl font-bold text-brand">{s.value}</p>
                                    <p className="text-sm text-neutral-600 font-medium">{s.label}</p>
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            </section>

            <section id="services" className="py-24 bg-white">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div className="text-center mb-16">
                        <h2 className="font-display text-4xl font-bold text-neutral-900 mb-4">
                            What can we help you with today?
                        </h2>
                        <p className="text-neutral-600">Professional help for every corner of your home.</p>
                    </div>
                    <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                        {landingServices.map((c) => {
                            const Icon = c.icon;
                            return (
                                <DownloadLink
                                    key={c.name}
                                    className="group bg-white p-8 rounded-2xl border border-neutral-100 hover:bg-brand transition-all duration-300"
                                    ariaLabel={`Download the app to book ${c.name}`}
                                >
                                    <div className="w-14 h-14 rounded-xl bg-brand-light flex items-center justify-center mb-6 text-brand group-hover:bg-white/20 group-hover:text-white transition-colors">
                                        <Icon className="h-7 w-7" />
                                    </div>
                                    <h3 className="text-xl font-bold text-neutral-900 group-hover:text-white transition-colors">
                                        {c.name}
                                    </h3>
                                    <p className="mt-2 text-sm text-neutral-500 group-hover:text-white/80 transition-colors">
                                        {c.blurb}
                                    </p>
                                </DownloadLink>
                            );
                        })}
                        <DownloadLink
                            className="flex flex-col items-center justify-center p-8 border border-dashed border-neutral-300 rounded-2xl hover:border-brand transition-all bg-white text-center"
                            ariaLabel="Download the Ise Owo app"
                        >
                            <p className="font-bold text-brand text-lg">Download the app to get started</p>
                            <p className="mt-2 text-sm text-neutral-500">Browse packages, pricing &amp; categories</p>
                        </DownloadLink>
                    </div>
                </div>
            </section>

            <section className="py-24 bg-brand-light">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div className="grid lg:grid-cols-2 gap-24">
                        <div>
                            <h2 className="font-display text-3xl font-bold text-neutral-900 mb-12">For Customers</h2>
                            <div className="space-y-10">
                                {customerSteps.map((s) => (
                                    <div key={s.step} className="flex gap-6">
                                        <div className="flex-shrink-0 w-12 h-12 bg-brand text-white rounded-full flex items-center justify-center font-bold">
                                            {s.step}
                                        </div>
                                        <div>
                                            <h4 className="text-xl font-bold mb-2 text-neutral-900">{s.title}</h4>
                                            <p className="text-neutral-600">{s.body}</p>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>
                        <div>
                            <h2 className="font-display text-3xl font-bold text-neutral-900 mb-12">For Artisans</h2>
                            <div className="space-y-10">
                                {artisanSteps.map((s) => (
                                    <div key={s.step} className="flex gap-6">
                                        <div className="flex-shrink-0 w-12 h-12 rounded-full border-2 border-brand text-brand flex items-center justify-center font-bold">
                                            {s.step}
                                        </div>
                                        <div>
                                            <h4 className="text-xl font-bold mb-2 text-neutral-900">{s.title}</h4>
                                            <p className="text-neutral-600">{s.body}</p>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>
                    <p className="mt-12 text-center">
                        <Link href="/services" className="text-brand font-bold hover:underline">
                            See the full For You experience →
                        </Link>
                    </p>
                </div>
            </section>

            <section className="py-24 bg-white">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div className="bg-brand rounded-[40px] overflow-hidden p-12 lg:p-20 flex flex-col lg:flex-row gap-16 items-center">
                        <div className="lg:w-1/2">
                            <h2 className="font-display text-4xl lg:text-5xl font-extrabold text-white mb-8 leading-tight">
                                Why families choose Ise Owo
                            </h2>
                            <p className="text-xl text-brand-light leading-relaxed">
                                We verify artisans, show clear pricing where possible, and keep support within reach.
                            </p>
                        </div>
                        <div className="lg:w-1/2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                            {whyFeatures.map((f) => (
                                <div
                                    key={f.label}
                                    className="bg-white/10 backdrop-blur-sm p-8 rounded-[12px] border border-white/10"
                                >
                                    <p className="text-2xl font-bold text-white mb-1">{f.value}</p>
                                    <p className="text-brand-light font-bold text-sm mb-4">{f.label}</p>
                                    <p className="text-white/70 text-sm">{f.sub}</p>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            </section>

            <section className="py-24 bg-white border-y border-neutral-100">
                <div className="max-w-4xl mx-auto px-4 sm:px-6 text-center">
                    <h2 className="font-display text-3xl font-extrabold mb-6 text-neutral-900">Earn with your skills</h2>
                    <p className="text-lg text-neutral-600 mb-10">
                        Join as an artisan: get matched to jobs, build your reputation, and grow your income.
                    </p>
                    {downloadHref ? (
                        <a
                            href={downloadHref}
                            className="inline-block bg-brand text-white px-10 py-4 rounded-xl font-extrabold text-lg hover:opacity-90 transition"
                            rel="noopener noreferrer"
                        >
                            Register as an artisan
                        </a>
                    ) : (
                        <span className="inline-block rounded-xl border border-dashed border-neutral-300 px-10 py-4 font-extrabold text-lg text-neutral-500">
                            App coming soon
                        </span>
                    )}
                </div>
            </section>

            <section className="py-24 bg-white">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <h2 className="font-display text-3xl font-extrabold text-center mb-16 text-neutral-900">
                        Trusted by thousands
                    </h2>
                    <div className="grid md:grid-cols-3 gap-8">
                        {testimonials.map((t) => (
                            <DownloadLink
                                key={t.name}
                                className="bg-white p-8 rounded-[12px] shadow-sm border border-neutral-100 hover:shadow-md transition-shadow"
                                ariaLabel={`Download the app — review from ${t.name}`}
                            >
                                <div className="flex gap-1 text-brand-orange mb-6" aria-hidden>
                                    {'★★★★★'}
                                </div>
                                <p className="text-neutral-700 italic mb-8 leading-relaxed">&ldquo;{t.quote}&rdquo;</p>
                                <div className="flex items-center gap-4">
                                    <img src={t.avatar} alt={t.name} className="w-12 h-12 rounded-full object-cover" />
                                    <div>
                                        <p className="font-bold">{t.name}</p>
                                        <p className="text-xs text-neutral-500">{t.location}</p>
                                    </div>
                                </div>
                            </DownloadLink>
                        ))}
                    </div>
                </div>
            </section>

            <section className="py-24 bg-white">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div className="bg-neutral-900 rounded-[40px] text-center p-16 lg:p-24 text-white">
                        <h2 className="font-display text-4xl lg:text-5xl font-extrabold mb-8">
                            Ready to simplify your home?
                        </h2>
                        <p className="text-xl text-neutral-400 mb-12 max-w-2xl mx-auto">
                            Download the Ise Owo app today — we&apos;ll open the right store for your phone.
                        </p>
                        <AppStoreButtons variant="light" size="lg" className="justify-center" />
                    </div>
                </div>
            </section>
        </PublicLayout>
    );
}
