import { AdminClickableAvatar } from '@/components/admin/AdminClickableAvatar';
import { type AdminMediaItem } from '@/lib/adminMedia';

type Props = {
    name: string | null | undefined;
    url: string | null | undefined;
    galleryItems?: AdminMediaItem[];
};

export default function AdminDetailProfilePhoto({ name, url, galleryItems }: Props) {
    return (
        <div className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
            <p className="text-[11px] font-semibold uppercase tracking-wide text-neutral-500">Profile photo</p>
            <div className="mt-4 flex justify-center">
                <AdminClickableAvatar name={name} url={url} galleryItems={galleryItems} size="xl" shape="rounded" />
            </div>
        </div>
    );
}
