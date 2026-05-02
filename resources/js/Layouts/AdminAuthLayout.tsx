import { Head, PropsWithChildren } from '@inertiajs/react';

type Props = PropsWithChildren;

export default function AdminAuthLayout({ children }: Props) {
    return (
        <>
            <Head title="Admin sign in" />
            <div
                className="flex min-h-screen items-center justify-center px-4 py-10"
                style={{ backgroundColor: '#071f15' }}
            >
                <div className="w-full max-w-md">{children}</div>
            </div>
        </>
    );
}
