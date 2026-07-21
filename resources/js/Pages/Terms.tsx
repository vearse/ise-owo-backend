import LegalDocument from '@/components/marketing/LegalDocument';
import PublicLayout from '@/Layouts/PublicLayout';
import { legalMeta, termsFooter, termsIntro, termsSections } from '@/content/legal';
import { Head } from '@inertiajs/react';

export default function Terms() {
    return (
        <PublicLayout>
            <Head title="Terms & Conditions" />
            <div className="bg-white">
                <LegalDocument
                    title="Terms & Conditions"
                    intro={termsIntro}
                    meta={[
                        `Effective date: ${legalMeta.effectiveDate}`,
                        `${legalMeta.companyName} | ${legalMeta.registrationNo}`,
                        legalMeta.incorporationLine,
                    ]}
                    sections={termsSections}
                    lastUpdated={legalMeta.effectiveDate}
                    footer={termsFooter}
                />
            </div>
        </PublicLayout>
    );
}
