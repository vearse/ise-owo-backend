export type LegalSection = {
    heading: string;
    paragraphs?: string[];
    bullets?: string[];
    callout?: string;
};

export const legalMeta = {
    effectiveDate: 'July 2026',
    companyName: 'Ise Owo Marketplace Limited',
    registrationNo: 'RC No. 9655318 | BN No. 9563541',
    incorporationLine: 'Incorporated under the Companies and Allied Matters Act 2020',
    contactEmail: 'hello@iseowoapp.com',
    contactLocation: 'Lagos, Nigeria',
};

export const privacyPolicyIntro =
    'This Privacy Policy explains how Ise Owo Marketplace Limited ("Ise Owo", "we", "us", "our") collects, uses, stores, shares, and protects your personal information when you use the Ise Owo mobile application, website, and all related services (the "Platform"). By creating an account or using the Platform, you agree to the practices described in this policy.';

export const privacyPolicyFooter =
    'This Privacy Policy is governed by the laws of the Federal Republic of Nigeria, including the NDPR 2019. © 2026 Ise Owo Marketplace Limited. All rights reserved. Made with love in Nigeria.';

export const privacyPolicySections: LegalSection[] = [
    {
        heading: 'Registration',
        paragraphs: [
            'Ise Owo Marketplace Limited is incorporated as a private company limited by shares under the Companies and Allied Matters Act 2020 (RC No. 9655318). The business also operates under previously registered business name (BN No. 9563541) with the CAC.',
        ],
    },
    {
        heading: '1. Who This Policy Applies To',
        paragraphs: [
            'This Privacy Policy applies to all users of the Platform:',
        ],
        bullets: [
            'Customers — individuals who use the Platform to find, request, pay for, and manage home services',
            'Artisans — skilled service providers who register to offer services and receive earnings through the Platform',
            'Visitors — anyone who browses the website or downloads the app without completing registration',
        ],
    },
    {
        heading: '2. Information We Collect',
    },
    {
        heading: '2.1 Information You Provide Directly',
        paragraphs: [
            'When you register and use Ise Owo, we collect:',
        ],
        bullets: [
            'Full name, phone number, and email address',
            'Profile photo',
            'Service listings, job descriptions, and work photos uploaded by artisans (stored on Cloudinary)',
            'Ratings, reviews, and feedback submitted by both customers and artisans',
            'Messages exchanged through the in-app chat',
            'Bank account details provided by artisans for withdrawal payouts (stored in masked/tokenised form — we do not store full account numbers in plain text)',
        ],
    },
    {
        heading: '2.2 Identity Verification Information (Artisans Only)',
        paragraphs: [
            'All artisans must complete identity verification before their profiles go live. This involves:',
        ],
        callout: 'NIN data is processed by our third-party verification partner solely for identity confirmation. We retain verification status records but do not store your full NIN beyond what is legally required.',
        bullets: [
            'National Identification Number (NIN) — submitted for verification via a third-party identity verification service',
            'Government-issued identity documents where applicable',
        ],
    },
    {
        heading: '2.3 Payment and Wallet Data',
        paragraphs: [
            'Ise Owo operates a live in-app wallet and payment system powered by Paystack. We collect and store:',
            'We do not store full card numbers, CVV codes, or full bank account numbers. All card and bank processing is handled directly by Paystack. Paystack\'s privacy policy governs the data they hold. We only receive transaction references and status confirmations.',
        ],
        bullets: [
            'Wallet balance (available balance and payment protection / escrow balance)',
            'Transaction history — top-ups, booking fees, service payments, platform fees, and withdrawal records',
            'Paystack payment references and transaction identifiers',
            'Payout bank account details in masked form (e.g. last four digits, bank name)',
            'Fee breakdowns and applied promotional allowances',
            'Cash settlement records for artisans who accept offline cash payments',
        ],
    },
    {
        heading: '2.4 Security PIN',
        paragraphs: [
            'Users may set a Protection PIN for sensitive wallet actions. Your PIN is stored in hashed (encrypted) form and is never visible to Ise Owo staff.',
        ],
    },
    {
        heading: '2.5 Location Data',
        paragraphs: [
            'We collect location data only:',
            'We do not track your location at any other time. Location data is deleted within 30 days of the event it was collected for.',
        ],
        bullets: [
            'During an active job — to assist coordination between customer and artisan',
            'When the SOS emergency feature is activated — to share your location with our safety team',
        ],
    },
    {
        heading: '2.6 Automatically Collected Information',
        bullets: [
            'Device type, operating system, and app version',
            'App usage logs and interaction data',
            'Crash reports and error logs',
            'Push notification tokens for job, payment, and safety alerts',
        ],
    },
    {
        heading: '2.7 Third-Party Services',
        bullets: [
            'Paystack — active payment processor for wallet top-ups and artisan payouts. Data shared: name, email, phone, payment amount, and transaction references. Governed by Paystack\'s Privacy Policy (paystack.com/privacy)',
            'Cloudinary — secure cloud storage for profile photos and artisan work images',
            'Third-party NIN verification provider — processes NIN data solely for artisan identity verification',
        ],
    },
    {
        heading: '3. How We Use Your Information',
        bullets: [
            'To create and manage your account and wallet on the Platform',
            'To match customers with suitable artisans',
            'To process wallet top-ups, booking fees, service payments, artisan earnings, and withdrawals via Paystack',
            'To hold and release funds through our payment protection (escrow) system',
            'To track artisan cash settlement obligations and enforce settlement limits',
            'To verify artisan identities before profiles go live',
            'To facilitate in-app communication between customers and artisans',
            'To send push notifications and emails for job updates, payment confirmations, low wallet balance alerts, recurring billing reminders, and safety alerts',
            'To display ratings and reviews on artisan profiles',
            'To investigate disputes and enforce our Code of Conduct',
            'To detect and prevent fraud, unauthorised transactions, and Platform abuse',
            'To comply with applicable Nigerian laws including NDPR 2019, CAMA 2020, and financial regulations',
            'To improve and develop the Platform',
        ],
    },
    {
        heading: '4. Legal Basis for Processing',
        paragraphs: [
            'Under the Nigeria Data Protection Regulation (NDPR) 2019, we process your personal data on the following legal bases:',
        ],
        bullets: [
            'Contractual necessity — processing required to provide services including wallet management and payment processing',
            'Legitimate interests — fraud prevention, platform safety, financial record-keeping, and service quality improvement',
            'Consent — where you have provided explicit agreement, such as for location data during active jobs',
            'Legal obligation — where we are required to process or retain data under Nigerian law',
        ],
    },
    {
        heading: '5. Data Storage and Security',
        paragraphs: [
            'Your data is stored in a secure internal database hosted on managed cloud infrastructure. Profile and work images are stored on Cloudinary. Payment data is processed by Paystack in accordance with PCI-DSS standards.',
            'Our security measures include:',
        ],
        bullets: [
            'Encrypted data transmission using HTTPS/TLS',
            'Hashed storage of PINs and sensitive credentials — never plain text',
            'Masked storage of bank account details and payment references',
            'Role-based access controls limiting internal access to personal data',
            'Regular security reviews of our systems',
        ],
    },
    {
        heading: '6. Data Retention',
        bullets: [
            'Account and profile data — retained while your account is active and for up to 2 years after deletion',
            'Transaction and wallet records — retained for a minimum of 5 years for financial compliance and dispute resolution',
            'Job records and in-app communication — retained for up to 2 years',
            'Identity verification records — retained in line with applicable Nigerian law',
            'Location data — deleted within 30 days of the job or SOS event',
            'PIN data — deleted immediately upon PIN reset or account deletion',
        ],
    },
    {
        heading: '7. Sharing Your Information',
        paragraphs: [
            'We do not sell your personal data. We share your information only in these limited circumstances:',
        ],
        bullets: [
            'Between customers and artisans — relevant profile, contact, and job details are shared for service delivery',
            'With Paystack — name, email, phone, amount, and transaction references for payment processing and payouts',
            'With our NIN verification provider — solely for artisan identity verification',
            'With Cloudinary — for image storage and delivery',
            'With law enforcement or regulatory authorities — where required by Nigerian law',
            'In the event of a business transfer — subject to the same privacy protections',
        ],
    },
    {
        heading: '8. Payment Notifications',
        paragraphs: [
            'Ise Owo sends push notifications and emails related to your payment activity, including:',
        ],
        bullets: [
            'Wallet top-up confirmations and fee deductions',
            'Booking fee holds and service payment completions',
            'Low wallet balance warnings ahead of recurring billing dates',
            'Recurring billing notifications (T-2 days before charge)',
            'Withdrawal confirmations and payout status updates',
            'Cash settlement limit alerts for artisans',
        ],
    },
    {
        heading: '9. Your Rights Under the NDPR',
        paragraphs: [
            'To exercise any of these rights, contact us at hello@iseowoapp.com. We will respond within 30 days.',
        ],
        bullets: [
            'Right to access — request a copy of the personal data we hold about you',
            'Right to rectification — request correction of inaccurate or incomplete data',
            'Right to erasure — request deletion of your personal data, subject to legal retention obligations',
            'Right to object — object to certain types of processing',
            'Right to withdraw consent — where processing is consent-based, you may withdraw at any time',
        ],
    },
    {
        heading: '10. Children\'s Privacy',
        paragraphs: [
            'The Platform is not intended for children under 13. Customers should be at least 16, and parental consent is required for users under 18. Artisans must be at least 18 years old to register and transact on the Platform.',
        ],
    },
    {
        heading: '11. Financial Records and Compliance',
        paragraphs: [
            'As a platform that processes financial transactions, we are required to maintain certain financial records for regulatory and compliance purposes under Nigerian law, including the Financial Reporting Council Act and applicable CBN guidelines. Transaction records may be retained beyond standard data retention periods where so required.',
        ],
    },
    {
        heading: '12. Changes to This Policy',
        paragraphs: [
            'We may update this Privacy Policy to reflect changes in our practices, payment systems, technology, or applicable law. Material changes will be notified through the app or by email before taking effect. Continued use constitutes acceptance of the revised policy.',
        ],
    },
    {
        heading: '13. Contact Us',
        paragraphs: [
            'This Privacy Policy is governed by the laws of the Federal Republic of Nigeria, including the NDPR 2019.',
        ],
        bullets: [
            'Email: hello@iseowoapp.com',
            'Location: Lagos, Nigeria',
            'Company: Ise Owo Marketplace Limited  |  RC No. 9655318  |  BN No. 9563541',
        ],
    },
];

