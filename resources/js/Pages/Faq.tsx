import FaqAccordion from '@/components/marketing/FaqAccordion';
import PublicLayout from '@/Layouts/PublicLayout';
import { faqNav, faqSections } from '@/content/faq';
import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';

export default function Faq() {
    const [activeSection, setActiveSection] = useState(faqSections[0].id);

    return (
        <PublicLayout>
            <Head title="FAQ" />
            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-24 bg-white">
                <div className="text-center mb-16">
                    <h1 className="font-display text-4xl font-bold text-neutral-900 mb-4">
                        Frequently Asked Questions
                    </h1>
                    <p className="text-lg text-neutral-600 max-w-2xl mx-auto">
                        Find answers to common questions about using Ise Owo, managing payments, and ensuring
                        safety.
                    </p>
                </div>

                <div className="grid grid-cols-1 md:grid-cols-12 gap-8 md:gap-16">
                    <aside className="md:col-span-3">
                        <div className="sticky top-28 bg-neutral-50 rounded-xl p-6 shadow-sm border border-neutral-100">
                            <ul className="space-y-2">
                                {faqNav.map((item) => (
                                    <li key={item.id}>
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setActiveSection(item.id);
                                                document.getElementById(item.id)?.scrollIntoView({ behavior: 'smooth' });
                                            }}
                                            className={`block w-full text-left px-4 py-3 rounded-lg transition-colors text-sm ${
                                                activeSection === item.id
                                                    ? 'bg-white text-neutral-900 font-bold shadow-sm border border-neutral-200'
                                                    : 'text-neutral-600 hover:bg-white hover:text-neutral-900'
                                            }`}
                                        >
                                            {item.title}
                                        </button>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    </aside>

                    <div className="md:col-span-9 space-y-12">
                        {faqSections.map((section) => (
                            <section key={section.id} id={section.id} className="scroll-mt-32">
                                <h2 className="font-display text-2xl font-semibold text-neutral-900 mb-6">
                                    {section.title}
                                </h2>
                                <FaqAccordion items={section.items} />
                            </section>
                        ))}

                        <p className="text-neutral-600 text-center pt-8">
                            Still have questions?{' '}
                            <Link href="/?contact=1" className="text-brand font-semibold hover:underline">
                                Contact us
                            </Link>
                            {' · '}
                            <Link href="/code-of-conduct" className="text-brand font-semibold hover:underline">
                                Code of Conduct
                            </Link>
                        </p>
                    </div>
                </div>
            </div>
        </PublicLayout>
    );
}
