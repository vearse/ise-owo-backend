import type { ReactNode } from 'react';

import { useMarketing } from '@/hooks/useMarketing';
import { isMarketingHref } from '@/lib/marketingLinks';
import { Smartphone } from 'lucide-react';

type Variant = 'dark' | 'light' | 'outline-green';

type Props = {
    variant?: Variant;
    className?: string;
    size?: 'md' | 'lg';
};

function storeButtonShell(className: string, children: ReactNode) {
    return (
        <div className={className} aria-disabled="true">
            {children}
        </div>
    );
}

export default function AppStoreButtons({ variant = 'dark', className = '', size = 'md' }: Props) {
    const { app_store_url, play_store_url } = useMarketing();
    const pad = size === 'lg' ? 'px-10 py-5' : 'px-8 py-4';
    const text = size === 'lg' ? 'text-lg' : 'text-base';
    const hasIos = isMarketingHref(app_store_url);
    const hasAndroid = isMarketingHref(play_store_url);

    const storeClass =
        variant === 'dark'
            ? `flex items-center justify-center gap-3 bg-neutral-900 text-white rounded-xl hover:scale-[1.02] transition-transform ${pad}`
            : variant === 'light'
              ? `flex items-center justify-center gap-3 bg-white text-neutral-900 rounded-xl hover:scale-105 transition-transform ${pad}`
              : `flex items-center justify-center gap-3 border-2 border-brand text-brand rounded-xl hover:bg-brand-light transition-colors ${pad}`;

    const playClass =
        variant === 'dark'
            ? storeClass
            : variant === 'light'
              ? `flex items-center justify-center gap-3 border-2 border-white/30 text-white rounded-xl hover:bg-white/10 transition-all ${pad}`
              : storeClass;

    const comingSoonClass =
        variant === 'light'
            ? `flex items-center justify-center gap-3 rounded-xl border-2 border-white/30 text-white/80 ${pad} cursor-default`
            : variant === 'outline-green'
              ? `flex items-center justify-center gap-3 rounded-xl border-2 border-dashed border-brand/40 text-brand/70 ${pad} cursor-default`
              : `flex items-center justify-center gap-3 rounded-xl border-2 border-dashed border-neutral-300 text-neutral-500 ${pad} cursor-default`;

    return (
        <div className={`flex flex-col sm:flex-row gap-4 ${className}`}>
            {hasIos ? (
                <a href={app_store_url} className={storeClass}>
                    <Smartphone className="h-6 w-6 shrink-0" aria-hidden />
                    <div className="text-left">
                        <p className="text-[10px] uppercase font-bold opacity-70 leading-none">Download on the</p>
                        <p className={`${text} font-bold leading-none`}>App Store</p>
                    </div>
                </a>
            ) : (
                storeButtonShell(
                    comingSoonClass,
                    <>
                        <Smartphone className="h-6 w-6 shrink-0 opacity-60" aria-hidden />
                        <div className="text-left">
                            <p className="text-[10px] uppercase font-bold opacity-70 leading-none">App Store</p>
                            <p className={`${text} font-bold leading-none`}>Coming soon</p>
                        </div>
                    </>,
                )
            )}
            {hasAndroid ? (
                <a href={play_store_url} className={playClass}>
                    <svg className="h-6 w-6 shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden>
                        <path d="M3 20.5V3.5C3 2.91 3.34 2.39 3.84 2.15L13.69 12L3.84 21.85C3.34 21.61 3 21.09 3 20.5ZM14.4 12.71L18.71 15.22L15.39 18.54L14.4 12.71ZM20.15 12.85C20.48 12.66 20.68 12.34 20.68 12C20.68 11.66 20.48 11.34 20.15 11.15L16.1 8.78L15.11 11.29L14.12 12L15.11 12.71L16.1 15.22L20.15 12.85ZM14.4 11.29L15.39 5.46L18.71 8.78L14.4 11.29Z" />
                    </svg>
                    <div className="text-left">
                        <p className="text-[10px] uppercase font-bold opacity-70 leading-none">Get it on</p>
                        <p className={`${text} font-bold leading-none`}>Google Play</p>
                    </div>
                </a>
            ) : (
                storeButtonShell(
                    comingSoonClass,
                    <>
                        <svg className="h-6 w-6 shrink-0 opacity-60" fill="currentColor" viewBox="0 0 24 24" aria-hidden>
                            <path d="M3 20.5V3.5C3 2.91 3.34 2.39 3.84 2.15L13.69 12L3.84 21.85C3.34 21.61 3 21.09 3 20.5ZM14.4 12.71L18.71 15.22L15.39 18.54L14.4 12.71ZM20.15 12.85C20.48 12.66 20.68 12.34 20.68 12C20.68 11.66 20.48 11.34 20.15 11.15L16.1 8.78L15.11 11.29L14.12 12L15.11 12.71L16.1 15.22L20.15 12.85ZM14.4 11.29L15.39 5.46L18.71 8.78L14.4 11.29Z" />
                        </svg>
                        <div className="text-left">
                            <p className="text-[10px] uppercase font-bold opacity-70 leading-none">Google Play</p>
                            <p className={`${text} font-bold leading-none`}>Coming soon</p>
                        </div>
                    </>,
                )
            )}
        </div>
    );
}