export const termsIntro =
    'Please read these Terms and Conditions carefully before using the Platform. By creating an account or using Ise Owo, you agree to be bound by these Terms.';

export const termsFooter =
    'These Terms are governed by the laws of the Federal Republic of Nigeria. © 2026 Ise Owo Marketplace Limited. All rights reserved. Made with love in Nigeria.';

export const termsSections: LegalSection[] = [
    {
        heading: 'Agreement',
        paragraphs: [
            'These Terms form a legally binding agreement between you and Ise Owo Marketplace Limited (RC No. 9655318), also registered under business name (BN No. 9563541), incorporated under the Companies and Allied Matters Act 2020.',
        ],
    },
    {
        heading: '1. Definitions',
        bullets: [
            '"Platform" means the Ise Owo mobile application, website, and all related services',
            '"Customer" means any registered user who uses the Platform to find, request, and pay for services',
            '"Artisan" means any registered skilled service provider who offers services and receives earnings through the Platform',
            '"User" means Customers and Artisans collectively',
            '"Job" means a service booking made between a Customer and an Artisan through the Platform',
            '"Wallet" means a User\'s in-app Ise Owo wallet comprising an available balance and a payment protection balance',
            '"Payment Protection" means funds held in escrow within the wallet pending job completion or refund resolution',
            '"Booking Fee" means the platform fee charged to a Customer when publishing a job',
            '"Service Fee" means the platform commission charged on the service amount earned by an Artisan',
            '"Cash Settlement" means an artisan\'s outstanding obligation to pay accrued service fees to Ise Owo for cash-paid jobs',
            '"Paystack" means the third-party payment processor used for wallet top-ups and artisan payouts',
            '"We", "us", "our" refers to Ise Owo Marketplace Limited',
        ],
    },
    {
        heading: '2. Eligibility',
        bullets: [
            'You must be at least 13 years of age. Users aged 13-17 must have parental or guardian consent',
            'Artisans must be at least 18 years old to register, verify, and transact on the Platform',
            'You must have legal capacity to enter a binding agreement under Nigerian law',
            'You must provide accurate, complete, and current information during registration',
            'You must not have been previously permanently banned from the Platform',
        ],
    },
    {
        heading: '3. Account Registration and Responsibilities',
    },
    {
        heading: '3.1 Account Creation',
        paragraphs: [
            'You are responsible for:',
        ],
        bullets: [
            'Maintaining the confidentiality of your login credentials and Protection PIN',
            'All activity that occurs under your account',
            'Notifying us immediately at hello@iseowoapp.com if you suspect unauthorised access to your account or wallet',
        ],
    },
    {
        heading: '3.2 Artisan Identity Verification',
        paragraphs: [
            'All artisans must complete NIN-based identity verification via our third-party provider before their profiles are made live. Artisans who fail or refuse verification cannot offer services.',
        ],
    },
    {
        heading: '3.3 Accurate Information',
        paragraphs: [
            'All profile information, service listings, job requests, and payment details must be accurate and not misleading. Ise Owo may remove or suspend accounts containing false information.',
        ],
    },
    {
        heading: '4. Nature of the Platform',
        paragraphs: [
            'Ise Owo is a marketplace that connects Customers with independent Artisans. We do not employ artisans and do not direct, supervise, or control how services are delivered. Artisans are independent service providers — not employees, agents, or representatives of Ise Owo.',
            'When a Customer books an artisan and the artisan accepts, a service agreement is formed directly between them. Ise Owo provides the Platform infrastructure, payment facilitation, communication tools, and dispute support.',
        ],
    },
    {
        heading: '5. Payments, Wallet, and Fees',
    },
    {
        heading: '5.1 In-App Wallet',
        paragraphs: [
            'Every registered user has an Ise Owo in-app wallet with two components:',
        ],
        bullets: [
            'Available Balance — funds available for bookings, fees, and withdrawals',
            'Payment Protection Balance — funds held in escrow pending job completion or resolution',
        ],
    },
    {
        heading: '5.2 Wallet Top-Up (Customers)',
        paragraphs: [
            'Customers fund their wallet via Paystack (card or bank transfer):',
            'Example: To add NGN 10,000 to your wallet, you pay NGN 10,150. Your wallet is credited NGN 10,000.',
        ],
        bullets: [
            'Minimum top-up: NGN 500',
            'A 1.5% funding fee (Paystack pass-through) is added to all top-ups. The customer pays the gross amount; the net amount is credited to the wallet',
            'Card and bank data is processed by Paystack. Ise Owo stores transaction references and wallet balances only — not full card details',
        ],
    },
    {
        heading: '5.3 Protection PIN',
        paragraphs: [
            'Users may set a Protection PIN for sensitive wallet actions including top-up, job publish, payment capture, and withdrawal. Where a PIN is set, it must be entered to complete these actions. Your PIN is stored in hashed form and is never visible to Ise Owo staff.',
        ],
    },
    {
        heading: '5.4 Booking Fees (Customers — Charged at Job Publish)',
        paragraphs: [
            'When a Customer publishes a job request, a booking fee is deducted from the wallet and held in Payment Protection:',
            'Example: Publishing a NGN 10,000 regular job: booking fee = NGN 300 held in Payment Protection.',
            'Example: Publishing a NGN 8,000 recurring visit: booking fee = NGN 200 held in Payment Protection.',
            'A Customer may publish a job if their combined available balance and existing payment protection balance together cover the booking fee.',
            'Booking fees may be forfeited on late cancellation. See Section 5.11 for cancellation rules.',
        ],
        bullets: [
            'Regular one-off jobs: 3% of the agreed service amount',
            'Recurring visit jobs: 2.5% of the agreed service amount per visit',
        ],
    },
    {
        heading: '5.5 Welcome and Promotional Fee Waivers',
        paragraphs: [
            'New customers may receive a limited number of free booking fees as a welcome promotion. During platform-wide promotions or fees-free launch periods, booking fees may be waived for eligible jobs. The following exclusions always apply:',
        ],
        bullets: [
            'Recurring visit jobs always incur the 2.5% recurring booking fee — recurring visits are excluded from all promotional waivers and welcome free booking fees without exception',
            'Fees applicable at the time of any transaction are always displayed clearly in the app at the point of publish or checkout',
        ],
    },
    {
        heading: '5.6 Service Payment at Job Completion (Customers)',
        paragraphs: [
            'When a job is marked complete, the Customer pays the artisan for the agreed service amount:',
        ],
    },
    {
        heading: '5.6.1 Wallet Payment',
        bullets: [
            'The service amount is debited from the Customer\'s available wallet balance and held in Payment Protection',
            'The net amount (after the platform service fee) is credited to the Artisan\'s wallet after the configured holding period',
        ],
    },
    {
        heading: '5.6.2 Cash Payment',
        bullets: [
            'The Customer pays the Artisan directly in cash offline',
            'The Artisan becomes liable for the platform service fee on the cash service amount — added to the Artisan\'s Cash Settlement account',
        ],
    },
    {
        heading: '5.7 Platform Service Fee (Artisans)',
        paragraphs: [
            'Ise Owo charges a platform service fee on the service amount earned by artisans from completed jobs:',
            'Example: Artisan completes a NGN 10,000 wallet-paid job. Platform fee = NGN 575. Artisan earns NGN 9,425 credited to artisan wallet after the holding period.',
            'All fee rates are displayed in the app before a job is accepted or a payment is processed.',
        ],
        bullets: [
            'Default rate: 5.75% of the service amount',
            'This fee may be waived during platform promotional periods (excluding recurring visit jobs which always incur the service fee)',
        ],
    },
    {
        heading: '5.8 Artisan Cash Jobs and Settlement Limit',
        paragraphs: [
            'When an artisan accepts cash payment, the platform service fee on that job is added to the artisan\'s Cash Settlement account as an obligation owed to Ise Owo.',
            'During certain platform promotions, counting of non-recurring cash jobs toward the settlement limit may be paused. Recurring visit cash jobs always count toward the limit even during promotions.',
        ],
        bullets: [
            'After 3 unsettled cash jobs with outstanding service fees, the artisan cannot accept new jobs or record new cash payments until all fees are settled',
            'Artisans settle outstanding cash service fees from their wallet',
            'A 5% discount on outstanding fees is available if settled within 72 hours of reaching the 3-job limit',
        ],
    },
    {
        heading: '5.9 Artisan Withdrawals (Payouts)',
        paragraphs: [
            'Artisans may withdraw their available wallet balance to a verified bank account via Paystack:',
            'Example: Artisan withdraws NGN 50,000 (standard). Fee = NGN 2,750. Artisan receives NGN 47,250 within approximately 4 business days.',
        ],
        bullets: [
            'Standard withdrawal: 5.5% withdrawal fee — payout processed within approximately 4 business days',
            'Instant withdrawal (where available): 5.75% withdrawal fee',
            'Artisans may receive a limited number of free withdrawals under welcome or early-artisan promotions, as displayed in-app',
            'Minimum withdrawal thresholds may apply and are displayed at the time of withdrawal',
        ],
    },
    {
        heading: '5.10 Recurring and Repeat Service Plans',
        paragraphs: [
            'Customers may create recurring service plans (weekly, monthly, or per-occurrence):',
        ],
        bullets: [
            'Each recurring visit incurs a 2.5% recurring booking fee at publish — no promotional waivers or welcome free booking fees apply to recurring visits',
            'Prepaid weekly/monthly plans: billing periods align to the platform schedule (default: weekly on Wednesday, monthly on day 28)',
            'T-2 pre-funding: two days before the billing date, the platform may prefund the booking fee then the service amount from the Customer\'s wallet into Payment Protection. Customers are notified if wallet balance is insufficient',
            'On the billing date, the wallet is charged for the period (booking fee + service amount)',
            'Where auto-payment is enabled, the wallet is automatically debited on the billing date',
            'Customers must maintain sufficient wallet balance to cover recurring auto-billing',
            'Per-occurrence recurring plans are treated as individual regular bookings for fee purposes at each visit',
        ],
    },
    {
        heading: '5.11 Cancellations and Refunds',
        bullets: [
            'Cancellations before artisan acceptance: full booking fee refund to wallet',
            'Late cancellations (after artisan acceptance or within a defined window): booking fee may be forfeited in full or part as disclosed in-app at the time of booking',
            'Wallet-paid service amounts: refundable to the Customer\'s wallet if a valid dispute is upheld — see Section 8',
            'Cash-paid service amounts: outside platform control — cash paid between parties cannot be recovered by Ise Owo. Artisan service fees still apply',
        ],
    },
    {
        heading: '5.12 Mandatory In-Platform Payments',
        paragraphs: [
            'All payments for jobs booked through Ise Owo must be processed through the in-app wallet and payment system. The following is strictly prohibited:',
            'Violations may result in account suspension or permanent ban.',
        ],
        bullets: [
            'Arranging direct payment between customer and artisan to avoid platform fees (beyond permitted offline cash payment as described in these Terms)',
            'Requesting or offering payment via external bank transfer, third-party apps, or any method to circumvent the Platform\'s fee system',
        ],
    },
    {
        heading: '5.13 Payment Disputes and Chargebacks',
        paragraphs: [
            'Disputes about wallet-paid transactions must be raised within the Platform within 48 hours of the job being marked complete (see Section 8). Chargebacks filed directly with a card provider outside the Platform process may result in account suspension while under review.',
        ],
    },
    {
        heading: '6. Artisan Growth Tiers',
        paragraphs: [
            'Higher tiers unlock increased profile visibility, priority matching, and platform badges. Ise Owo reserves the right to adjust tier requirements with reasonable notice.',
        ],
        bullets: [
            'Starter — entry level for all new artisans',
            'Experience — 5+ completed jobs, or 4+ years in your trade with an admin-verified certification',
            'Trusted — minimum 50 completed jobs and 4.0 average rating',
            'Pro — minimum 150 completed jobs, 4.5 average rating, and 2 certifications',
            'Elite — minimum 500 completed jobs, 4.5 average rating, and 2 certifications',
        ],
    },
    {
        heading: '7. Code of Conduct',
    },
    {
        heading: '7.1 Customer Code of Conduct',
        bullets: [
            'Treat all artisans with respect and dignity',
            'Provide accurate and complete job descriptions',
            'Keep all communication within the Ise Owo app',
            'Do not arrange payments outside the Platform to avoid fees beyond the permitted cash method',
            'Do not submit false, misleading, or malicious reviews',
            'Maintain sufficient wallet balance for active recurring plans',
        ],
    },
    {
        heading: '7.2 Artisan Code of Conduct',
        bullets: [
            'Prioritise the safety of yourself, the customer, and their property',
            'Arrive on time and communicate proactively if delays occur',
            'Deliver services to the standard described in the agreed package',
            'Keep all communication within the Ise Owo app',
            'Settle all outstanding Cash Settlement obligations promptly to avoid job restrictions',
            'Do not request advance payments or tips outside the Platform payment system',
            'Document work with photos before and after the job where applicable',
            'Do not misrepresent qualifications, skills, or service scope',
        ],
    },
    {
        heading: '8. Disputes and Resolution',
    },
    {
        heading: '8.1 Raising a Dispute',
        paragraphs: [
            'Disputes about a completed or ongoing job must be raised within the Ise Owo app within 48 hours of the job being marked complete.',
        ],
    },
    {
        heading: '8.2 Escrow Freeze',
        paragraphs: [
            'Where a dispute is raised on a wallet-paid job, funds held in Payment Protection for that job will be frozen pending resolution.',
        ],
    },
    {
        heading: '8.3 Our Review Process',
        bullets: [
            'Review all relevant job records, in-app communication, photos, and submitted evidence',
            'Contact both parties for additional information where necessary',
            'Issue a resolution decision (full refund, partial refund, or release to artisan) within a reasonable timeframe',
        ],
    },
    {
        heading: '8.4 Payment Dispute Outcomes',
        bullets: [
            'Full refund to Customer wallet — where the job was not completed or materially failed to meet the agreed standard',
            'Partial refund — where partial completion is established',
            'Release to Artisan — where the job is confirmed as satisfactorily completed',
        ],
    },
    {
        heading: '8.5 Cash Payment Disputes',
        paragraphs: [
            'Cash paid directly between Customer and Artisan is outside Ise Owo\'s control and cannot be recovered by Ise Owo. Artisan platform service fees on cash jobs remain due to Ise Owo regardless of any cash payment dispute between the parties.',
        ],
    },
    {
        heading: '8.6 Finality',
        paragraphs: [
            'Ise Owo\'s resolution decision is final within the Platform context. Nothing in these Terms prevents either party from seeking legal recourse in the courts of Lagos State, Nigeria.',
        ],
    },
    {
        heading: '9. Suspension and Account Termination',
    },
    {
        heading: '9.1 Grounds for Action',
        bullets: [
            'Violation of the Code of Conduct',
            'Outstanding and unresolved Cash Settlement obligations beyond the settlement limit',
            'Repeated complaints or persistently low ratings',
            'Submission of false information during registration or verification',
            'Fraudulent activity, payment manipulation, or fee circumvention',
            'Harassment, abuse, or threatening behaviour toward any user or staff',
            'Filing frivolous or bad-faith disputes or chargebacks',
        ],
    },
    {
        heading: '9.2 Process',
        paragraphs: [
            'Where possible, Ise Owo will issue a warning before taking action. In cases of serious misconduct, fraud, or safety concerns, we reserve the right to suspend or ban an account immediately and freeze associated wallet balances pending investigation.',
        ],
    },
    {
        heading: '9.3 Wallet Balance on Termination',
        paragraphs: [
            'Where an account is terminated due to fraud or serious misconduct, wallet balances may be frozen pending investigation. Where an account is voluntarily deleted with no outstanding obligations, remaining balances will be refunded to the registered payment method subject to verification.',
        ],
    },
    {
        heading: '9.4 Voluntary Account Deletion',
        paragraphs: [
            'You may delete your account at any time through the app settings. All outstanding obligations (cash settlement fees, active jobs) must be resolved before deletion is completed.',
        ],
    },
    {
        heading: '10. Safety Features',
    },
    {
        heading: '10.1 SOS Button',
        paragraphs: [
            'An in-app SOS emergency button is available to all users during an active job. Activating it will alert our safety team, share your location, and link the alert to the active job record. The SOS feature is for genuine emergencies only. Misuse may result in account action.',
        ],
    },
    {
        heading: '10.2 Artisan Verification',
        paragraphs: [
            'Artisan identity verification improves platform trust but does not guarantee an artisan\'s character, skill, or conduct. Customers are encouraged to review profiles, ratings, and work history before booking.',
        ],
    },
    {
        heading: '11. Intellectual Property',
        paragraphs: [
            'All Platform content including app design, logo, brand name, text, graphics, and software is the intellectual property of Ise Owo Marketplace Limited. You may not reproduce or distribute any Platform content without prior written consent.',
            'By uploading photos, reviews, or other content to the Platform, you grant Ise Owo a non-exclusive, royalty-free licence to use and display that content in connection with our services.',
        ],
    },
    {
        heading: '12. Limitation of Liability',
        paragraphs: [
            'To the fullest extent permitted by Nigerian law, Ise Owo shall not be liable for:',
            'Nothing in these Terms excludes liability for death, personal injury, or fraud caused by our negligence or wilful misconduct.',
        ],
        bullets: [
            'The quality, safety, legality, or outcome of any service performed by an artisan',
            'Loss, damage, injury, or harm arising from an artisan\'s conduct during a job',
            'Cash payment disputes between Customers and Artisans',
            'Losses arising from insufficient wallet balance for recurring auto-billing',
            'Delays in Paystack processing or payout delivery due to recipient bank systems',
            'Indirect, incidental, or consequential losses arising from use of the Platform',
        ],
    },
    {
        heading: '13. Indemnity',
        paragraphs: [
            'You agree to indemnify Ise Owo Marketplace Limited from any claims, damages, losses, or expenses arising from:',
        ],
        bullets: [
            'Your use of the Platform in violation of these Terms',
            'Any service you perform or receive through the Platform',
            'Any content you submit, post, or transmit through the Platform',
            'Your failure to settle outstanding Cash Settlement obligations',
        ],
    },
    {
        heading: '14. Fees and Changes',
        paragraphs: [
            'All fees stated in these Terms are current default rates. Ise Owo reserves the right to update fee rates with reasonable prior notice via the app, website, or email. Promotional waivers may be withdrawn or modified at any time. The applicable rate at the point of any transaction is the rate shown to you at checkout, publish, or withdrawal time.',
        ],
    },
    {
        heading: '15. Modifications to the Platform and Terms',
        paragraphs: [
            'Ise Owo reserves the right to modify, suspend, or discontinue any part of the Platform at any time with reasonable notice. Material changes to these Terms will be communicated through the app or by email. Continued use constitutes acceptance of the updated Terms.',
        ],
    },
    {
        heading: '16. Governing Law and Jurisdiction',
        paragraphs: [
            'These Terms are governed by the laws of the Federal Republic of Nigeria. Any disputes that cannot be resolved through our internal process shall be subject to the exclusive jurisdiction of the courts of Lagos State, Nigeria.',
        ],
    },
    {
        heading: '17. Severability',
        paragraphs: [
            'If any provision of these Terms is found to be unlawful or unenforceable, that provision will be deemed severable and the remaining Terms will continue in full force.',
        ],
    },
    {
        heading: '18. Entire Agreement',
        paragraphs: [
            'These Terms, together with the Privacy Policy and any other policies published on the Platform, constitute the entire agreement between you and Ise Owo regarding your use of the Platform.',
        ],
    },
    {
        heading: '19. Contact',
        paragraphs: [
            'These Terms are governed by the laws of the Federal Republic of Nigeria.',
        ],
        bullets: [
            'Email: hello@iseowoapp.com',
            'Location: Lagos, Nigeria',
            'Company: Ise Owo Marketplace Limited  |  RC No. 9655318  |  BN No. 9563541',
        ],
    },
];
