import { Link } from '@inertiajs/react';

export default function Unauthorized() {
    return (
        <div className="flex min-h-screen flex-col items-center justify-center bg-gradient-to-b from-brand-light/30 to-white px-6 py-16">
            <div className="w-full max-w-md text-center">
                <UnauthorizedIllustration />
                <p className="mt-8 text-sm font-semibold uppercase tracking-widest text-brand">401</p>
                <h1 className="mt-2 text-2xl font-bold text-neutral-900">Session expired</h1>
                <p className="mt-3 text-sm leading-relaxed text-neutral-600">
                    Your admin session is no longer valid. Sign in again to continue working in the panel.
                </p>
                <Link
                    href="/admin/login"
                    className="mt-8 inline-flex rounded-lg bg-brand px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-dark"
                >
                    Back to admin login
                </Link>
            </div>
        </div>
    );
}

function UnauthorizedIllustration() {
    return (
        <svg viewBox="0 0 240 200" className="mx-auto h-44 w-full max-w-xs" aria-hidden="true">
            <style>{`
                @keyframes lock-bob {
                    0%, 100% { transform: translateY(0px); }
                    50% { transform: translateY(-6px); }
                }
                @keyframes pulse-ring {
                    0%, 100% { opacity: 0.35; transform: scale(1); }
                    50% { opacity: 0.15; transform: scale(1.08); }
                }
                .lock-bob { animation: lock-bob 2.4s ease-in-out infinite; transform-origin: center; }
                .pulse-ring { animation: pulse-ring 2.4s ease-in-out infinite; transform-origin: center; }
            `}</style>
            <circle className="pulse-ring" cx="120" cy="96" r="72" fill="#E8F5E9" />
            <circle cx="120" cy="96" r="56" fill="#C8E6C9" opacity="0.5" />
            <g className="lock-bob">
                <rect x="88" y="98" width="64" height="52" rx="10" fill="#1B5E20" />
                <path
                    d="M96 98V78c0-13.255 10.745-24 24-24s24 10.745 24 24v20"
                    fill="none"
                    stroke="#1B5E20"
                    strokeWidth="10"
                    strokeLinecap="round"
                />
                <circle cx="120" cy="122" r="7" fill="#A5D6A7" />
                <rect x="117" y="122" width="6" height="14" rx="3" fill="#A5D6A7" />
            </g>
            <path
                d="M48 168c12-10 28-16 44-16h56c16 0 32 6 44 16"
                fill="none"
                stroke="#81C784"
                strokeWidth="3"
                strokeLinecap="round"
                strokeDasharray="6 8"
            />
        </svg>
    );
}
