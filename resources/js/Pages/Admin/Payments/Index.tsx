import AdminLayout from '@/Layouts/AdminLayout';
import PlaceholderSection from '@/components/admin/PlaceholderSection';

export default function Index() {
    return (
        <AdminLayout title="Payments">
            <PlaceholderSection title="Payment ledger" description="Paystack sync, refunds, and dispute holds appear here for finance roles." />
        </AdminLayout>
    );
}
