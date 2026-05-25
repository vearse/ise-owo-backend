import LegalDocument from '@/components/marketing/LegalDocument';
import PublicLayout from '@/Layouts/PublicLayout';
import { termsSections } from '@/content/legal';
import { Head } from '@inertiajs/react';

export default function Terms() {
    return (
        <PublicLayout>
            <Head title="Terms & Conditions" />
            <div className="bg-white">
                <LegalDocument
                    title="Terms & Conditions"
                    intro="Rules for using the Ise Owo website and mobile applications as a customer or artisan."
                    sections={termsSections}
                />
            </div>
        </PublicLayout>
    );
}
