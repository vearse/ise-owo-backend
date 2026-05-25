import type { CommunityGuideGroup } from '@/content/communityGuide';
import { useState } from 'react';

type Audience = 'customer' | 'artisan';

type Props = {
    customerGroups: CommunityGuideGroup[];
    artisanGroups: CommunityGuideGroup[];
};

export default function CommunityGuideTabs({ customerGroups, artisanGroups }: Props) {
    const [audience, setAudience] = useState<Audience>('customer');
    const groups = audience === 'customer' ? customerGroups : artisanGroups;

    return (
        <div>
            <div className="flex justify-center mb-10">
                <div className="relative bg-neutral-200 p-1.5 rounded-full flex items-center shadow-inner">
                    <div
                        className="absolute h-[calc(100%-12px)] w-[calc(50%-12px)] bg-white rounded-full shadow-sm transition-all duration-300 ease-out top-[6px]"
                        style={{ left: audience === 'customer' ? '6px' : 'calc(50% + 6px)' }}
                    />
                    <button
                        type="button"
                        onClick={() => setAudience('customer')}
                        className={`relative z-10 px-6 sm:px-8 py-3 rounded-full text-sm font-bold transition-colors ${
                            audience === 'customer' ? 'text-brand' : 'text-neutral-500'
                        }`}
                    >
                        For Customers
                    </button>
                    <button
                        type="button"
                        onClick={() => setAudience('artisan')}
                        className={`relative z-10 px-6 sm:px-8 py-3 rounded-full text-sm font-bold transition-colors ${
                            audience === 'artisan' ? 'text-brand' : 'text-neutral-500'
                        }`}
                    >
                        For Artisans
                    </button>
                </div>
            </div>

            <div className="space-y-10">
                {groups.map((group) => (
                    <div key={group.category}>
                        <h3 className="font-display text-lg font-bold text-neutral-900 mb-4 pb-2 border-b border-neutral-200">
                            {group.category}
                        </h3>
                        <ul className="space-y-4">
                            {group.items.map((item) => (
                                <li
                                    key={item.id}
                                    className="rounded-xl border border-neutral-100 bg-neutral-50/80 p-5"
                                >
                                    <p className="font-semibold text-neutral-900">{item.title}</p>
                                    <p className="mt-2 text-sm text-neutral-600 leading-relaxed">{item.description}</p>
                                </li>
                            ))}
                        </ul>
                    </div>
                ))}
            </div>
        </div>
    );
}
