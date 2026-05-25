export type LegalSection = { heading: string; paragraphs: string[] };

export const privacyPolicySections: LegalSection[] = [
    {
        heading: 'Introduction',
        paragraphs: [
            'Ise Owo ("we", "our", or "us") respects your privacy. This Privacy Policy explains how we collect, use, and protect personal information when you use our website and mobile applications.',
            'This is sample placeholder text for the public marketing site. Replace with counsel-reviewed language before production launch.',
        ],
    },
    {
        heading: 'Information we collect',
        paragraphs: [
            'We may collect contact details (such as name, phone number, and email), booking and job information, device identifiers, and usage data necessary to operate the marketplace.',
            'Artisans may provide identity and verification documents as part of onboarding.',
        ],
    },
    {
        heading: 'How we use information',
        paragraphs: [
            'We use information to match customers with artisans, process payments, provide support, improve our services, and meet legal obligations.',
            'We do not sell your personal data to third parties for their independent marketing.',
        ],
    },
    {
        heading: 'Your choices',
        paragraphs: [
            'You may request access, correction, or deletion of certain personal data by contacting hello@iseowoapp.com.',
            'You can opt out of promotional messages using the unsubscribe instructions in those messages.',
        ],
    },
    {
        heading: 'Contact',
        paragraphs: ['For privacy questions, email hello@iseowoapp.com.'],
    },
];

export const termsSections: LegalSection[] = [
    {
        heading: 'Agreement',
        paragraphs: [
            'By accessing Ise Owo, you agree to these Terms and Conditions. If you do not agree, please do not use our services.',
            'This is sample placeholder text. Final terms should be reviewed by qualified legal counsel in Nigeria.',
        ],
    },
    {
        heading: 'The marketplace',
        paragraphs: [
            'Ise Owo connects customers with independent artisans. We facilitate discovery, booking, and payment but artisans perform services as independent providers unless otherwise stated.',
            'Service scope, timing, and pricing are agreed between parties within the app or approved channels.',
        ],
    },
    {
        heading: 'Accounts and conduct',
        paragraphs: [
            'You must provide accurate information and comply with our Code of Conduct. We may suspend accounts that violate platform rules or applicable law.',
        ],
    },
    {
        heading: 'Payments and cancellations',
        paragraphs: [
            'Fees, refunds, and cancellation rules are shown at checkout where available. Disputes should be raised through in-app support promptly after a job.',
        ],
    },
    {
        heading: 'Limitation of liability',
        paragraphs: [
            'To the extent permitted by law, Ise Owo is not liable for indirect or consequential damages arising from use of the platform. Nothing in these terms limits rights that cannot be excluded under Nigerian law.',
        ],
    },
    {
        heading: 'Contact',
        paragraphs: ['Questions about these terms: hello@iseowoapp.com.'],
    },
];
