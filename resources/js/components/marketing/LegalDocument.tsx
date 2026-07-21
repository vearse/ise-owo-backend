import type { LegalSection } from '@/content/legal';

type Props = {
    title: string;
    intro: string;
    meta?: string[];
    sections: LegalSection[];
    lastUpdated?: string;
    footer?: string;
};

export default function LegalDocument({
    title,
    intro,
    meta = [],
    sections,
    lastUpdated = 'July 2026',
    footer,
}: Props) {
    return (
        <article className="max-w-3xl mx-auto px-4 sm:px-6 py-16 lg:py-24">
            <h1 className="font-display text-4xl font-bold text-neutral-900 mb-2">{title}</h1>
            <p className="text-sm font-medium text-neutral-500 mb-1">Ise Owo — Nigeria&apos;s Home Services Marketplace</p>
            <p className="text-sm text-neutral-500 mb-4">Last updated: {lastUpdated}</p>
            {meta.map((line) => (
                <p key={line} className="text-sm text-neutral-500 mb-1">
                    {line}
                </p>
            ))}
            <p className="text-lg text-neutral-600 mb-12 leading-relaxed mt-6">{intro}</p>
            <div className="space-y-10">
                {sections.map((section) => (
                    <section key={section.heading}>
                        <h2 className="font-display text-xl font-semibold text-neutral-900 mb-4">{section.heading}</h2>
                        {section.paragraphs?.map((p) => (
                            <p key={p.slice(0, 48)} className="text-neutral-700 leading-relaxed mb-4">
                                {p}
                            </p>
                        ))}
                        {section.callout ? (
                            <p className="rounded-lg border border-brand/20 bg-brand-light/50 px-4 py-3 text-sm text-neutral-800 leading-relaxed mb-4">
                                {section.callout}
                            </p>
                        ) : null}
                        {section.bullets && section.bullets.length > 0 ? (
                            <ul className="list-disc pl-6 space-y-2 mb-4 text-neutral-700 leading-relaxed">
                                {section.bullets.map((item) => (
                                    <li key={item.slice(0, 48)}>{item}</li>
                                ))}
                            </ul>
                        ) : null}
                    </section>
                ))}
            </div>
            {footer ? (
                <p className="mt-12 pt-8 border-t border-neutral-200 text-sm text-neutral-500 leading-relaxed">
                    {footer}
                </p>
            ) : null}
        </article>
    );
}
