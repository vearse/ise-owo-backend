import { useMarketingContact } from '@/components/marketing/MarketingContactContext';
import { useMarketing } from '@/hooks/useMarketing';
import { Link } from '@inertiajs/react';

export default function PublicFooter() {
    const { whatsapp_group_url } = useMarketing();
    const { openContact } = useMarketingContact();

    return (
        <footer className="bg-neutral-900 text-white pt-24 pb-12">
            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-12 pb-16 border-b border-white/10">
                    <div className="space-y-6">
                        <Link href="/" className="inline-block" aria-label="Ise Owo home">
                            <img
                                src="/images/logo.png"
                                alt="Ise Owo"
                                className="h-11 w-auto max-h-12 object-contain brightness-0 invert"
                            />
                        </Link>
                        <p className="text-neutral-400 text-sm leading-relaxed">
                            Skilled hands for your home. Verified artisans across Lagos and beyond.
                        </p>
                    </div>

                    <div>
                        <h4 className="font-bold mb-6 text-brand-light">Contact</h4>
                        <ul className="space-y-4 text-neutral-400 text-sm">
                            <li>
                                <button
                                    type="button"
                                    onClick={openContact}
                                    className="hover:text-white transition-colors text-left font-medium"
                                >
                                    Contact us
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <h4 className="font-bold mb-6 text-brand-light">Legal</h4>
                        <ul className="space-y-4 text-neutral-400 text-sm">
                            <li>
                                <Link href="/privacy-policy" className="hover:text-white transition-colors">
                                    Privacy Policy
                                </Link>
                            </li>
                            <li>
                                <Link href="/terms" className="hover:text-white transition-colors">
                                    Terms &amp; Conditions
                                </Link>
                            </li>
                            <li>
                                <Link href="/code-of-conduct" className="hover:text-white transition-colors">
                                    Code of Conduct
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <h4 className="font-bold mb-6 text-brand-light">Explore</h4>
                        <ul className="space-y-4 text-neutral-400 text-sm">
                            <li>
                                <Link href="/services" className="hover:text-white transition-colors">
                                    For You
                                </Link>
                            </li>
                            <li>
                                <Link href="/services/list" className="hover:text-white transition-colors">
                                    Services directory
                                </Link>
                            </li>
                            <li>
                                <Link href="/about" className="hover:text-white transition-colors">
                                    About &amp; Safety
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <h4 className="font-bold mb-6 text-brand-light">Support</h4>
                        <ul className="space-y-4 text-neutral-400 text-sm">
                            <li>
                                <Link href="/faq" className="hover:text-white transition-colors">
                                    FAQ
                                </Link>
                            </li>
                            <li>
                                <a
                                    href={whatsapp_group_url}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="hover:text-white transition-colors"
                                >
                                    Join WhatsApp group
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <p className="pt-12 text-center text-neutral-500 text-xs">
                    © {new Date().getFullYear()} Ise Owo. All rights reserved.
                </p>
            </div>
        </footer>
    );
}
