import { useState } from 'react';

type Props = {
    name: string | null | undefined;
    url: string | null | undefined;
};

export default function AdminDetailProfilePhoto({ name, url }: Props) {
    const initial = name?.trim().slice(0, 2).toUpperCase() || '?';
    const [badImage, setBadImage] = useState(false);
    const showImage = Boolean(url?.trim()) && !badImage;

    return (
        <div className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
            <p className="text-[11px] font-semibold uppercase tracking-wide text-neutral-500">Profile photo</p>
            <div className="mt-4 flex justify-center">
                <span className="flex h-28 w-28 items-center justify-center overflow-hidden rounded-2xl bg-neutral-100 text-2xl font-semibold text-neutral-600 ring-2 ring-neutral-100">
                    {showImage ? (
                        <img
                            src={url ?? ''}
                            alt=""
                            className="h-full w-full object-cover"
                            onError={() => setBadImage(true)}
                        />
                    ) : (
                        initial
                    )}
                </span>
            </div>
        </div>
    );
}
