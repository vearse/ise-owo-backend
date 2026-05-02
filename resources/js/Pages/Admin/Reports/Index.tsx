import AdminLayout from '@/Layouts/AdminLayout';
import PlaceholderSection from '@/components/admin/PlaceholderSection';

export default function Index() {
    return (
        <AdminLayout title="Reports">
            <PlaceholderSection title="Exports & BI" description="Operational and financial exports connect here (CSV, scheduled digests)." />
        </AdminLayout>
    );
}
