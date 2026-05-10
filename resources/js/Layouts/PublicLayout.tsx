import { Link } from '@inertiajs/react';
import { PropsWithChildren } from 'react';

type Props = PropsWithChildren<{
    title?: string;
}>;

export default function PublicLayout({ children, title }: Props) {
    return (
        <div className="flex min-h-screen flex-col">
            <a
                href="#main"
                className="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-brand-dark focus:px-3 focus:py-2 focus:text-white"
            >
                Skip to content
            </a>
            {/* was border-stone-200 */}
            <header className="sticky top-0 z-40 border-b border-neutral-200/80 bg-white/90 backdrop-blur-md">
                <div className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
                    <Link href="/" className="flex items-center gap-2">
                        <img
                            src="/images/logo.png"
                            alt="Ise Owo Logo"
                            className="h-12 w-auto max-h-14 object-contain object-left sm:h-14"
                        />
                        {/* was text-stone-900 */}

                        {/* <span className="text-lg font-semibold tracking-tight text-neutral-900">
                            Ise Owo
                        </span> */}
                    </Link>
                    <nav className="hidden items-center gap-8 text-sm font-medium text-neutral-700 md:flex">
                        <Link
                            href="/"
                            className="transition hover:text-brand-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 rounded"
                        >
                            Home
                        </Link>
                        <Link
                            href="/who-we-are"
                            className="transition hover:text-brand-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 rounded"
                        >
                            Who we are
                        </Link>
                    </nav>
                    <div className="flex items-center gap-3">
                        <a
                            href="tel:+2348000000000"
                            className="hidden text-sm font-medium text-neutral-700 sm:inline"
                        >
                            +234 800 000 0000
                        </a>
                        <a
                            href="#"
                            className="inline-flex items-center justify-center rounded-full bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2"
                        >
                            Get the app
                        </a>
                    </div>
                </div>
            </header>

            <main id="main" className="flex-1">
                {children}
            </main>

            {/* was bg-stone-900 text-stone-300 border-stone-200 */}
            <footer className="border-t border-neutral-200 bg-neutral-900 text-neutral-200">
                <div className="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
                    <div className="grid gap-10 md:grid-cols-3">
                        <div>
                            <p className="text-sm font-semibold uppercase tracking-wider text-brand-light">
                                Ise Owo
                            </p>
                            <p className="mt-2 text-sm leading-relaxed">
                                Skilled hands for your home. Verified artisans across Lagos and beyond.
                            </p>
                        </div>
                        <div>
                            <p className="text-sm font-semibold text-white">Contact</p>
                            <ul className="mt-3 space-y-2 text-sm">
                                <li>
                                    <a href="mailto:hello@iseowo.ng" className="hover:text-white">
                                        hello@iseowo.ng
                                    </a>
                                </li>
                                <li>Lagos · Nigeria</li>
                            </ul>
                        </div>
                        <div>
                            <p className="text-sm font-semibold text-white">Legal</p>
                            <ul className="mt-3 space-y-2 text-sm">
                                <li>
                                    <a href="#" className="hover:text-white">
                                        Privacy policy
                                    </a>
                                </li>
                                <li>
                                    <a href="#" className="hover:text-white">
                                        Terms & conditions
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                    {/* was border-stone-700 text-stone-500 */}
                    <p className="mt-10 border-t border-neutral-700 pt-8 text-center text-xs text-neutral-700/70">
                        © {new Date().getFullYear()} Ise Owo. All rights reserved.
                    </p>
                </div>
            </footer>
        </div>
    );
}
