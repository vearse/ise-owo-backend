import { publicNavLinks } from '@/components/marketing/navLinks';
import { useDownloadHref } from '@/hooks/useDownloadHref';
import { Link, usePage } from '@inertiajs/react';
import { Menu, X } from 'lucide-react';
import { useState } from 'react';

function PhoneDownloadGlyph({ className = 'h-4 w-4' }: { className?: string }) {
    return (
        <svg viewBox="0 0 24 24" className={className} fill="none" aria-hidden>
            <rect x="7" y="2.5" width="10" height="19" rx="2.5" stroke="currentColor" strokeWidth="1.75" />
            <path
                d="M12 8.25v6.5m0 0-2.25-2.25M12 14.75l2.25-2.25"
                stroke="currentColor"
                strokeWidth="1.75"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
            <circle cx="12" cy="18.75" r="0.9" fill="currentColor" />
        </svg>
    );
}

export default function PublicHeader() {
    const appHref = useDownloadHref();
    const { url } = usePage();
    const path = url.split('?')[0].split('#')[0] || '/';
    const [mobileOpen, setMobileOpen] = useState(false);
    const downloadLabel = appHref ? 'Download Now' : 'App coming soon';

    const isActive = (item: (typeof publicNavLinks)[number]) =>
        item.match ? item.match(path) : path === item.href.split('#')[0];

    return (
        <header className="sticky top-0 z-50 bg-white/90 backdrop-blur-md border-b border-neutral-200/80">
            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between gap-4">
                <div className="flex items-center gap-8 lg:gap-12 min-w-0">
                    <Link href="/" className="flex items-center shrink-0" aria-label="Ise Owo home">
                        <img
                            src="/images/logo.png"
                            alt="Ise Owo"
                            className="h-11 w-auto max-h-12 object-contain object-left"
                        />
                    </Link>
                    <nav className="hidden md:flex items-center gap-8 text-sm font-medium">
                        {publicNavLinks.map((item) => (
                            <Link
                                key={item.href}
                                href={item.href}
                                className={`transition-colors pb-0.5 ${
                                    isActive(item)
                                        ? 'text-brand font-bold border-b-2 border-brand'
                                        : 'text-neutral-600 hover:text-brand'
                                }`}
                            >
                                {item.label}
                            </Link>
                        ))}
                    </nav>
                </div>

                <div className="flex items-center gap-3">
                    {appHref ? (
                        <>
                            <a
                                href={appHref}
                                className="hidden md:inline-flex bg-brand text-white px-6 py-2.5 rounded-full font-semibold text-sm hover:opacity-90 transition-all shrink-0"
                                rel="noopener noreferrer"
                            >
                                {downloadLabel}
                            </a>
                            <a
                                href={appHref}
                                className="md:hidden inline-flex items-center gap-2 rounded-full bg-brand pl-1.5 pr-3.5 py-1.5 text-white shadow-md shadow-brand/25 ring-1 ring-brand/20 transition hover:opacity-95 active:scale-[0.98]"
                                aria-label={downloadLabel}
                                rel="noopener noreferrer"
                            >
                                <span className="flex h-8 w-8 items-center justify-center rounded-full bg-white text-brand shadow-sm">
                                    <PhoneDownloadGlyph className="h-4 w-4" />
                                </span>
                                <span className="text-xs font-bold tracking-wide">Get app</span>
                            </a>
                        </>
                    ) : (
                        <span className="hidden md:inline-flex rounded-full border border-dashed border-neutral-300 px-5 py-2 text-sm font-semibold text-neutral-500">
                            App coming soon
                        </span>
                    )}
                    <button
                        type="button"
                        className="md:hidden p-2 rounded-lg text-neutral-700 hover:bg-neutral-100"
                        aria-label={mobileOpen ? 'Close menu' : 'Open menu'}
                        aria-expanded={mobileOpen}
                        onClick={() => setMobileOpen((o) => !o)}
                    >
                        {mobileOpen ? <X className="h-6 w-6" /> : <Menu className="h-6 w-6" />}
                    </button>
                </div>
            </div>

            {mobileOpen ? (
                <nav className="md:hidden border-t border-neutral-200 bg-white px-4 py-4 flex flex-col gap-3">
                    {publicNavLinks.map((item) => (
                        <Link
                            key={item.href}
                            href={item.href}
                            className={`text-sm font-semibold py-2 ${isActive(item) ? 'text-brand' : 'text-neutral-700'}`}
                            onClick={() => setMobileOpen(false)}
                        >
                            {item.label}
                        </Link>
                    ))}
                    {appHref ? (
                        <a
                            href={appHref}
                            className="mt-1 inline-flex items-center justify-center gap-2 rounded-full bg-brand px-4 py-3 text-sm font-bold text-white"
                            rel="noopener noreferrer"
                            onClick={() => setMobileOpen(false)}
                        >
                            <PhoneDownloadGlyph className="h-4 w-4" />
                            Download Now
                        </a>
                    ) : null}
                </nav>
            ) : null}
        </header>
    );
}
