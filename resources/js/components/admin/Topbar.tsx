export default function Topbar({ title }: { title: string }) {
    return (
        <header className="flex h-14 items-center border-b border-neutral-200 bg-white px-6">
            <h1 className="text-lg font-semibold tracking-tight text-neutral-900">{title}</h1>
        </header>
    );
}
