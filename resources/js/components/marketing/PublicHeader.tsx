import { publicNavLinks } from '@/components/marketing/navLinks';
import { useMarketing } from '@/hooks/useMarketing';
import { isMarketingHref, primaryDownloadHref } from '@/lib/marketingLinks';
import { Link, usePage } from '@inertiajs/react';
import { Menu, X, Download } from 'lucide-react';
import { useState } from 'react';

export default function PublicHeader() {
    const { app_store_url, play_store_url } = useMarketing();
    const { url } = usePage();
    const path = url.split('?')[0].split('#')[0] || '/';
    const [mobileOpen, setMobileOpen] = useState(false);
    const appHref = primaryDownloadHref({ app_store_url, play_store_url });
    const downloadLabel = isMarketingHref(play_store_url)
        ? 'Download App'
        : isMarketingHref(app_store_url)
          ? 'Download App'
          : 'App coming soon';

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
                            >
                                {downloadLabel}
                            </a>
                            <a
                                href={appHref}
                                className="md:hidden p-2 rounded-lg text-brand hover:bg-brand/10 transition-colors"
                                aria-label={downloadLabel}
                            >
                                <Download className="h-6 w-6" />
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
                </nav>
            ) : null}
        </header>
    );
}
