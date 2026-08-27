import { useMarketingContact } from '@/components/marketing/MarketingContactContext';
import { useMarketing } from '@/hooks/useMarketing';
import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

const SOCIAL_LINKS = [
    {
        label: 'Facebook',
        href: 'https://web.facebook.com/profile.php?id=61590699652299',
        icon: (
            <svg viewBox="0 0 24 24" className="h-5 w-5" fill="currentColor" aria-hidden>
                <path d="M22 12.07C22 6.48 17.52 2 11.93 2S1.86 6.48 1.86 12.07c0 5.02 3.66 9.18 8.44 9.93v-7.03H7.9v-2.9h2.4V9.86c0-2.37 1.41-3.68 3.57-3.68 1.03 0 2.12.18 2.12.18v2.33h-1.2c-1.18 0-1.55.73-1.55 1.48v1.78h2.64l-.42 2.9h-2.22V22c4.78-.75 8.44-4.91 8.44-9.93z" />
            </svg>
        ),
    },
    {
        label: 'Instagram',
        href: 'https://www.instagram.com/iseowoapp',
        icon: (
            <svg viewBox="0 0 24 24" className="h-5 w-5" fill="currentColor" aria-hidden>
                <path d="M7.75 2h8.5A5.75 5.75 0 0 1 22 7.75v8.5A5.75 5.75 0 0 1 16.25 22h-8.5A5.75 5.75 0 0 1 2 16.25v-8.5A5.75 5.75 0 0 1 7.75 2zm0 1.5A4.25 4.25 0 0 0 3.5 7.75v8.5A4.25 4.25 0 0 0 7.75 20.5h8.5a4.25 4.25 0 0 0 4.25-4.25v-8.5A4.25 4.25 0 0 0 16.25 3.5h-8.5zm8.75 1.75a1.13 1.13 0 1 1 0 2.25 1.13 1.13 0 0 1 0-2.25zM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 1.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7z" />
            </svg>
        ),
    },
    {
        label: 'TikTok',
        href: 'https://www.tiktok.com/@iseowoapp',
        icon: (
            <svg viewBox="0 0 24 24" className="h-5 w-5" fill="currentColor" aria-hidden>
                <path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-2.88 2.5 2.89 2.89 0 0 1-2.89-2.89 2.89 2.89 0 0 1 2.89-2.89c.28 0 .54.04.79.1v-3.5a6.37 6.37 0 0 0-.79-.05A6.34 6.34 0 0 0 3.16 15.3a6.34 6.34 0 0 0 6.34 6.34 6.34 6.34 0 0 0 6.34-6.34V8.68a8.2 8.2 0 0 0 4.76 1.52V6.75a4.85 4.85 0 0 1-1.01-.06z" />
            </svg>
        ),
    },
    {
        label: 'X',
        href: 'https://x.com/iseowoapp',
        icon: (
            <svg viewBox="0 0 24 24" className="h-5 w-5" fill="currentColor" aria-hidden>
                <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-4.714-6.231-5.401 6.231H2.744l7.727-8.835L1.254 2.25H8.08l4.253 5.622L18.244 2.25zm-1.161 17.52h1.833L7.084 4.126H5.117L17.083 19.77z" />
            </svg>
        ),
    },
] as const satisfies ReadonlyArray<{ label: string; href: string; icon: ReactNode }>;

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
                        <div>
                            <p className="mb-3 text-xs font-semibold uppercase tracking-wide text-brand-light">Follow us</p>
                            <ul className="flex flex-wrap items-center gap-3">
                                {SOCIAL_LINKS.map((social) => (
                                    <li key={social.label}>
                                        <a
                                            href={social.href}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            aria-label={`${social.label} (@iseowoapp)`}
                                            title={`@iseowoapp on ${social.label}`}
                                            className="inline-flex h-10 w-10 items-center justify-center rounded-full border border-white/15 text-neutral-300 transition-colors hover:border-white/40 hover:bg-white/5 hover:text-white"
                                        >
                                            {social.icon}
                                        </a>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    </div>

                    <div className=""></div>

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
                                <button
                                    type="button"
                                    onClick={openContact}
                                    className="hover:text-white transition-colors text-left font-medium"
                                >
                                    Contact us
                                </button>
                            </li>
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
