import AdminLayout from '@/Layouts/AdminLayout';
import PlaceholderSection from '@/components/admin/PlaceholderSection';

export default function Payouts() {
    return (
        <AdminLayout title="Payouts">
            <PlaceholderSection title="Artisan payouts" description="Batch settlement + manual mark-as-sent controls live in this surface." />
        </AdminLayout>
    );
}
