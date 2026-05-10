import AdminLayout from '@/Layouts/AdminLayout';
import PlaceholderSection from '@/components/admin/PlaceholderSection';

export default function Index() {
    return (
        <AdminLayout title="Administrator accounts">
            <PlaceholderSection title="Super-admin roster" description="Create, suspend, and rotate privileged accounts from this lane." />
        </AdminLayout>
    );
}
