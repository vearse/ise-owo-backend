import { useEffect, useId, useRef } from 'react';
import { useMarketing } from '@/hooks/useMarketing';
import { useMarketingContact } from '@/components/marketing/MarketingContactContext';
import { Mail, MessageCircle, Phone, X } from 'lucide-react';

function formatPhoneDisplay(phone: string): string {
    const digits = phone.replace(/\D/g, '');
    if (digits.startsWith('234') && digits.length >= 13) {
        return `0${digits.slice(3)}`;
    }
    if (digits.startsWith('0') && digits.length === 11) {
        return digits;
    }
    return phone;
}

export default function ContactInformationModal() {
    const titleId = useId();
    const dialogRef = useRef<HTMLDivElement>(null);
    const { contactOpen, closeContact } = useMarketingContact();
    const { contact_email, contact_phone, contact_whatsapp_url, contact_address } = useMarketing();

    useEffect(() => {
        if (!contactOpen) return;
        const onKey = (e: KeyboardEvent) => {
            if (e.key === 'Escape') closeContact();
        };
        document.addEventListener('keydown', onKey);
        document.body.style.overflow = 'hidden';
        return () => {
            document.removeEventListener('keydown', onKey);
            document.body.style.overflow = '';
        };
    }, [contactOpen, closeContact]);

    if (!contactOpen) return null;

    const telHref = contact_phone.replace(/\s/g, '');
    const displayPhone = formatPhoneDisplay(contact_phone);

    return (
        <div
            className="fixed inset-0 z-[100] flex items-center justify-center p-4 sm:p-6 bg-on-surface/20 backdrop-blur-sm"
            role="presentation"
            onClick={(e) => {
                if (e.target === e.currentTarget) closeContact();
            }}
        >
            <div
                ref={dialogRef}
                role="dialog"
                aria-modal="true"
                aria-labelledby={titleId}
                className="bg-surface w-full max-w-2xl rounded-[12px] shadow-ambient flex flex-col overflow-hidden relative"
            >
                <div className="flex justify-between items-start p-8 pb-6 border-b border-surface-variant/50">
                    <div>
                        <h2 id={titleId} className="font-display text-3xl font-bold text-primary mb-2">
                            Get in Touch
                        </h2>
                        <p className="text-on-surface-variant max-w-md">
                            We are here to help. Reach out to us via any of the channels below.
                        </p>
                    </div>
                    <button
                        type="button"
                        aria-label="Close modal"
                        className="p-2 rounded-full hover:bg-surface-container transition-colors text-on-surface-variant"
                        onClick={closeContact}
                    >
                        <X className="h-6 w-6" />
                    </button>
                </div>

                <div className="p-8 space-y-6 bg-surface-bright">
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div className="flex flex-col items-center text-center p-6 rounded-[12px] bg-surface-container-low border border-surface-container shadow-sm hover:shadow-ambient-hover hover:-translate-y-1 transition-all duration-300">
                            <div className="w-12 h-12 rounded-full bg-primary/10 flex items-center justify-center text-primary mb-4">
                                <Mail className="h-6 w-6" />
                            </div>
                            <h3 className="text-lg font-semibold text-primary mb-1">Email</h3>
                            <a
                                href={`mailto:${contact_email}`}
                                className="text-on-surface-variant hover:text-primary transition-colors"
                            >
                                {contact_email}
                            </a>
                        </div>
                        <div className="flex flex-col items-center text-center p-6 rounded-[12px] bg-surface-container-low border border-surface-container shadow-sm hover:shadow-ambient-hover hover:-translate-y-1 transition-all duration-300">
                            <div className="w-12 h-12 rounded-full bg-primary/10 flex items-center justify-center text-primary mb-4">
                                <MessageCircle className="h-6 w-6" />
                            </div>
                            <h3 className="text-lg font-semibold text-primary mb-1">WhatsApp</h3>
                            <a
                                href={contact_whatsapp_url}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="text-on-surface-variant hover:text-primary transition-colors"
                            >
                                <span className="block">{contact_address.line1}</span>
                                <span className="block font-semibold text-neutral-900 mt-1">
                                    {contact_address.line2 || displayPhone}
                                </span>
                            </a>
                        </div>
                        <div className="flex flex-col items-center text-center p-6 rounded-[12px] bg-surface-container-low border border-surface-container shadow-sm hover:shadow-ambient-hover hover:-translate-y-1 transition-all duration-300">
                            <div className="w-12 h-12 rounded-full bg-primary/10 flex items-center justify-center text-primary mb-4">
                                <Phone className="h-6 w-6" />
                            </div>
                            <h3 className="text-lg font-semibold text-primary mb-1">Phone</h3>
                            <a
                                href={`tel:${telHref}`}
                                className="text-on-surface-variant hover:text-primary transition-colors font-semibold"
                            >
                                {displayPhone}
                            </a>
                        </div>
                    </div>
                </div>

                <div className="bg-surface-container-low p-6 flex justify-end">
                    <button
                        type="button"
                        className="bg-primary text-on-primary font-semibold py-3 px-8 rounded-[12px] hover:bg-brand-dark transition-colors shadow-sm"
                        onClick={closeContact}
                    >
                        Close
                    </button>
                </div>
            </div>
        </div>
    );
}
