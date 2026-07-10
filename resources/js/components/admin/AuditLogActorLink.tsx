import { Link } from '@inertiajs/react';

type Props = {
    actorLabel: string | null | undefined;
    actorUserId?: number | null;
    actorAdminId?: number | null;
};

export default function AuditLogActorLink({ actorLabel, actorUserId, actorAdminId }: Props) {
    if (!actorLabel) {
        return null;
    }

    if (actorUserId != null) {
        return (
            <p className="mt-1 text-[13px] text-neutral-600">
                By{' '}
                <Link href={`/admin/users/${actorUserId}`} className="font-semibold text-brand hover:underline">
                    {actorLabel}
                </Link>
            </p>
        );
    }

    if (actorAdminId != null) {
        return (
            <p className="mt-1 text-[13px] text-neutral-600">
                By <span className="font-semibold text-neutral-800">{actorLabel}</span>
            </p>
        );
    }

    return <p className="mt-1 text-[13px] text-neutral-600">By {actorLabel}</p>;
}
