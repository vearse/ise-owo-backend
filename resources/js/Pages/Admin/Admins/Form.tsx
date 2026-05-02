import AdminLayout from '@/Layouts/AdminLayout';
import PlaceholderSection from '@/components/admin/PlaceholderSection';

export default function Form() {
    return (
        <AdminLayout title="Administrator form">
            <PlaceholderSection title="Create admin" description="Invitation email + role assignment tooling ships after auth hardening." />
        </AdminLayout>
    );
}
