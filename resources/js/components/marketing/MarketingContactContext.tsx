import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';

type MarketingContactContextValue = {
    contactOpen: boolean;
    openContact: () => void;
    closeContact: () => void;
};

const MarketingContactContext = createContext<MarketingContactContextValue | null>(null);

export function MarketingContactProvider({ children }: { children: ReactNode }) {
    const [contactOpen, setContactOpen] = useState(false);

    const openContact = useCallback(() => setContactOpen(true), []);
    const closeContact = useCallback(() => setContactOpen(false), []);

    useEffect(() => {
        const params = new URLSearchParams(window.location.search);
        if (params.get('contact') === '1') {
            setContactOpen(true);
        }
    }, []);

    const value = useMemo(
        () => ({ contactOpen, openContact, closeContact }),
        [contactOpen, openContact, closeContact],
    );

    return (
        <MarketingContactContext.Provider value={value}>{children}</MarketingContactContext.Provider>
    );
}

export function useMarketingContact() {
    const ctx = useContext(MarketingContactContext);
    if (!ctx) {
        throw new Error('useMarketingContact must be used within MarketingContactProvider');
    }
    return ctx;
}
