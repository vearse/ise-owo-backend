import DownloadLink from '@/components/marketing/DownloadLink';
import PublicLayout from '@/Layouts/PublicLayout';
import { ABOUT_HERO_IMAGE, ABOUT_STORY_IMAGE, vettingItems } from '@/content/about';
import { Head, Link } from '@inertiajs/react';
import { BadgeCheck, CheckCircle, Star } from 'lucide-react';

const conductHighlights = [
    'Treat every artisan with respect; harassment or threats lead to account suspension.',
    'Agree on pricing upfront and use in-app chat for job-related communication.',
    'Use SOS during active jobs if you feel unsafe — do not rely on standard support alone.',
];

export default function About() {
    return (
        <PublicLayout>
            <Head title="About & Safety" />

            <section className="bg-brand hero-curve relative overflow-hidden px-4 sm:px-6 md:px-16 py-16 md:py-32 mb-12 md:mb-16 text-white">
                <div
                    className="absolute inset-0 bg-cover bg-center mix-blend-overlay opacity-20"
                    style={{ backgroundImage: `url('${ABOUT_HERO_IMAGE}')` }}
                    aria-hidden
                />
                <div className="max-w-7xl mx-auto relative z-10 text-center">
                    <h1 className="font-display text-4xl md:text-5xl lg:text-6xl font-extrabold mb-6 leading-tight">
                        Built in Nigeria, for Nigerian homes
                    </h1>
                    <p className="text-lg md:text-xl max-w-2xl mx-auto text-brand-light leading-relaxed">
                        We believe that finding quality handwork shouldn&apos;t be a gamble. Experience the dignity of
                        authentic craftsmanship with peace of mind.
                    </p>
                </div>
            </section>

            <section className="max-w-7xl mx-auto px-4 sm:px-6 mb-12 md:mb-16 grid grid-cols-1 md:grid-cols-2 gap-10 md:gap-12 items-center">
                <div>
                    <h2 className="font-display text-3xl font-bold text-brand mb-6">
                        We started with a simple question
                    </h2>
                    <p className="text-neutral-600 mb-4 leading-relaxed">
                        How do we connect skilled artisans with the people who need them, while guaranteeing safety,
                        quality, and fair compensation? Ise Owo was born from the desire to elevate traditional handwork
                        into a reliable, modern service.
                    </p>
                    <p className="text-neutral-600 leading-relaxed">
                        We are replacing uncertainty with trust, and anonymity with accountability.
                    </p>
                </div>
                <DownloadLink
                    className="rounded-xl overflow-hidden shadow-ambient h-72 md:h-96 relative block"
                    ariaLabel="Download the Ise Owo app"
                >
                    <img
                        src={ABOUT_STORY_IMAGE}
                        alt="Nigerian artisan working in a workshop"
                        className="absolute inset-0 w-full h-full object-cover"
                    />
                </DownloadLink>
            </section>

            <section className="bg-neutral-50 py-16 px-4 sm:px-6 mb-12 md:mb-16">
                <div className="max-w-7xl mx-auto grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div className="bg-white p-8 rounded-xl shadow-ambient hover:-translate-y-1 transition-transform">
                        <h3 className="font-display text-2xl font-semibold text-brand mb-4">Our Mission</h3>
                        <p className="text-neutral-600 leading-relaxed">
                            To empower local artisans by providing a secure platform that champions their skills, while
                            offering households dependable, high-quality services they can trust.
                        </p>
                    </div>
                    <div className="bg-white p-8 rounded-xl shadow-ambient hover:-translate-y-1 transition-transform">
                        <h3 className="font-display text-2xl font-semibold text-brand mb-4">Our Vision</h3>
                        <p className="text-neutral-600 leading-relaxed">
                            To become the cornerstone of trust for home services across Nigeria, setting the standard for
                            professionalism, safety, and craftsmanship.
                        </p>
                    </div>
                </div>
            </section>

            <section className="max-w-7xl mx-auto px-4 sm:px-6 mb-12 md:mb-16 text-center">
                <h2 className="font-display text-3xl font-bold text-neutral-900 mb-6">
                    Safety is not a feature.
                    <br />
                    It is the foundation.
                </h2>
                <p className="text-lg text-neutral-600 max-w-3xl mx-auto leading-relaxed">
                    Every interaction on Ise Owo is underpinned by rigorous security protocols and community standards to
                    protect both customers and artisans.
                </p>
            </section>

            <section className="max-w-7xl mx-auto px-4 sm:px-6 mb-12 md:mb-16">
                <div className="bg-brand text-white rounded-xl p-8 md:p-12 shadow-ambient">
                    <h3 className="font-display text-3xl font-bold mb-8">Comprehensive Artisan Vetting</h3>
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                        {vettingItems.map((item, i) => {
                            const Icon = [BadgeCheck, CheckCircle, Star][i] ?? BadgeCheck;
                            return (
                                <div
                                    key={item.title}
                                    className="bg-white/10 p-6 rounded-lg border border-brand-light/30"
                                >
                                    <Icon className="h-8 w-8 text-brand-light mb-4" />
                                    <h4 className="font-display text-xl font-semibold mb-2">{item.title}</h4>
                                    <p className="text-brand-light text-sm leading-relaxed">{item.body}</p>
                                </div>
                            );
                        })}
                    </div>
                </div>
            </section>

            <section className="max-w-3xl mx-auto px-4 sm:px-6 mb-16">
                <h2 className="font-display text-2xl font-bold text-neutral-900 mb-4 text-center">
                    Community standards
                </h2>
                <p className="text-neutral-600 text-center mb-8 leading-relaxed">
                    A few essentials for everyone on Ise Owo. The full guide — with separate customer and artisan
                    sections — lives on our Code of Conduct page.
                </p>
                <ul className="space-y-4 mb-8">
                    {conductHighlights.map((line) => (
                        <li key={line} className="flex gap-3 text-neutral-700 text-sm leading-relaxed">
                            <CheckCircle className="h-5 w-5 text-brand shrink-0 mt-0.5" />
                            <span>{line}</span>
                        </li>
                    ))}
                </ul>
                <div className="text-center">
                    <Link
                        href="/code-of-conduct"
                        className="inline-flex min-h-[48px] items-center justify-center rounded-full bg-brand px-8 text-sm font-semibold text-white hover:bg-brand-dark transition"
                    >
                        Read full Code of Conduct
                    </Link>
                </div>
            </section>
        </PublicLayout>
    );
}
