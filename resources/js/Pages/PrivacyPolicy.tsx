import LegalDocument from '@/components/marketing/LegalDocument';
import PublicLayout from '@/Layouts/PublicLayout';
import { privacyPolicySections } from '@/content/legal';
import { Head } from '@inertiajs/react';

export default function PrivacyPolicy() {
    return (
        <PublicLayout>
            <Head title="Privacy Policy" />
            <div className="bg-white">
                <LegalDocument
                    title="Privacy Policy"
                    intro="How Ise Owo collects, uses, and protects your personal information when you use our platform."
                    sections={privacyPolicySections}
                />
            </div>
        </PublicLayout>
    );
}
