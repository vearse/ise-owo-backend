import { Link, useForm, usePage } from '@inertiajs/react';
import { FormEvent } from 'react';

import AdminLayout from '@/Layouts/AdminLayout';

type RoleOpt = { value: string; label: string };

type EditAdmin = {
    id: number;
    name: string;
    email: string;
    is_active: boolean;
    role: string | null;
    role_label: string;
    is_super_admin: boolean;
};

type AuthAdmin = { id: number };

export default function Form({
    mode,
    assignableRoles,
    admin,
}: {
    mode: 'create' | 'edit';
    assignableRoles: RoleOpt[];
    admin: EditAdmin | null;
}) {
    const authAdmin = usePage<{ auth: { admin: AuthAdmin | null } }>().props.auth.admin;

    const defaultRole =
        mode === 'edit' && admin && !admin.is_super_admin && admin.role && assignableRoles.some((r) => r.value === admin.role)
            ? admin.role
            : assignableRoles[0]?.value ?? 'operations_admin';

    const form = useForm({
        name: admin?.name ?? '',
        email: admin?.email ?? '',
        password: '',
        password_confirmation: '',
        role: defaultRole,
        is_active: admin?.is_active ?? true,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (mode === 'create') {
            form.post('/admin/admins');
            return;
        }
        if (!admin) {
            return;
        }
        form.put(`/admin/admins/${admin.id}`);
    };

    const title = mode === 'create' ? 'New administrator' : `Edit · ${admin?.name ?? ''}`;
    const isSelf = !!(authAdmin && admin && authAdmin.id === admin.id);

    return (
        <AdminLayout title={title}>
            <div className="mx-auto max-w-xl space-y-8">
                <Link href="/admin/admins" prefetch className="text-sm font-semibold text-brand hover:underline">
                    ← Back to roster
                </Link>

                <form onSubmit={submit} className="space-y-5 rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                    <div>
                        <label className="block text-xs font-semibold uppercase tracking-wide text-neutral-600" htmlFor="name">
                            Name
                        </label>
                        <input
                            id="name"
                            className="mt-1 w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            value={form.data.name}
                            onChange={(e) => form.setData('name', e.target.value)}
                            required
                        />
                        {form.errors.name ? <p className="mt-1 text-xs text-rose-700">{form.errors.name}</p> : null}
                    </div>

                    <div>
                        <label className="block text-xs font-semibold uppercase tracking-wide text-neutral-600" htmlFor="email">
                            Email
                        </label>
                        <input
                            id="email"
                            type="email"
                            className="mt-1 w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            value={form.data.email}
                            onChange={(e) => form.setData('email', e.target.value)}
                            placeholder="name@iseowoapp.com"
                            required
                        />
                        <p className="mt-1 text-xs text-neutral-500">Must use an @iseowoapp.com address.</p>
                        {form.errors.email ? <p className="mt-1 text-xs text-rose-700">{form.errors.email}</p> : null}
                    </div>

                    <div>
                        <label className="block text-xs font-semibold uppercase tracking-wide text-neutral-600" htmlFor="password">
                            Password {mode === 'edit' ? '(leave blank to keep current)' : ''}
                        </label>
                        <input
                            id="password"
                            type="password"
                            autoComplete="new-password"
                            className="mt-1 w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            value={form.data.password}
                            onChange={(e) => form.setData('password', e.target.value)}
                            required={mode === 'create'}
                        />
                        {form.errors.password ? <p className="mt-1 text-xs text-rose-700">{form.errors.password}</p> : null}
                    </div>

                    <div>
                        <label
                            className="block text-xs font-semibold uppercase tracking-wide text-neutral-600"
                            htmlFor="password_confirmation"
                        >
                            Confirm password
                        </label>
                        <input
                            id="password_confirmation"
                            type="password"
                            autoComplete="new-password"
                            className="mt-1 w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            value={form.data.password_confirmation}
                            onChange={(e) => form.setData('password_confirmation', e.target.value)}
                            required={mode === 'create'}
                        />
                    </div>

                    {mode === 'edit' && admin?.is_super_admin ? (
                        <div className="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-950">
                            <strong>Super admin</strong> — role is managed outside this form (cannot be assigned here).
                        </div>
                    ) : (
                        <div>
                            <label className="block text-xs font-semibold uppercase tracking-wide text-neutral-600" htmlFor="role">
                                Role
                            </label>
                            <select
                                id="role"
                                className="mt-1 w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm capitalize"
                                value={form.data.role}
                                onChange={(e) => form.setData('role', e.target.value)}
                            >
                                {assignableRoles.map((r) => (
                                    <option key={r.value} value={r.value}>
                                        {r.label}
                                    </option>
                                ))}
                            </select>
                            {form.errors.role ? <p className="mt-1 text-xs text-rose-700">{form.errors.role}</p> : null}
                        </div>
                    )}

                    {mode === 'edit' ? (
                        <label className="flex cursor-pointer items-center gap-2 text-sm text-neutral-800">
                            <input
                                type="checkbox"
                                className="rounded border-neutral-400"
                                checked={form.data.is_active}
                                disabled={isSelf}
                                onChange={(e) => form.setData('is_active', e.target.checked)}
                            />
                            Account active (can sign in)
                            {isSelf ? <span className="text-xs text-neutral-500">— cannot deactivate yourself here</span> : null}
                        </label>
                    ) : null}
                    {form.errors.is_active ? <p className="text-xs text-rose-700">{form.errors.is_active}</p> : null}

                    <div className="flex gap-3 pt-2">
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white shadow-sm hover:opacity-95 disabled:opacity-60"
                        >
                            {form.processing ? 'Saving…' : mode === 'create' ? 'Create administrator' : 'Save changes'}
                        </button>
                        <Link href="/admin/admins" prefetch className="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-800 hover:bg-neutral-50">
                            Cancel
                        </Link>
                    </div>
                </form>
            </div>
        </AdminLayout>
    );
}
