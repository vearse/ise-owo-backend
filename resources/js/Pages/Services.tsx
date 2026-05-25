import ServicesLanding from '@/components/marketing/ServicesLanding';
import PublicLayout from '@/Layouts/PublicLayout';
import { Head } from '@inertiajs/react';

export default function Services() {
    return (
        <PublicLayout>
            <Head title="Services" />
            <ServicesLanding />
        </PublicLayout>
    );
}
