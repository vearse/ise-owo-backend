import { ChevronDown } from 'lucide-react';
import { useState } from 'react';
import type { FaqItem } from '@/content/faq';

export default function FaqAccordion({ items }: { items: FaqItem[] }) {
    const [openIndex, setOpenIndex] = useState<number | null>(0);

    return (
        <div className="space-y-4">
            {items.map((item, index) => {
                const open = openIndex === index;
                return (
                    <div
                        key={item.question}
                        className="bg-white rounded-xl border border-neutral-200 shadow-sm overflow-hidden"
                    >
                        <button
                            type="button"
                            aria-expanded={open}
                            className="w-full px-6 py-5 flex justify-between items-center text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-brand group"
                            onClick={() => setOpenIndex(open ? null : index)}
                        >
                            <span
                                className={`text-lg font-bold transition-colors ${
                                    open ? 'text-neutral-900' : 'text-neutral-800 group-hover:text-neutral-900'
                                }`}
                            >
                                {item.question}
                            </span>
                            <ChevronDown
                                className={`h-5 w-5 shrink-0 text-neutral-500 transition-transform ${
                                    open ? 'rotate-180' : ''
                                }`}
                            />
                        </button>
                        {open ? (
                            <div className="px-6 pb-5 border-t border-neutral-100">
                                <p className="pt-4 text-neutral-600 leading-relaxed">{item.answer}</p>
                            </div>
                        ) : null}
                    </div>
                );
            })}
        </div>
    );
}
