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
        ],
    },
    {
        id: 'customers',
        title: 'For Customers',
        items: [
            {
                question: 'How do I find an artisan?',
                answer: "Simply enter the service you need in the search bar, and we'll show you verified artisans near your location. You can view their profiles, past work, and ratings before making a request.",
            },
            {
                question: 'How do I book a service?',
                answer: 'Download the Ise Owo app, pick a service package, choose a time and location, and confirm your booking. You can track the job and message your artisan in-app.',
            },
        ],
    },
    {
        id: 'artisans',
        title: 'For Artisans',
        items: [
            {
                question: 'How do I join as an artisan?',
                answer: "Download the Ise Owo Artisan app, sign up, and complete the verification process. You'll need to provide identification and proof of your skills to be listed on the platform.",
            },
            {
                question: 'How do I get paid?',
                answer: 'Payments are processed through the platform after job completion. Link your bank account in the app to receive payouts on schedule.',
            },
        ],
    },
    {
        id: 'payments',
        title: 'Payments',
        items: [
            {
                question: 'What payment methods are accepted?',
                answer: 'We accept all major debit cards, bank transfers, and mobile money options. All payments are securely processed through our platform to protect both customers and artisans.',
            },
            {
                question: 'When am I charged?',
                answer: 'You see package pricing upfront before you book. Charges are handled according to the payment option you select at checkout in the app.',
            },
        ],
    },
    {
        id: 'safety',
        title: 'Safety',
        items: [
            {
                question: 'What is the SOS button?',
                answer: 'The SOS button is an emergency feature available in the app. If you feel unsafe during a job, pressing it will immediately alert our support team and designated emergency contacts with your live location.',
            },
            {
                question: 'How are artisans verified?',
                answer: 'Artisans complete identity checks and skill verification before they can accept jobs. Ratings and reviews help keep quality high over time.',
            },
        ],
    },
];
