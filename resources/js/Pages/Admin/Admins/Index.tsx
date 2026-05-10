import { Link, router, usePage } from '@inertiajs/react';

import AdminLayout from '@/Layouts/AdminLayout';
import StatusBadge from '@/components/admin/StatusBadge';

type LaravelPaginator<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type RoleOpt = { value: string; label: string };

type Row = {
    id: number;
    name: string;
    email: string;
    is_active: boolean;
    role: string | null;
    role_label: string;
};

type AuthAdmin = { id: number };

export default function Index({
    adminsPaginator,
    assignableRoles,
}: {
    adminsPaginator: LaravelPaginator<Row>;
    assignableRoles: RoleOpt[];
}) {
    const authAdmin = usePage<{ auth: { admin: AuthAdmin | null } }>().props.auth.admin;

    const deactivate = (row: Row) => {
        if (authAdmin && row.id === authAdmin.id) {
            return;
        }
        if (!window.confirm(`Deactivate ${row.name}? They will no longer be able to sign in.`)) {
            return;
        }
        router.patch(`/admin/admins/${row.id}/suspend`, {}, { preserveScroll: true });
    };

    return (
        <AdminLayout title="Administrator accounts">
            <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
                <p className="max-w-xl text-sm text-neutral-600">
                    Create panel accounts and assign RBAC roles. Only super admins can access this page;{' '}
                    <strong>super admin</strong> cannot be assigned here.
                </p>
                <Link
                    href="/admin/admins/create"
                    prefetch
                    className="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white shadow-sm hover:opacity-95"
                >
                    New administrator
                </Link>
            </div>

            <p className="mb-4 text-xs text-neutral-500">
                Assignable roles in this UI: {assignableRoles.map((r) => r.label).join(' · ')}.
            </p>

            <div className="overflow-auto rounded-xl border border-neutral-200 bg-white shadow-sm">
                <table className="min-w-full divide-y text-sm">
                    <thead className="bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-600">
                        <tr>
                            <th className="px-4 py-3">Name</th>
                            <th className="px-4 py-3">Email</th>
                            <th className="px-4 py-3">Role</th>
                            <th className="px-4 py-3">Status</th>
                            <th className="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-neutral-100">
                        {adminsPaginator.data.map((row) => (
                            <tr key={row.id} className="hover:bg-neutral-50">
                                <td className="px-4 py-3 font-medium text-neutral-900">{row.name}</td>
                                <td className="px-4 py-3 text-neutral-700">{row.email}</td>
                                <td className="px-4 py-3">
                                    <span className="rounded-full bg-neutral-100 px-2 py-0.5 text-xs font-semibold capitalize text-neutral-800">
                                        {row.role_label}
                                    </span>
                                </td>
                                <td className="px-4 py-3">
                                    {row.is_active ? (
                                        <StatusBadge raw="active" labelOverride="Active" />
                                    ) : (
                                        <StatusBadge raw="suspended" labelOverride="Inactive" />
                                    )}
                                </td>
                                <td className="px-4 py-3 text-right">
                                    <div className="flex justify-end gap-2">
                                        <Link
                                            href={`/admin/admins/${row.id}/edit`}
                                            prefetch
                                            className="text-sm font-semibold text-brand hover:underline"
                                        >
                                            Edit
                                        </Link>
                                        {row.is_active && (!authAdmin || row.id !== authAdmin.id) ? (
                                            <button
                                                type="button"
                                                className="text-sm font-semibold text-rose-700 hover:underline"
                                                onClick={() => deactivate(row)}
                                            >
                                                Deactivate
                                            </button>
                                        ) : null}
                                    </div>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            <div className="mt-6 flex flex-wrap items-center justify-between gap-3 text-sm text-neutral-600">
                <span>
                    Page {adminsPaginator.current_page} of {adminsPaginator.last_page} · {adminsPaginator.total} total
                </span>
                <div className="flex gap-2">
                    {adminsPaginator.prev_page_url ? (
                        <Link href={adminsPaginator.prev_page_url} preserveScroll className="font-semibold text-brand hover:underline">
                            Previous
                        </Link>
                    ) : null}
                    {adminsPaginator.next_page_url ? (
                        <Link href={adminsPaginator.next_page_url} preserveScroll className="font-semibold text-brand hover:underline">
                            Next
                        </Link>
                    ) : null}
                </div>
            </div>
        </AdminLayout>
    );
}
