import { PropsWithChildren } from 'react';

type Props = PropsWithChildren<{
    title: string;
    description?: string;
}>;

export default function PlaceholderSection({ title, description, children }: Props) {
    return (
        <div className="rounded-xl border border-dashed border-neutral-300 bg-white p-8 text-neutral-700">
            <h2 className="text-xl font-semibold text-neutral-900">{title}</h2>
            {description ? (
                <p className="mt-2 max-w-xl text-sm text-neutral-600">{description}</p>
            ) : !children ? (
                <p className="mt-2 max-w-xl text-sm text-neutral-600">Coming soon.</p>
            ) : null}
            {children ? <div className="mt-6">{children}</div> : null}
        </div>
    );
}
