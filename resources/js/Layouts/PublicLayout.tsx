import ContactInformationModal from '@/components/marketing/ContactInformationModal';
import PostHogPublicTracker from '@/components/analytics/PostHogPublicTracker';
import { MarketingContactProvider } from '@/components/marketing/MarketingContactContext';
import PublicFooter from '@/components/marketing/PublicFooter';
import PublicHeader from '@/components/marketing/PublicHeader';
import WhatsAppFloatingBar from '@/components/marketing/WhatsAppFloatingBar';
import { PropsWithChildren } from 'react';

type Props = PropsWithChildren;

export default function PublicLayout({ children }: Props) {
    return (
        <MarketingContactProvider>
            <PostHogPublicTracker />
            <div className="flex min-h-screen flex-col bg-white">
                <a
                    href="#main"
                    className="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-[110] focus:rounded-md focus:bg-brand-dark focus:px-3 focus:py-2 focus:text-white"
                >
                    Skip to content
                </a>
                <PublicHeader />
                <main id="main" className="flex-1 pb-24">
                    {children}
                </main>
                <PublicFooter />
                <ContactInformationModal />
                <WhatsAppFloatingBar />
            </div>
        </MarketingContactProvider>
    );
}
