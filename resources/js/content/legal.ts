export type LegalSection = {
    heading: string;
    paragraphs?: string[];
    bullets?: string[];
    callout?: string;
};

export const legalMeta = {
    effectiveDate: 'June 2025',
    registrationNo: 'Business Name Registration No. 9563541',
    contactEmail: 'hello@iseowo.ng',
    contactLocation: 'Lagos, Nigeria',
};

export const privacyPolicyIntro =
    'This Privacy Policy explains how Ise Owo ("we", "us", "our") collects, uses, stores, and protects your personal information when you use the Ise Owo mobile application and related services. By using our platform, you agree to the practices described in this policy.';

export const privacyPolicyFooter =
    'This Privacy Policy is governed by and construed in accordance with the laws of the Federal Republic of Nigeria, including the Nigeria Data Protection Regulation (NDPR) 2019.';

export const privacyPolicySections: LegalSection[] = [
    {
        heading: 'Registration',
        paragraphs: [
            'Ise Owo is registered under Business Name Registration No. 9563541 with the Corporate Affairs Commission (CAC) of Nigeria. A company registration under the name Ise Owo App Limited is currently pending with the CAC.',
        ],
    },
    {
        heading: '1. Who This Policy Applies To',
        paragraphs: ['This Privacy Policy applies to all users of the Ise Owo platform, including:'],
        bullets: [
            'Customers — individuals who use the platform to find, request, and manage home services',
            'Artisans — skilled service providers who register on the platform to offer their services',
            'Visitors — anyone who browses the Ise Owo website or downloads the app without creating an account',
        ],
    },
    {
        heading: '2. Information We Collect',
        paragraphs: [],
    },
    {
        heading: '2.1 Information You Provide Directly',
        paragraphs: ['When you register and use Ise Owo, we collect the following:'],
        bullets: [
            'Full name',
            'Phone number',
            'Email address',
            'Profile photo',
            'Service details and job descriptions',
            'Ratings, reviews, and feedback you submit',
            'Communication sent through the in-app chat',
            'Work photos uploaded by artisans (stored on Cloudinary)',
        ],
    },
    {
        heading: '2.2 Identity Verification Information (Artisans Only)',
        paragraphs: [
            'To maintain a safe and trusted platform, artisans are required to undergo identity verification. This involves:',
        ],
        bullets: [
            'National Identification Number (NIN) — submitted for verification via a third-party identity verification service',
            'Government-issued identity documents where applicable',
        ],
        callout:
            'NIN data is processed by our third-party verification partner solely for the purpose of identity confirmation. We do not store your full NIN on our servers beyond what is necessary for verification records.',
    },
    {
        heading: '2.3 Location Data',
        paragraphs: [
            'We collect location data only in the following limited circumstances:',
            'We do not track your location at any other time. Location data is not used for advertising purposes.',
        ],
        bullets: [
            'During an active job — to help coordinate between the customer and artisan',
            "When the SOS emergency feature is activated — to share the user's location with our safety team for rapid response",
        ],
    },
    {
        heading: '2.4 Information Collected Automatically',
        paragraphs: ['When you use the Ise Owo app, we may automatically collect:'],
        bullets: [
            'Device type, operating system, and app version',
            'App usage data and interaction logs',
            'Crash reports and error logs',
            'Push notification tokens for sending job and message alerts',
        ],
    },
    {
        heading: '2.5 Information from Third-Party Services',
        paragraphs: ['We use the following third-party services that may process your data:'],
        bullets: [
            'Cloudinary — for secure cloud storage of profile photos and work images uploaded by artisans',
            'Third-party NIN verification provider — for artisan identity verification',
            'Paystack — payment processing services will be introduced in a future update. When enabled, payment data will be handled directly by Paystack and governed by their privacy policy',
        ],
    },
    {
        heading: '3. How We Use Your Information',
        paragraphs: ['We use the information we collect for the following purposes:'],
        bullets: [
            'To create and manage your account on the platform',
            'To match customers with suitable artisans for requested services',
            'To verify the identity of artisans before they are listed on the platform',
            'To facilitate in-app communication between customers and artisans',
            'To process and track service bookings and job status',
            'To send push notifications about jobs, messages, and platform updates',
            'To display ratings and reviews on artisan profiles',
            'To investigate disputes and enforce our Code of Conduct',
            'To respond to your customer support requests',
            'To improve and develop our platform and services',
            'To comply with applicable Nigerian laws and regulations',
        ],
    },
    {
        heading: '4. Legal Basis for Processing',
        paragraphs: [
            'Under the Nigeria Data Protection Regulation (NDPR) and applicable Nigerian law, we process your personal data on the following legal bases:',
        ],
        bullets: [
            'Contractual necessity — processing required to provide the services you have signed up for',
            'Legitimate interests — improving platform safety, preventing fraud, and maintaining service quality',
            'Consent — where you have provided explicit agreement, such as for location data during active jobs',
            'Legal obligation — where we are required to process data to comply with Nigerian law',
        ],
    },
    {
        heading: '5. Data Storage and Security',
        paragraphs: [
            'Your data is stored in a secure internal database hosted on managed cloud infrastructure. Profile photos and work images are stored on Cloudinary, a secure cloud storage service with industry-standard encryption.',
            'We implement appropriate technical and organisational measures to protect your personal information against unauthorised access, loss, destruction, or alteration. These measures include:',
        ],
        bullets: [
            'Encrypted data transmission using HTTPS',
            'Access controls limiting who can view personal data internally',
            'Regular security reviews of our systems and infrastructure',
        ],
        paragraphs: [
            'While we take these precautions seriously, no method of electronic storage or transmission is 100% secure. We encourage users to maintain strong passwords and report any suspicious activity immediately.',
        ],
    },
    {
        heading: '6. Data Retention',
        paragraphs: [
            'We retain your personal data for as long as your account is active or as long as is necessary to provide you with our services. Specifically:',
        ],
        bullets: [
            'Account data — retained for the duration of your account and for up to 2 years after account deletion to comply with dispute resolution obligations',
            'Job records and communication logs — retained for up to 2 years for dispute resolution and safety investigations',
            'Identity verification records — retained in accordance with applicable Nigerian law',
            'Location data — deleted within 30 days of the job or SOS event it was collected for',
        ],
    },
    {
        heading: '7. Sharing Your Information',
        paragraphs: [
            'We do not sell your personal data to third parties. We may share your information in the following limited circumstances:',
        ],
        bullets: [
            "With artisans — customers' names, contact details, and job information are shared with the relevant artisan for the purpose of completing the booked service",
            "With customers — artisans' names, profile information, ratings, and work photos are visible to customers on the platform",
            'With our third-party identity verification provider — solely for NIN verification of artisans',
            'With Cloudinary — for image storage and delivery',
            'With law enforcement or regulatory authorities — where required by Nigerian law or a valid legal process',
            'In the event of a business transfer — if Ise Owo is acquired or merges with another entity, your data may be transferred as part of that transaction, subject to the same privacy protections',
        ],
    },
    {
        heading: '8. Your Rights Under the NDPR',
        paragraphs: ['As a user of Ise Owo and a data subject under Nigerian law, you have the following rights:'],
        bullets: [
            'Right to access — you may request a copy of the personal data we hold about you',
            'Right to rectification — you may request correction of inaccurate or incomplete data',
            'Right to erasure — you may request deletion of your personal data, subject to our legal retention obligations',
            'Right to object — you may object to certain types of processing, including direct communications',
            'Right to withdraw consent — where processing is based on consent, you may withdraw it at any time',
        ],
        paragraphs: ['To exercise any of these rights, contact us at hello@iseowo.ng. We will respond within 30 days.'],
    },
    {
        heading: "9. Children's Privacy",
        paragraphs: [
            'The Ise Owo platform is not intended for children under the age of 13. We do not knowingly collect personal data from anyone under 13.',
            'For customers, we recommend a minimum age of 16 to use the platform independently, though users under 18 should have parental or guardian consent. Artisans must be at least 18 years old to register and undergo identity verification.',
            'If we become aware that a child under 13 has provided us with personal data, we will promptly delete it.',
        ],
    },
    {
        heading: '10. Push Notifications',
        paragraphs: [
            'We send push notifications to keep you informed about job updates, messages, and platform alerts. You can manage your notification preferences at any time through your device settings or within the Ise Owo app. Disabling notifications may affect your ability to receive timely job or safety alerts.',
        ],
    },
    {
        heading: '11. Future Payment Processing',
        paragraphs: [
            'Ise Owo currently operates with offline payments only. We intend to introduce in-app payment processing via Paystack in a future update. When this feature is enabled, a separate payment data notice will be provided and this Privacy Policy will be updated accordingly. All payment data will be handled directly by Paystack and subject to their privacy and security standards.',
        ],
    },
    {
        heading: '12. Changes to This Privacy Policy',
        paragraphs: [
            'We may update this Privacy Policy from time to time to reflect changes in our practices, technology, or applicable law. When we make material changes, we will notify you through the app or by email. The updated policy will be effective from the date published.',
            'Your continued use of the platform after any update constitutes your acceptance of the revised policy.',
        ],
    },
    {
        heading: '13. Contact Us',
        paragraphs: ['If you have any questions, concerns, or requests relating to this Privacy Policy or your personal data, please contact us:'],
        bullets: [
            'Email: hello@iseowo.ng',
            'Location: Lagos, Nigeria',
            'Business Registration: No. 9563541 (CAC)',
        ],
    },
];

