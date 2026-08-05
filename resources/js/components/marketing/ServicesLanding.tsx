import AppStoreButtons from '@/components/marketing/AppStoreButtons';
import DownloadLink from '@/components/marketing/DownloadLink';
import MarketingDownloadImage from '@/components/marketing/MarketingDownloadImage';
import {
    ARTISAN_HERO_IMAGE,
    CUSTOMER_HERO_IMAGE,
    artisanTestimonials,
    artisanTools,
    careerLadder,
    customerTestimonials,
    popularServices,
} from '@/content/forYou';
import { useDownloadHref } from '@/hooks/useDownloadHref';
import { useMarketing } from '@/hooks/useMarketing';
import { isMarketingHref } from '@/lib/marketingLinks';
import {
    ArrowRight,
    Badge,
    BarChart3,
    Bolt,
    Calendar,
    CheckCircle,
    Handshake,
    MessageCircle,
    PiggyBank,
    Scale,
    Search,
    Shield,
    ShieldCheck,
    UserPlus,
    UserCheck,
    Wallet,
} from 'lucide-react';
import { useEffect, useState } from 'react';

type View = 'customer' | 'artisan';

const customerSteps = [
    { icon: Search, title: 'Find', body: 'Browse verified experts nearby.' },
    { icon: Calendar, title: 'Book', body: 'Schedule at your convenience.' },
    { icon: Bolt, title: 'Connect', body: 'Chat and confirm details.' },
    { icon: CheckCircle, title: 'Done', body: 'Review and pay securely.' },
] as const;

const artisanSteps = [
    { icon: UserPlus, title: 'Register', body: 'Set up your profile for free.' },
    { icon: UserCheck, title: 'Verify', body: 'Pass our quality screening.' },
    { icon: Handshake, title: 'Work', body: 'Get bookings directly.' },
    { icon: PiggyBank, title: 'Grow', body: 'Withdraw earnings daily.' },
] as const;

const trustCards = [
    {
        icon: ShieldCheck,
        title: 'Verified Artisans',
        body: 'Every professional on our platform undergoes a multi-step background check and skill assessment.',
    },
    {
        icon: Shield,
        title: 'Payment Protection',
        body: 'We hold payments in escrow. Funds are only released when you confirm the job is done to your satisfaction.',
    },
    {
        icon: MessageCircle,
        title: 'Always Supported',
        body: 'Our dedicated Nigerian-based support team is available 24/7 to resolve any issues during your project.',
    },
] as const;

const toolIcons = [Badge, MessageCircle, Wallet, Calendar, Scale, BarChart3] as const;

function ladderClasses(theme: (typeof careerLadder)[number]['theme']) {
    switch (theme) {
        case 'experience':
            return 'bg-brand-light border-brand/30 text-brand-dark h-[180px]';
        case 'secondary':
            return 'bg-secondary/20 border-secondary text-brand-dark h-[220px]';
        case 'brand':
            return 'bg-brand text-white border-brand h-[260px]';
        case 'dark':
            return 'bg-brand-dark text-white border-white h-[300px]';
        default:
            return 'bg-neutral-100 border-neutral-300 text-neutral-900 h-auto';
    }
}

