type Props = {
    url?: string | null;
    fallback: string;
    sizeClassName?: string;
};

export default function EntityAvatar({ url, fallback, sizeClassName = 'h-10 w-10' }: Props) {
    if (url) {
        return <img src={url} alt="" className={`${sizeClassName} shrink-0 rounded-full object-cover ring-2 ring-neutral-100`} />;
    }

    return (
        <span
            className={`${sizeClassName} flex shrink-0 items-center justify-center rounded-full bg-neutral-200 text-xs font-bold text-neutral-700 ring-2 ring-neutral-100`}
        >
            {fallback.slice(0, 2).toUpperCase()}
        </span>
    );
}
