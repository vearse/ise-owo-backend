import { Link } from '@inertiajs/react';

import AuditLogTimeline, { type AuditLogRow } from '@/components/admin/AuditLogTimeline';
import AdminLayout from '@/Layouts/AdminLayout';

type AuditUser = {
    id: number;
    name: string;
    phone: string | null;
    email: string | null;
    user_type: string;
};

export default function Audit({
    user,
    auditLogs,
}: {
    user: AuditUser;
    auditLogs: AuditLogRow[];
}) {
    return (
        <AdminLayout title={`Audit — ${user.name}`}>
            <div className="mx-auto max-w-4xl space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p className="text-[11px] font-semibold uppercase text-neutral-500">User audit log</p>
                        <h1 className="text-2xl font-semibold text-neutral-900">{user.name}</h1>
                        <p className="mt-1 text-sm text-neutral-600">
                            {user.user_type.replace(/_/g, ' ')}
                            {user.phone ? ` · ${user.phone}` : ''}
                            {user.email ? ` · ${user.email}` : ''}
                        </p>
                    </div>
                    <Link
                        href={`/admin/users/${user.id}`}
                        className="text-sm font-semibold text-brand underline-offset-4 hover:underline"
                    >
                        ← Back to user
                    </Link>
                </div>

                <AuditLogTimeline
                    rows={auditLogs}
                    title="Audit log"
                    description="Actions performed by this user and admin events affecting this account."
                    maxHeight="none"
                />
            </div>
        </AdminLayout>
    );
}