export default function ServicesLanding() {
    const { app_store_url, play_store_url } = useMarketing();
    const downloadHref = useDownloadHref();
    const [view, setView] = useState<View>('customer');

    useEffect(() => {
        const hash = window.location.hash;
        if (hash === '#artisan' || hash === '#for-you-artisan') {
            setView('artisan');
        }
    }, []);

    const switchView = (next: View) => {
        setView(next);
        window.scrollTo({ top: 320, behavior: 'smooth' });
    };

    return (
        <>
            <section className="max-w-7xl mx-auto px-4 sm:px-6 py-16 md:py-20 text-center">
                <span className="inline-block text-brand font-bold tracking-widest text-xs mb-4 uppercase">
                    Built for you
                </span>
                <h1 className="font-display text-4xl md:text-6xl font-semibold text-neutral-900 leading-tight max-w-4xl mx-auto">
                    Whether you need help or offer it — Ise Owo works for you
                </h1>
                <p className="mt-6 text-lg text-neutral-600 max-w-2xl mx-auto">
                    The bridge between master craftsmen and quality-seeking customers across Nigeria. Select your path
                    below to see how we empower your journey.
                </p>
                <div className="mt-12 flex justify-center">
                    <div className="relative bg-neutral-200 p-1.5 rounded-full flex items-center shadow-inner">
                        <div
                            className="absolute h-[calc(100%-12px)] w-[calc(50%-12px)] bg-white rounded-full shadow-sm transition-all duration-400 ease-out top-[6px]"
                            style={{ left: view === 'customer' ? '6px' : 'calc(50% + 6px)' }}
                        />
                        <button
                            type="button"
                            onClick={() => switchView('customer')}
                            className={`relative z-10 px-6 sm:px-8 py-3 rounded-full text-sm font-bold transition-colors ${
                                view === 'customer' ? 'text-brand' : 'text-neutral-500'
                            }`}
                        >
                            I need a service
                        </button>
                        <button
                            type="button"
                            onClick={() => switchView('artisan')}
                            className={`relative z-10 px-6 sm:px-8 py-3 rounded-full text-sm font-bold transition-colors ${
                                view === 'artisan' ? 'text-brand' : 'text-neutral-500'
                            }`}
                        >
                            I offer a service
                        </button>
                    </div>
                </div>
            </section>

            {view === 'customer' ? (
                <div className="space-y-24 md:space-y-32 pb-20">
                    <section className="max-w-7xl mx-auto px-4 sm:px-6 grid md:grid-cols-2 items-center gap-12 md:gap-16">
                        <div>
                            <h2 className="font-display text-3xl font-semibold text-neutral-900 mb-6">
                                Finding a trusted artisan used to be hard
                            </h2>
                            <p className="text-lg text-neutral-600 leading-relaxed">
                                We remember the endless phone calls, the unverified recommendations, and the uncertainty
                                of quality. Ise Owo was built to change that story. We provide a curated marketplace
                                where trust is the currency and excellence is the standard.
                            </p>
                        </div>
                        <MarketingDownloadImage
                            src={CUSTOMER_HERO_IMAGE}
                            alt="Customer booking a service on their phone at home"
                            className="bg-brand-light rounded-xl overflow-hidden aspect-video relative group"
                        />
                    </section>

                    <section className="bg-brand-light py-20 md:py-24">
                        <div className="max-w-7xl mx-auto px-4 sm:px-6">
                            <h3 className="text-center font-display text-2xl font-semibold mb-12 md:mb-16">How it works</h3>
                            <div className="relative grid sm:grid-cols-2 md:grid-cols-4 gap-8">
                                <div className="hidden md:block absolute top-8 left-0 w-full border-t-2 border-dashed border-brand/20" />
                                {customerSteps.map(({ icon: Icon, title, body }) => (
                                    <div key={title} className="relative z-10 flex flex-col items-center text-center">
                                        <div className="w-16 h-16 bg-white rounded-full flex items-center justify-center shadow-sm mb-6">
                                            <Icon className="h-7 w-7 text-brand" />
                                        </div>
                                        <h4 className="font-bold text-neutral-900 mb-2">{title}</h4>
                                        <p className="text-sm text-neutral-600">{body}</p>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </section>

                    <section className="max-w-7xl mx-auto px-4 sm:px-6">
                        <div className="flex justify-between items-end mb-10">
                            <h3 className="font-display text-2xl font-semibold">Popular Services</h3>
                            {downloadHref ? (
                                <a
                                    href={downloadHref}
                                    className="text-brand font-bold flex items-center gap-2 group hover:opacity-90"
                                    rel="noopener noreferrer"
                                >
                                    Download app
                                    <ArrowRight className="h-5 w-5 group-hover:translate-x-1 transition-transform" />
                                </a>
                            ) : null}
                        </div>
                        <div className="flex flex-wrap gap-3 sm:gap-4">
                            {popularServices.map((service) => (
                                <DownloadLink
                                    key={service}
                                    className="px-6 sm:px-8 py-3 sm:py-4 rounded-full font-medium transition-colors bg-neutral-200 text-neutral-800 hover:bg-brand hover:text-white"
                                    ariaLabel={`Download the app to book ${service}`}
                                >
                                    {service}
                                </DownloadLink>
                            ))}
                        </div>
                    </section>

                    <section className="max-w-7xl mx-auto px-4 sm:px-6 grid md:grid-cols-3 gap-6 md:gap-8">
                        {trustCards.map(({ icon: Icon, title, body }) => (
                            <DownloadLink
                                key={title}
                                className="bg-white p-8 md:p-10 rounded-xl border border-neutral-100 shadow-sm hover:shadow-md transition-shadow"
                                ariaLabel={`Download the app — ${title}`}
                            >
                                <Icon className="h-10 w-10 text-brand mb-6" />
                                <h4 className="text-xl font-bold mb-4">{title}</h4>
                                <p className="text-neutral-600">{body}</p>
                            </DownloadLink>
                        ))}
                    </section>

                    <section className="max-w-7xl mx-auto px-4 sm:px-6">
                        <h3 className="font-display text-2xl font-semibold text-center mb-12 md:mb-16">
                            Stories from our community
                        </h3>
                        <div className="grid md:grid-cols-2 gap-6 md:gap-8">
                            {customerTestimonials.map((t) => (
                                <DownloadLink
                                    key={t.name}
                                    className="bg-white p-8 rounded-xl shadow-sm border border-neutral-100 hover:shadow-md transition-shadow"
                                    ariaLabel={`Download the app — story from ${t.name}`}
                                >
                                    <div className="flex items-center gap-4 mb-6">
                                        <div
                                            className={`w-12 h-12 rounded-full flex items-center justify-center font-bold ${t.bgClass}`}
                                        >
                                            {t.initials}
                                        </div>
                                        <div>
                                            <h5 className="font-bold">{t.name}</h5>
                                            <p className="text-xs text-neutral-500">{t.location}</p>
                                        </div>
                                    </div>
                                    <p className="text-neutral-600 italic leading-relaxed">&ldquo;{t.quote}&rdquo;</p>
                                </DownloadLink>
                            ))}
                        </div>
                    </section>

                    <section className="max-w-7xl mx-auto px-4 sm:px-6 pb-8">
                        <div className="bg-brand rounded-xl p-10 md:p-20 text-center text-white">
                            <h2 className="font-display text-3xl md:text-5xl font-bold mb-6 md:mb-8">
                                Your home deserves better
                            </h2>
                            <p className="text-brand-light text-lg mb-10 max-w-xl mx-auto opacity-90">
                                Join 50,000+ Nigerians getting things done with verified expertise.
                            </p>
                            <AppStoreButtons variant="light" className="justify-center" size="md" />
                        </div>
                    </section>
                </div>
            ) : (
                <div id="artisan" className="space-y-24 md:space-y-32 pb-20 scroll-mt-24">
                    <section className="max-w-7xl mx-auto px-4 sm:px-6 grid md:grid-cols-2 items-center gap-12 md:gap-16">
                        <div>
                            <h2 className="font-display text-3xl font-semibold text-neutral-900 mb-6">
                                Your skills deserve more customers
                            </h2>
                            <p className="text-lg text-neutral-600 leading-relaxed">
                                Mastery shouldn&apos;t go unnoticed. We provide you with the digital storefront, the
                                marketing, and the secure payment infrastructure you need to turn your craft into a
                                thriving business. No more chasing payments or waiting for random referrals.
                            </p>
                        </div>
                        <MarketingDownloadImage
                            src={ARTISAN_HERO_IMAGE}
                            alt="Artisan carpenter in a workshop"
                            className="bg-brand rounded-xl overflow-hidden aspect-video relative group"
                        />
                    </section>

                    <section className="bg-brand py-20 md:py-24 text-white">
                        <div className="max-w-7xl mx-auto px-4 sm:px-6">
                            <h3 className="text-center font-display text-2xl font-semibold mb-12 md:mb-16">
                                Your path to success
                            </h3>
                            <div className="relative grid sm:grid-cols-2 md:grid-cols-4 gap-8">
                                <div className="hidden md:block absolute top-8 left-0 w-full border-t-2 border-dashed border-white/20" />
                                {artisanSteps.map(({ icon: Icon, title, body }) => (
                                    <div key={title} className="relative z-10 flex flex-col items-center text-center">
                                        <div className="w-16 h-16 bg-white/10 rounded-full flex items-center justify-center backdrop-blur-md mb-6">
                                            <Icon className="h-7 w-7 text-white" />
                                        </div>
                                        <h4 className="font-bold mb-2">{title}</h4>
                                        <p className="text-sm text-brand-light">{body}</p>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </section>

                    <section className="max-w-7xl mx-auto px-4 sm:px-6">
                        <h3 className="font-display text-2xl font-semibold text-center mb-12 md:mb-16">
                            The Artisan Career Ladder
                        </h3>
                        <div className="flex flex-col md:flex-row items-end gap-4 overflow-x-auto pb-4 no-scrollbar">
                            {careerLadder.map((stage) => (
                                <DownloadLink
                                    key={stage.title}
                                    className={`flex-1 min-w-[220px] p-6 md:p-8 rounded-xl border-b-4 flex flex-col justify-end ${ladderClasses(stage.theme)}`}
                                    ariaLabel={`Download the app — ${stage.title}`}
                                >
                                    <span className="text-xs font-bold opacity-80">{stage.stage}</span>
                                    <h4 className="text-xl md:text-2xl font-bold mt-2">{stage.title}</h4>
                                    <p className="text-sm mt-4 opacity-90">{stage.body}</p>
                                </DownloadLink>
                            ))}
                        </div>
                    </section>

                    <section className="max-w-7xl mx-auto px-4 sm:px-6">
                        <h3 className="font-display text-2xl font-semibold mb-10">Tools to build your business</h3>
                        <div className="grid sm:grid-cols-2 md:grid-cols-3 gap-6">
                            {artisanTools.map((tool, i) => {
                                const Icon = toolIcons[i] ?? Badge;
                                return (
                                    <DownloadLink
                                        key={tool.title}
                                        className="p-8 bg-white rounded-xl border border-neutral-100 hover:shadow-md transition-shadow"
                                        ariaLabel={`Download the app — ${tool.title}`}
                                    >
                                        <Icon className="h-8 w-8 text-brand mb-4" />
                                        <h5 className="font-bold mb-2">{tool.title}</h5>
                                        <p className="text-sm text-neutral-600">{tool.body}</p>
                                    </DownloadLink>
                                );
                            })}
                        </div>
                    </section>

                    <section className="max-w-7xl mx-auto px-4 sm:px-6">
                        <h3 className="font-display text-2xl font-semibold text-center mb-12 md:mb-16">
                            Artisans like you
                        </h3>
                        <div className="grid md:grid-cols-2 gap-6 md:gap-8">
                            {artisanTestimonials.map((t) => (
                                <DownloadLink
                                    key={t.name}
                                    className="bg-white p-8 rounded-xl shadow-sm border border-neutral-100 hover:shadow-md transition-shadow"
                                    ariaLabel={`Download the app — story from ${t.name}`}
                                >
                                    <div className="flex items-center gap-4 mb-6">
                                        <div
                                            className={`w-12 h-12 rounded-full flex items-center justify-center font-bold ${t.bgClass}`}
                                        >
                                            {t.initials}
                                        </div>
                                        <div>
                                            <h5 className="font-bold">{t.name}</h5>
                                            <p className="text-xs text-neutral-500">{t.location}</p>
                                        </div>
                                    </div>
                                    <p className="text-neutral-600 italic leading-relaxed">&ldquo;{t.quote}&rdquo;</p>
                                </DownloadLink>
                            ))}
                        </div>
                    </section>

                    <section className="max-w-7xl mx-auto px-4 sm:px-6 pb-8">
                        <div className="bg-brand rounded-xl p-10 md:p-20 text-center text-white">
                            <h2 className="font-display text-3xl md:text-5xl font-bold mb-6 md:mb-8">
                                Start earning today
                            </h2>
                            <p className="text-brand-light text-lg mb-10 max-w-xl mx-auto opacity-90">
                                Join 15,000+ professionals building sustainable businesses on Ise Owo.
                            </p>
                            <div className="flex flex-col md:flex-row justify-center gap-4">
                                {isMarketingHref(play_store_url) ? (
                                    <a
                                        href={play_store_url}
                                        className="bg-white text-brand px-8 py-4 rounded-full font-bold hover:opacity-90 transition-opacity"
                                    >
                                        Sign Up as Artisan
                                    </a>
                                ) : (
                                    <span className="rounded-full border-2 border-dashed border-white/40 px-8 py-4 font-bold text-white/80">
                                        Google Play coming soon
                                    </span>
                                )}
                                {isMarketingHref(app_store_url) ? (
                                    <a
                                        href={app_store_url}
                                        className="bg-transparent border-2 border-white text-white px-8 py-4 rounded-full font-bold hover:bg-white/10 transition-colors"
                                    >
                                        Download the Pro App
                                    </a>
                                ) : (
                                    <span className="rounded-full border-2 border-dashed border-white/40 px-8 py-4 font-bold text-white/80">
                                        iOS coming soon
                                    </span>
                                )}
                            </div>
                        </div>
                    </section>
                </div>
            )}
        </>
    );
}
