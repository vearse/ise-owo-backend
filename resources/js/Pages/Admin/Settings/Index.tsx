import AdminLayout from '@/Layouts/AdminLayout';
import PlaceholderSection from '@/components/admin/PlaceholderSection';

export default function Index() {
    return (
        <AdminLayout title="Platform settings">
            <PlaceholderSection title="Global knobs" description="Fees, SLA windows, banners, WhatsApp notices, etc." />
        </AdminLayout>
    );
}
