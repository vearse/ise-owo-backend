import LegalDocument from '@/components/marketing/LegalDocument';
import PublicLayout from '@/Layouts/PublicLayout';
import {
    legalMeta,
    privacyPolicyFooter,
    privacyPolicyIntro,
    privacyPolicySections,
} from '@/content/legal';
import { Head } from '@inertiajs/react';

export default function PrivacyPolicy() {
    return (
        <PublicLayout>
            <Head title="Privacy Policy" />
            <div className="bg-white">
                <LegalDocument
                    title="Privacy Policy"
                    intro={privacyPolicyIntro}
                    meta={[
                        `Effective date: ${legalMeta.effectiveDate}`,
                        `${legalMeta.companyName} | ${legalMeta.registrationNo}`,
                        legalMeta.incorporationLine,
                    ]}
                    sections={privacyPolicySections}
                    lastUpdated={legalMeta.effectiveDate}
                    footer={privacyPolicyFooter}
                />
            </div>
        </PublicLayout>
    );
}
