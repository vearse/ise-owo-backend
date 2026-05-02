type Props = {
    role: string | null;
};

const styles: Record<string, string> = {
    super_admin: 'bg-[#C9A84C]/90 text-neutral-900',
    operations_admin: 'bg-blue-100 text-blue-800',
    verification_admin: 'bg-purple-100 text-purple-800',
    support_admin: 'bg-amber-100 text-amber-800',
    finance_admin: 'bg-emerald-100 text-emerald-800',
};

export default function RoleBadge({ role }: Props) {
    if (!role) {
        return (
            <span className="inline-flex rounded-full bg-white/15 px-2 py-px text-[10px] font-semibold text-brand-light uppercase">
                unknown
            </span>
        );
    }

    const cls = styles[role] ?? 'bg-neutral-100 text-neutral-800';

    return (
        <span className={`inline-flex rounded-full px-2 py-px text-[10px] font-semibold uppercase tracking-wide ${cls}`}>
            {role.replace(/_/g, ' ')}
        </span>
    );
}
