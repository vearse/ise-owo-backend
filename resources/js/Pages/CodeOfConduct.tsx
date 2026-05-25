import CommunityGuideTabs from '@/components/marketing/CommunityGuideTabs';
import PublicLayout from '@/Layouts/PublicLayout';
import { artisanFullGuide, customerFullGuide } from '@/content/communityGuide';
import { vettingItems } from '@/content/about';
import { Head, Link } from '@inertiajs/react';
import { BadgeCheck, CheckCircle, Star } from 'lucide-react';

export default function CodeOfConduct() {
    return (
        <PublicLayout>
            <Head title="Code of Conduct" />

            <section className="bg-brand text-white relative overflow-hidden px-4 sm:px-6 py-16 md:py-24 mb-12 rounded-b-[32px] md:rounded-b-[48px]">
                <div
                    className="absolute inset-0 bg-cover bg-center mix-blend-overlay opacity-20"
                    style={{
                        backgroundImage:
                            "url('https://images.unsplash.com/photo-1574360773950-681b9dbdf564?auto=format&fit=crop&q=80')",
                    }}
                    aria-hidden
                />
                <div className="max-w-7xl mx-auto relative z-10 text-center">
                    <h1 className="font-display text-4xl md:text-5xl font-extrabold mb-6">Code of Conduct</h1>
                    <p className="text-lg max-w-2xl mx-auto text-brand-light leading-relaxed">
                        The complete community guidelines from the Ise Owo app — for customers and artisans. Switch tabs
                        below to read your standards.
                    </p>
                </div>
            </section>

            <section className="max-w-7xl mx-auto px-4 sm:px-6 mb-12 text-center">
                <h2 className="font-display text-3xl font-bold text-neutral-900 mb-4">
                    Safety is not a feature. It is the foundation.
                </h2>
                <p className="text-lg text-neutral-600 max-w-3xl mx-auto leading-relaxed">
                    Every interaction on Ise Owo is underpinned by verification, these guidelines, and support when
                    something goes wrong — including our in-app SOS feature during active jobs.
                </p>
            </section>

            <section className="max-w-7xl mx-auto px-4 sm:px-6 mb-16">
                <div className="bg-brand rounded-xl p-8 md:p-12 text-white shadow-ambient">
                    <h2 className="font-display text-3xl font-bold mb-8">Comprehensive Artisan Vetting</h2>
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                        {vettingItems.map((item, i) => {
                            const Icon = [BadgeCheck, CheckCircle, Star][i] ?? BadgeCheck;
                            return (
                                <div key={item.title} className="bg-white/10 p-6 rounded-lg border border-white/20">
                                    <Icon className="h-8 w-8 text-brand-light mb-4" />
                                    <h3 className="text-xl font-semibold mb-2">{item.title}</h3>
                                    <p className="text-brand-light text-sm leading-relaxed">{item.body}</p>
                                </div>
                            );
                        })}
                    </div>
                </div>
            </section>

            <section className="max-w-4xl mx-auto px-4 sm:px-6 pb-20">
                <h2 className="font-display text-3xl font-bold text-neutral-900 mb-4 text-center">
                    Community guidelines
                </h2>
                <p className="text-neutral-600 text-center mb-10 max-w-2xl mx-auto leading-relaxed">
                    Sourced from the Ise Owo mobile app guide. Use the pill switcher to view customer or artisan
                    expectations.
                </p>
                <div className="bg-white p-6 sm:p-10 rounded-xl shadow-ambient border border-neutral-200">
                    <CommunityGuideTabs customerGroups={customerFullGuide} artisanGroups={artisanFullGuide} />
                </div>
                <p className="mt-10 text-center text-neutral-600 text-sm">
                    Questions or reports?{' '}
                    <Link href="/?contact=1" className="text-brand font-semibold hover:underline">
                        Contact support
                    </Link>
                    {' · '}
                    <Link href="/about" className="text-brand font-semibold hover:underline">
                        About &amp; Safety
                    </Link>
                </p>
            </section>
        </PublicLayout>
    );
}
