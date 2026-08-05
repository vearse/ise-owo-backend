import AppStoreButtons from '@/components/marketing/AppStoreButtons';
import CatalogIcon from '@/components/marketing/CatalogIcon';
import DownloadLink from '@/components/marketing/DownloadLink';
import { useMarketingContact } from '@/components/marketing/MarketingContactContext';
import { useMarketing } from '@/hooks/useMarketing';
import { filterPublicCatalogCategories, formatCatalogPriceFrom, publicCatalogChips } from '@/lib/publicCatalog';
import { primaryDownloadHref } from '@/lib/marketingLinks';
import PublicLayout from '@/Layouts/PublicLayout';
import type { PublicServicesListPageProps } from '@/types/publicCatalog';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, CheckCircle, Download, Mail, Package, Search, ShieldCheck } from 'lucide-react';
import { useMemo, useState } from 'react';

export default function ServicesList({ categories, featuredCategorySlugs }: PublicServicesListPageProps) {
    return (
        <PublicLayout>
            <Head title="Services Directory" />
            <ServicesDirectory categories={categories} featuredCategorySlugs={featuredCategorySlugs} />
        </PublicLayout>
    );
}

function ServicesDirectory({ categories, featuredCategorySlugs }: PublicServicesListPageProps) {
    const { openContact } = useMarketingContact();
    const { app_store_url, play_store_url } = useMarketing();
    const appHref = primaryDownloadHref({ app_store_url, play_store_url });
    const [activeChip, setActiveChip] = useState<string>('All');
    const [query, setQuery] = useState('');

    const chips = useMemo(() => publicCatalogChips(categories), [categories]);

    const filtered = useMemo(
        () => filterPublicCatalogCategories(categories, activeChip, query, featuredCategorySlugs),
        [categories, activeChip, query, featuredCategorySlugs],
    );

    const showingFeatured =
        activeChip === 'All' && query.trim() === '' && categories.length > featuredCategorySlugs.length;

    return (
        <>
            <section className="relative pt-16 pb-12 px-4 sm:px-6 max-w-5xl mx-auto text-center pattern-bg">
                {/* <Link
                    href="/services"
                    className="inline-flex items-left gap-2 text-sm font-semibold text-brand hover:opacity-90 mb-8"
                >
                    <ArrowLeft className="h-4 w-4" />
                    Back to Services
                </Link> */}
                <span className="inline-block mb-4 text-sm font-bold tracking-widest text-brand uppercase font-display">
                    What we cover
                </span>
                <h1 className="font-display text-4xl md:text-5xl lg:text-6xl font-extrabold text-neutral-900 mb-6 leading-tight">
                    Every skill your home needs, <span className="text-brand">in one place</span>
                </h1>
                <p className="text-xl text-neutral-600 mb-10 max-w-3xl mx-auto">
                    From quick fixes to full home transformations — browse services available on Ise Owo and book the
                    right artisan through the app.
                </p>
                <div className="max-w-2xl mx-auto relative">
                    <Search className="absolute left-6 top-1/2 -translate-y-1/2 h-6 w-6 text-brand pointer-events-none" />
                    <input
                        type="search"
                        value={query}
                        onChange={(e) => setQuery(e.target.value)}
                        placeholder="Search a service e.g. plumber, cleaner, electrician..."
                        className="block w-full pl-16 pr-6 py-5 rounded-full bg-white border border-neutral-200 shadow-sm focus:ring-2 focus:ring-brand focus:border-transparent text-lg outline-none"
                    />
                </div>
            </section>

            {chips.length > 1 ? (
                <div className="sticky top-20 z-40 bg-white/95 backdrop-blur-md border-b border-neutral-200 py-4 px-4 sm:px-6">
                    <div className="max-w-7xl mx-auto overflow-x-auto no-scrollbar flex gap-3 pb-1 snap-x">
                        {chips.map((chip) => (
                            <button
                                key={chip}
                                type="button"
                                onClick={() => setActiveChip(chip)}
                                className={`snap-start whitespace-nowrap px-5 py-2.5 rounded-full text-sm font-semibold transition-colors ${
                                    activeChip === chip
                                        ? 'bg-brand text-white'
                                        : 'bg-neutral-100 text-neutral-600 hover:bg-neutral-200'
                                }`}
                            >
                                {chip}
                            </button>
                        ))}
                    </div>
                </div>
            ) : null}

            <div className="py-16 px-4 sm:px-6 max-w-7xl mx-auto space-y-24">
                {showingFeatured ? (
                    <p className="text-center text-sm font-medium text-neutral-500 -mt-6 mb-4">
                        Showing {featuredCategorySlugs.length} featured categories — pick a chip or search to explore
                        more.
                    </p>
                ) : null}

                {categories.length === 0 ? (
                    <p className="text-center text-neutral-600 text-lg py-12">
                        Services are being updated. Download the app to browse the full catalog.
                    </p>
                ) : filtered.length === 0 ? (
                    <p className="text-center text-neutral-600 text-lg py-12">
                        No services match your search. Try another category or keyword.
                    </p>
                ) : (
                    filtered.map((cat) => (
                        <section key={cat.slug}>
                            <div className="flex flex-col md:flex-row md:items-end justify-between mb-8 pl-4 border-l-4 border-brand">
                                <div>
                                    <p className="text-xs font-bold uppercase tracking-wider text-brand mb-2">
                                        {cat.group_label}
                                    </p>
                                    <h2 className="font-display text-3xl font-extrabold text-neutral-900 mb-2">
                                        {cat.name}
                                    </h2>
                                    <p className="text-neutral-600 text-lg">
                                        {cat.description?.trim() || `Book trusted ${cat.name.toLowerCase()} on Ise Owo.`}
                                    </p>
                                </div>
                            </div>
                            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                                {cat.services.map((service) => (
                                    <DownloadLink
                                        key={service.id}
                                        className="bg-white rounded-xl p-6 shadow-ambient hover:-translate-y-1 transition-transform flex flex-col h-full border border-neutral-100"
                                        ariaLabel={`Download the app to book ${service.name}`}
                                    >
                                        <div className="w-12 h-12 bg-brand-light rounded-lg flex items-center justify-center mb-6 text-brand">
                                            <CatalogIcon icon={service.icon ?? cat.icon} slug={service.slug} />
                                        </div>
                                        <h3 className="text-xl font-bold text-neutral-900 font-display mb-2">
                                            {service.name}
                                        </h3>
                                        <p className="text-neutral-600 mb-6 flex-grow">
                                            {service.description?.trim() || `Book ${service.name} with a vetted artisan.`}
                                        </p>
                                        <div className="mt-auto flex items-end justify-between gap-4">
                                            <div className="text-brand font-semibold">
                                                {formatCatalogPriceFrom(service)}
                                            </div>
                                            <span className="text-brand-orange font-bold text-sm flex items-center shrink-0">
                                                Book on app <ArrowRight className="h-4 w-4 ml-1" />
                                            </span>
                                        </div>
                                    </DownloadLink>
                                ))}
                            </div>
                        </section>
                    ))
                )}
            </div>

            <section className="bg-brand-light py-16 px-4 text-center border-y border-neutral-100">
                <div className="max-w-4xl mx-auto">
                    <h2 className="font-display text-3xl md:text-4xl font-extrabold text-neutral-900 mb-4">
                        No hidden fees. No surprises.
                    </h2>
                    <p className="text-lg text-neutral-600 mb-10 max-w-2xl mx-auto">
                        We believe in total transparency. Our pricing structure ensures you know exactly what you&apos;re
                        paying for before the job begins.
                    </p>
                    <div className="flex flex-wrap justify-center gap-4">
                        {[
                            { icon: CheckCircle, label: 'Upfront package pricing' },
                            { icon: Package, label: 'Materials flagged in advance' },
                            { icon: ShieldCheck, label: 'Pay only when satisfied' },
                        ].map(({ icon: Icon, label }) => (
                            <span
                                key={label}
                                className="bg-white text-neutral-900 px-6 py-3 rounded-full font-semibold shadow-sm border border-neutral-200 flex items-center"
                            >
                                <Icon className="text-brand mr-2 h-5 w-5" />
                                {label}
                            </span>
                        ))}
                    </div>
                </div>
            </section>

            <section className="py-20 px-4 text-center bg-white">
                <div className="max-w-3xl mx-auto border border-neutral-200 rounded-2xl p-12 shadow-sm">
                    <h2 className="font-display text-3xl font-extrabold text-neutral-900 mb-6">
                        Don&apos;t see what you&apos;re looking for?
                    </h2>
                    <p className="text-lg text-neutral-600 mb-8">
                        Our network of artisans is vast. If you have a specific request, reach out and we&apos;ll connect
                        you with the right expert.
                    </p>
                    <div className="flex flex-col sm:flex-row justify-center gap-4">
                        {appHref ? (
                            <a
                                href={appHref}
                                className="bg-brand text-white px-8 py-4 rounded-lg font-bold hover:opacity-90 transition-opacity flex items-center justify-center"
                            >
                                Download the App
                                <Download className="ml-2 h-5 w-5" />
                            </a>
                        ) : (
                            <span className="rounded-lg border border-dashed border-neutral-300 px-8 py-4 font-bold text-neutral-500">
                                App download coming soon
                            </span>
                        )}
                        <button
                            type="button"
                            onClick={openContact}
                            className="bg-transparent text-brand border-2 border-brand px-8 py-4 rounded-lg font-bold hover:bg-brand-light transition-colors flex items-center justify-center"
                        >
                            Contact Us
                            <Mail className="ml-2 h-5 w-5" />
                        </button>
                    </div>
                </div>
            </section>

            <section className="bg-brand-dark py-24 px-4 text-center text-white">
                <div className="max-w-4xl mx-auto">
                    <h2 className="font-display text-4xl md:text-5xl font-extrabold mb-8">Ready to book a service?</h2>
                    <p className="text-xl text-brand-light mb-12 max-w-2xl mx-auto opacity-90">
                        Get the Ise Owo app to instantly connect with vetted artisans, track your bookings, and manage
                        payments securely.
                    </p>
                    <AppStoreButtons variant="light" className="justify-center" />
                </div>
            </section>
        </>
    );
}
