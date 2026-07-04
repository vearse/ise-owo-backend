export type FaqItem = { question: string; answer: string };
export type FaqSection = { id: string; title: string; items: FaqItem[] };

export const faqNav = [
    { id: 'general', title: 'General' },
    { id: 'customers', title: 'For Customers' },
    { id: 'artisans', title: 'For Artisans' },
    { id: 'payments', title: 'Payments' },
    { id: 'safety', title: 'Safety' },
] as const;

export const faqSections: FaqSection[] = [
    {
        id: 'general',
        title: 'General',
        items: [
            {
                question: 'What is Ise Owo?',
                answer: 'Ise Owo is a platform designed to connect skilled artisans with customers who need their services. We celebrate Nigerian craftsmanship by providing a secure, reliable marketplace for quality handwork.',
            },
            {
                question: 'Where is Ise Owo available?',
                answer: 'Ise Owo is built for customers and artisans across Nigeria. Service availability depends on artisan coverage in your state and LGA — the app shows what is bookable in your area.',
            },
            {
                question: 'Do I need the mobile app?',
                answer: 'Customers and artisans use the Ise Owo mobile app to book, track jobs, verify identity, and manage job records. Our website covers marketing, legal policies, and help content like this FAQ.',
            },
            {
                question: 'How do I contact support?',
                answer: 'Open Help & Support in the app (More → Tools) and tap Contact Support, or use the contact form on our website. Include your booking reference when the issue is about a specific job.',
            },
        ],
    },
    {
        id: 'customers',
        title: 'For Customers',
        items: [
            {
                question: 'How do I book a service?',
                answer: 'Open the app, pick a category and service, describe the job, choose a saved address, then set your schedule and offered price before publishing. You can track status and message your artisan in the app.',
            },
            {
                question: 'How do I find an artisan?',
                answer: 'Browse categories on Home or search by keyword. For some bookings you can choose a specific artisan; otherwise we broadcast your request to qualified artisans near your location.',
            },
            {
                question: 'Can I save a draft booking?',
                answer: 'Yes. On the schedule and pricing step you can save a draft and set a reminder before you publish. Drafts appear under My Bookings until you publish or delete them.',
            },
            {
                question: 'When do I need to verify my identity?',
                answer: 'After you complete the number of jobs allowed on your account before verification, you must verify your NIN and finish your profile (legal name and a saved address) before starting another booking.',
            },
            {
                question: 'How do I cancel a booking?',
                answer: 'Open the booking from My Bookings or the job detail screen while it is still finding an artisan or pending acceptance. Follow the cancel flow and choose a reason so we can improve the service.',
            },
            {
                question: 'What if no artisan accepts my job?',
                answer: 'If dispatch takes too long, you can adjust your offer, reschedule, or cancel and try again. Support can help review stuck requests — contact us with the booking reference.',
            },
        ],
    },
    {
        id: 'artisans',
        title: 'For Artisans',
        items: [
            {
                question: 'How do I join as an artisan?',
                answer: 'Download the Ise Owo app, switch to or register as an artisan, and complete onboarding: profile, services, portfolio, identity (NIN), and your work locations. Our team reviews submissions before you go live.',
            },
            {
                question: 'How do I get job offers?',
                answer: 'Keep your profile complete, coverage areas updated, and availability accurate. Matching jobs appear in your Offers tab; you can accept, decline, or counter-offer where the flow allows.',
            },
            {
                question: 'How do I get paid?',
                answer: 'Payments are processed through the platform after a job is completed and confirmed. Link your bank details in the app and follow payout notifications for settlement timing.',
            },
            {
                question: 'What is artisan verification?',
                answer: 'Verification includes NIN identity checks, profile review, and quality signals such as ratings and completed jobs. Verified artisans build trust with customers and unlock more work.',
            },
            {
                question: 'Can I set my own prices?',
                answer: 'Catalog packages show suggested pricing. You may counter-offer on some jobs or set direct-booking rates where the product supports it. Always agree the final price in-app before work starts.',
            },
        ],
    },
    {
        id: 'payments',
        title: 'Payments',
        items: [
            {
                question: 'How do customers pay artisans?',
                answer: 'For this release, payment is arranged directly between you and the artisan (for example bank transfer or cash) after you agree the price in the app. Ise Owo does not charge your card or wallet in the app yet.',
            },
            {
                question: 'When do I pay?',
                answer: 'You see package pricing and your offered amount before you publish a booking. Agree the final price with your artisan in the app, then pay them directly using the method you both choose.',
            },
            {
                question: 'Are there platform fees?',
                answer: 'Artisans may see platform fee details in earnings after a job is completed. Customers confirm the agreed job price in the app before work starts — there is no in-app checkout charge today.',
            },
            {
                question: 'What if there is a payment dispute?',
                answer: 'Raise an issue from the job detail screen or contact support with your booking reference. Keep price agreement and job messages in the app so support can review fairly.',
            },
        ],
    },
    {
        id: 'safety',
        title: 'Safety',
        items: [
            {
                question: 'What is the SOS button?',
                answer: 'The SOS button is an emergency feature in the app. If you feel unsafe during a job, pressing it alerts our support team and designated emergency contacts with your live location.',
            },
            {
                question: 'How are artisans verified?',
                answer: 'Artisans complete identity checks (including NIN where required) and profile review before accepting jobs. Ratings, reviews, and completed work history help maintain quality over time.',
            },
            {
                question: 'What is the Code of Conduct?',
                answer: 'Our Code of Conduct sets expectations for respectful, professional behaviour on both sides. You may be asked to acknowledge it before publishing jobs or accepting offers.',
            },
            {
                question: 'How do I report a problem on a job?',
                answer: 'Use Report an issue on the job screen for non-emergency problems, or SOS for urgent safety concerns. Support can also open a ticket if you contact us from Help & Support.',
            },
        ],
    },
];

/** Flat list used by mobile support hub and other consumers. */
export function flattenFaqSections(sections: FaqSection[] = faqSections) {
    return sections.flatMap((section) =>
        section.items.map((item, index) => ({
            id: `${section.id}-${index}`,
            question: item.question,
            answer: item.answer,
            category: section.title,
        }))
    );
}

export const faqFlat = flattenFaqSections();

/** Shown on mobile when the user is not searching. */
export const faqFeaturedIds = [
    'customers-0',
    'general-0',
    'safety-1',
    'customers-3',
] as const;