export const termsIntro =
    'Please read these Terms and Conditions ("Terms") carefully before using the Ise Owo mobile application and related services. By creating an account or using the platform, you agree to be bound by these Terms. If you do not agree, you must not use Ise Owo.';

export const termsFooter =
    'These Terms and Conditions are governed by the laws of the Federal Republic of Nigeria. © 2025 Ise Owo. All rights reserved. Made with ❤️ in Nigeria.';

export const termsSections: LegalSection[] = [
    {
        heading: 'Agreement',
        paragraphs: [
            'These Terms constitute a legally binding agreement between you and Ise Owo (Business Name Registration No. 9563541), currently trading as Ise Owo and pending registration as Ise Owo App Limited with the Corporate Affairs Commission of Nigeria.',
        ],
    },
    {
        heading: '1. Definitions',
        paragraphs: ['In these Terms, the following definitions apply:'],
        bullets: [
            '"Platform" means the Ise Owo mobile application, website, and all related services',
            '"Customer" means any registered user who uses the Platform to find and request services',
            '"Artisan" means any registered skilled service provider who offers services through the Platform',
            '"User" means both Customers and Artisans collectively',
            '"Job" means a service booking made between a Customer and an Artisan through the Platform',
            '"Code of Conduct" means the behavioural standards all users agree to when using the Platform',
            '"We", "us", "our" refers to Ise Owo',
        ],
    },
    {
        heading: '2. Eligibility',
        paragraphs: ['To use the Ise Owo platform, you must meet the following requirements:'],
        bullets: [
            'You must be at least 13 years of age. Users between 13 and 17 must have parental or guardian consent',
            'Artisans must be at least 18 years of age to register and undergo identity verification',
            'You must have the legal capacity to enter into a binding agreement under Nigerian law',
            'You must provide accurate, complete, and up-to-date information during registration',
            'You must not have been previously suspended or permanently banned from the Platform',
        ],
    },
    {
        heading: '3. Account Registration and Responsibilities',
        paragraphs: [],
    },
    {
        heading: '3.1 Account Creation',
        paragraphs: [
            'To access the full features of the Platform, you must create an account by providing the information requested during registration. You are responsible for:',
        ],
        bullets: [
            'Maintaining the confidentiality of your login credentials',
            'All activity that occurs under your account',
            'Notifying us immediately at hello@iseowo.ng if you suspect unauthorised access to your account',
        ],
    },
    {
        heading: '3.2 Artisan Verification',
        paragraphs: [
            'All artisans are required to complete identity verification before their profiles are made live on the Platform. This involves submission of a valid National Identification Number (NIN) processed through a third-party identity verification provider. Artisans who fail or refuse verification will not be permitted to offer services on the Platform.',
        ],
    },
    {
        heading: '3.3 Accurate Information',
        paragraphs: [
            'All users must ensure that the information on their profiles and in their job requests or service listings is accurate, complete, and not misleading. Ise Owo reserves the right to remove or suspend accounts found to contain false or misleading information.',
        ],
    },
    {
        heading: '4. The Ise Owo Marketplace',
        paragraphs: [],
    },
    {
        heading: '4.1 Nature of the Platform',
        paragraphs: [
            'Ise Owo is a marketplace platform that connects Customers with independent Artisans. We do not employ artisans, and we do not direct or control the manner in which services are delivered. Artisans are independent service providers, not employees, agents, or representatives of Ise Owo.',
        ],
    },
    {
        heading: '4.2 No Guarantee of Service Quality',
        paragraphs: [
            'While we verify artisan identities and maintain a rating and review system to promote quality, Ise Owo does not guarantee the quality, safety, or outcome of any service performed by an artisan. Customers engage artisans at their own discretion.',
        ],
    },
    {
        heading: '4.3 Job Agreements',
        paragraphs: [
            'When a Customer books an artisan and the artisan accepts the job, a service agreement is formed directly between the Customer and the Artisan. Ise Owo is not a party to this agreement. However, we provide the platform infrastructure, communication tools, and dispute resolution support to facilitate the relationship.',
        ],
    },
    {
        heading: '5. Payments',
        paragraphs: [],
    },
    {
        heading: '5.1 Current Payment Model',
        paragraphs: [
            'Ise Owo currently operates on an offline payment model. All payments for services are made directly between Customers and Artisans outside of the Platform. Ise Owo does not hold, process, or facilitate payments at this time.',
        ],
        callout:
            'Important: Ise Owo does not escrow, hold, or have any liability over offline payments made between Customers and Artisans. All offline payment disputes are the sole responsibility of the parties involved.',
    },
    {
        heading: '5.2 Future In-App Payments',
        paragraphs: ['Ise Owo intends to introduce in-app payment processing via Paystack in a future update. When this feature is enabled:'],
        bullets: [
            'These Terms will be updated to reflect the new payment structure',
            'Users will be notified in advance of the changes',
            'Platform service fees applicable to transactions will be disclosed clearly',
            'An escrow or payment protection mechanism will be introduced to protect both parties',
        ],
    },
    {
        heading: '5.3 No Unauthorised Off-Platform Payments',
        paragraphs: [
            "Once in-app payments are enabled, all payments for jobs booked through the Platform must be processed through the Platform's payment system. Attempting to arrange payments outside the Platform to avoid platform fees will be considered a breach of these Terms and may result in account suspension.",
        ],
    },
    {
        heading: '6. Artisan Growth Tiers',
        paragraphs: ['Ise Owo operates a four-tier artisan growth system designed to reward consistency, quality, and professionalism. The tiers are:'],
        bullets: [
            'Starter — entry level for all new artisans',
            'Trusted — requires a minimum of 25 completed jobs and a 4.0 average rating',
            'Pro — requires a minimum of 100 completed jobs, a 4.5 average rating, and 2 certifications',
            'Elite — requires a minimum of 500 completed jobs, a 4.8 average rating, and 2 certifications',
        ],
        paragraphs: [
            'Higher tiers unlock increased profile visibility, priority matching, and platform badges. Ise Owo reserves the right to adjust tier requirements and benefits at any time with reasonable notice to users.',
        ],
    },
    {
        heading: '7. Code of Conduct',
        paragraphs: [
            'All users of Ise Owo — both Customers and Artisans — agree to the following standards of conduct. Violations may result in warnings, suspension, or permanent removal from the Platform.',
        ],
    },
    {
        heading: '7.1 Customer Code of Conduct',
        bullets: [
            'Treat all artisans with respect and dignity at all times',
            'Provide accurate and complete job descriptions when making a request',
            "Be present or make reasonable arrangements for the artisan's arrival",
            'Keep all communication within the Ise Owo app',
            'Do not attempt to arrange payments outside the platform once in-app payments are enabled',
            'Do not submit false, misleading, or malicious reviews',
            'Do not engage in harassment, discrimination, or abusive language toward artisans',
        ],
    },
    {
        heading: '7.2 Artisan Code of Conduct',
        bullets: [
            'Prioritise the safety of yourself, the customer, and their property on every job',
            'Arrive on time and communicate proactively if delays occur',
            'Deliver services to the standard described in the agreed package',
            'Keep all communication within the Ise Owo app',
            'Accept payment only through agreed channels — never request advance payments outside the platform',
            'Document work with photos before and after the job where applicable',
            'Do not misrepresent your qualifications, skills, or experience',
            'Do not engage in harassment, misconduct, or unprofessional behaviour toward customers',
        ],
    },
    {
        heading: '8. Disputes and Resolution',
        paragraphs: [],
    },
    {
        heading: '8.1 Raising a Dispute',
        paragraphs: [
            'If a Customer or Artisan has a concern about a completed or ongoing job, they may raise a dispute directly within the Ise Owo app. Disputes should be raised within 48 hours of the job being marked as complete.',
        ],
    },
    {
        heading: '8.2 Our Review Process',
        paragraphs: ['Upon receiving a dispute, our team will:'],
        bullets: [
            'Review all relevant job records, in-app communication, and evidence submitted by both parties',
            'Contact both parties for further information where necessary',
            'Issue a resolution decision within a reasonable timeframe',
        ],
    },
    {
        heading: '8.3 Our Decision',
        paragraphs: [
            "Ise Owo's resolution decision is final within the Platform context. We reserve the right to take action including issuing warnings, suspending, or permanently banning either party based on the outcome of a dispute investigation.",
        ],
    },
    {
        heading: '8.4 Payment Disputes',
        paragraphs: [
            'As payments are currently handled offline, Ise Owo has no authority over financial disputes between Customers and Artisans. Users are advised to retain proof of all offline payments. When in-app payments are introduced, a formal refund and payment dispute process will apply.',
        ],
    },
    {
        heading: '9. Suspension and Account Termination',
        paragraphs: [],
    },
    {
        heading: '9.1 Grounds for Suspension or Ban',
        paragraphs: ['Ise Owo reserves the right to suspend or permanently ban any user account under the following circumstances:'],
        bullets: [
            'Violation of the Code of Conduct',
            'Repeated complaints or low ratings indicating persistent quality issues',
            'Submission of false information during registration or verification',
            'Fraudulent activity or misuse of the Platform',
            'Harassment, abuse, or threatening behaviour toward any other user',
            'Any activity that poses a safety risk to other users or the public',
            'Any other conduct that Ise Owo reasonably determines to be harmful to the Platform or its users',
        ],
    },
    {
        heading: '9.2 Process',
        paragraphs: [
            'Where possible, Ise Owo will provide a warning before taking action against an account. However, in cases of serious misconduct or safety concerns, we reserve the right to suspend or ban an account immediately without prior notice.',
        ],
    },
    {
        heading: '9.3 Voluntary Termination',
        paragraphs: [
            'You may delete your account at any time through the app settings. Upon deletion, your profile will be removed from public view. Certain data may be retained for the period specified in our Privacy Policy to fulfil legal and dispute resolution obligations.',
        ],
    },
    {
        heading: '10. Safety Features',
        paragraphs: [],
    },
    {
        heading: '10.1 SOS Button',
        paragraphs: ['Ise Owo provides an in-app SOS emergency button available to all users during an active job. Activating the SOS button will:'],
        bullets: [
            'Immediately alert the Ise Owo safety team',
            "Share the user's current location with the safety team",
            'Link the alert to the active job record for reference',
        ],
        paragraphs: [
            'The SOS feature is intended for genuine emergencies only. Misuse of the SOS feature may result in account action.',
        ],
    },
    {
        heading: '10.2 Verification',
        paragraphs: [
            "Artisan identity verification is a measure to improve trust on the Platform. However, verification does not constitute a guarantee of an artisan's character, skill level, or conduct. Customers are encouraged to review artisan profiles, ratings, and work history before booking.",
        ],
    },
    {
        heading: '11. Intellectual Property',
        paragraphs: [
            'All content on the Ise Owo platform including the app design, logo, brand name, text, graphics, and software is the intellectual property of Ise Owo and is protected under applicable Nigerian intellectual property law. You may not reproduce, distribute, or create derivative works from any platform content without our prior written consent.',
            'By uploading photos, reviews, or other content to the Platform, you grant Ise Owo a non-exclusive, royalty-free licence to use, display, and promote that content in connection with our services.',
        ],
    },
    {
        heading: '12. Limitation of Liability',
        paragraphs: ['To the fullest extent permitted by Nigerian law, Ise Owo shall not be liable for:'],
        bullets: [
            'The quality, safety, legality, or outcome of any service performed by an artisan',
            "Any loss, damage, injury, or harm arising from an artisan's conduct during a job",
            'Any offline payment disputes between Customers and Artisans',
            'Any indirect, incidental, or consequential losses arising from use of the Platform',
            'Any losses arising from Platform downtime, technical errors, or unavailability',
        ],
        paragraphs: [
            'Nothing in these Terms excludes or limits liability for death, personal injury, or fraud caused by our negligence or wilful misconduct.',
        ],
    },
    {
        heading: '13. Indemnity',
        paragraphs: ['You agree to indemnify and hold harmless Ise Owo, its officers, employees, and representatives from any claims, damages, losses, or expenses (including legal fees) arising from:'],
        bullets: [
            'Your use of the Platform in violation of these Terms',
            'Any service you perform or receive through the Platform',
            'Any content you submit, post, or transmit through the Platform',
        ],
    },
    {
        heading: '14. Modifications to the Platform and Terms',
        paragraphs: [
            'Ise Owo reserves the right to modify, suspend, or discontinue any part of the Platform at any time with reasonable notice. We also reserve the right to update these Terms from time to time. Material changes will be communicated through the app or by email. Your continued use of the Platform after such changes constitutes your acceptance of the updated Terms.',
        ],
    },
    {
        heading: '15. Governing Law and Jurisdiction',
        paragraphs: [
            'These Terms are governed by and construed in accordance with the laws of the Federal Republic of Nigeria. Any disputes arising from or in connection with these Terms that cannot be resolved through our internal dispute process shall be subject to the exclusive jurisdiction of the courts of Lagos State, Nigeria.',
        ],
    },
    {
        heading: '16. Severability',
        paragraphs: [
            'If any provision of these Terms is found to be unlawful, void, or unenforceable, that provision will be deemed severable from the remaining Terms, which will continue in full force and effect.',
        ],
    },
    {
        heading: '17. Entire Agreement',
        paragraphs: [
            'These Terms, together with the Privacy Policy, Artisan Terms (where applicable), and any other policies published on the Platform, constitute the entire agreement between you and Ise Owo regarding your use of the Platform and supersede all prior agreements and understandings.',
        ],
    },
    {
        heading: '18. Contact',
        paragraphs: ['If you have any questions about these Terms or your use of the Platform, please contact us:'],
        bullets: [
            'Email: hello@iseowo.ng',
            'Location: Lagos, Nigeria',
            'Business Registration: No. 9563541 (CAC)',
        ],
    },
];
