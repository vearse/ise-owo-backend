import type { LegalSection } from '@/content/legal';

type Props = {
    title: string;
    intro: string;
    sections: LegalSection[];
    lastUpdated?: string;
};

export default function LegalDocument({ title, intro, sections, lastUpdated = 'April 2026' }: Props) {
    return (
        <article className="max-w-3xl mx-auto px-4 sm:px-6 py-16 lg:py-24">
            <h1 className="font-display text-4xl font-bold text-neutral-900 mb-4">{title}</h1>
            <p className="text-sm text-neutral-500 mb-2">Last updated: {lastUpdated}</p>
            <p className="text-lg text-neutral-600 mb-12 leading-relaxed">{intro}</p>
            <div className="space-y-10">
                {sections.map((section) => (
                    <section key={section.heading}>
                        <h2 className="font-display text-2xl font-semibold text-brand mb-4">{section.heading}</h2>
                        {section.paragraphs.map((p) => (
                            <p key={p.slice(0, 40)} className="text-neutral-700 leading-relaxed mb-4">
                                {p}
                            </p>
                        ))}
                    </section>
                ))}
            </div>
        </article>
    );
}
